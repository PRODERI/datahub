<?php

namespace App\Livewire\Profiles;

use App\Enums\ProfileMatchStatus;
use App\Models\BusinessLine;
use App\Models\Company;
use App\Models\LeadSource;
use App\Models\Profile;
use App\Models\ProfileStatus;
use App\Notifications\MergeCandidatePending;
use App\Services\ProfileMatchingService;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Perfiles')]
class ProfileIndex extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public Company $company;

    public function mount(Company $company): void
    {
        $this->authorize('viewAny', [Profile::class, $company]);

        $this->company = $company;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Profile::query()
                ->forCompany($this->company->id)
                ->search($this->tableSearch ?? null))
            ->columns([
                TextColumn::make('nombre_completo')->label('Nombre')->searchable(false),
                TextColumn::make('numero_documento')->label('Documento')->extraCellAttributes(['class' => 'font-mono text-subtle']),
                TextColumn::make('email'),
                TextColumn::make('status_badge')
                    ->label('Estado')
                    ->html()
                    ->getStateUsing(fn (Profile $record) => view('components.status-badge', [
                        'status' => $record->status,
                        'origin' => $record->formSubmissions()->latest()->with('form.leadSource')->first()?->form?->leadSource,
                    ])->render()),
                TextColumn::make('created_at')->label('Creado')->dateTime('d/m/Y H:i')->extraCellAttributes(['class' => 'font-mono text-subtle']),
            ])
            ->filters([
                SelectFilter::make('profile_status_id')
                    ->label('Estado')
                    ->options(fn () => ProfileStatus::where('company_id', $this->company->id)->pluck('nombre', 'id')),
                Filter::make('lead_source_id')
                    ->schema([
                        Select::make('lead_source_id')
                            ->label('Origen')
                            ->options(fn () => LeadSource::where('company_id', $this->company->id)->pluck('nombre', 'id')),
                    ])
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['lead_source_id'] ?? null,
                        fn (Builder $q, $id) => $q->whereHas('formSubmissions.form', fn (Builder $q2) => $q2->where('lead_source_id', $id)),
                    )),
                Filter::make('business_line_id')
                    ->schema([
                        Select::make('business_line_id')
                            ->label('Línea de negocio')
                            ->options(fn () => BusinessLine::where('company_id', $this->company->id)->pluck('nombre', 'id')),
                    ])
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['business_line_id'] ?? null,
                        fn (Builder $q, $id) => $q->whereHas('profileProducts.product', fn (Builder $q2) => $q2->where('business_line_id', $id)),
                    )),
                Filter::make('fecha')
                    ->schema([
                        DatePicker::make('desde'),
                        DatePicker::make('hasta'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['desde'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                        ->when($data['hasta'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date))),
            ])
            ->toolbarActions([
                Action::make('crear')
                    ->label('Crear perfil')
                    ->color('accent')
                    ->schema([
                        TextInput::make('numero_documento')->label('Número de documento'),
                        TextInput::make('email')->email(),
                        TextInput::make('nombre_completo')->label('Nombre completo')->required(),
                        TextInput::make('telefono')->label('Teléfono'),
                        TextInput::make('ciudad'),
                        TextInput::make('pais')->label('País'),
                    ])
                    ->action(function (array $data): void {
                        $this->authorize('create', [Profile::class, $this->company]);

                        $result = app(ProfileMatchingService::class)->createOrMatch([
                            'company_id' => $this->company->id,
                            'numero_documento' => $data['numero_documento'] ?? null,
                            'email' => $data['email'] ?? null,
                            'nombres' => $data['nombre_completo'] ?? null,
                            'telefono' => $data['telefono'] ?? null,
                            'ciudad' => $data['ciudad'] ?? null,
                            'pais' => $data['pais'] ?? null,
                            'created_by_user_id' => auth()->id(),
                        ], source: 'manual');

                        match ($result->status) {
                            ProfileMatchStatus::Created => Notification::make()
                                ->title('Perfil creado')
                                ->success()
                                ->send(),
                            ProfileMatchStatus::Matched => Notification::make()
                                ->title('Ya existía un perfil con ese documento o email')
                                ->body('No se creó uno nuevo, se muestra el existente.')
                                ->warning()
                                ->send(),
                            ProfileMatchStatus::Conflict => Notification::make()
                                ->title('Conflicto de duplicados detectado')
                                ->body('El documento y el email apuntan a perfiles distintos. Se dejó pendiente en Merge Candidates.')
                                ->warning()
                                ->send(),
                        };

                        // La creación manual no dispara "nuevo lead" (el
                        // comercial que lo creó ya lo sabe), pero un
                        // conflicto sí necesita que alguien lo resuelva —
                        // misma razón que en la ingesta por API.
                        if ($result->status === ProfileMatchStatus::Conflict) {
                            NotificationFacade::send($this->company->admins(), new MergeCandidatePending($result->mergeCandidate));

                            if ($this->company->slack_webhook_url) {
                                NotificationFacade::route('slack', $this->company->slack_webhook_url)
                                    ->notify(new MergeCandidatePending($result->mergeCandidate));
                            }
                        }
                    }),
            ]);
    }

    public function render(): View
    {
        return view('livewire.profiles.profile-index');
    }
}
