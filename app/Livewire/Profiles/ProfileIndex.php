<?php

namespace App\Livewire\Profiles;

use App\Enums\ProfileMatchStatus;
use App\Models\BusinessLine;
use App\Models\Company;
use App\Models\DocumentType;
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
use Filament\Support\Icons\Heroicon;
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
            ->recordUrl(fn (Profile $record) => route('companies.profiles.show', [$this->company, $record]))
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
            ->recordActions([
                Action::make('editar')
                    ->label('Editar')
                    ->icon(Heroicon::PencilSquare)
                    ->fillForm(fn (Profile $record): array => [
                        'document_type_id' => $record->document_type_id,
                        'numero_documento' => $record->numero_documento,
                        'email' => $record->email,
                        'nombre_completo' => $record->nombre_completo,
                        'telefono' => $record->telefono,
                        'ciudad' => $record->ciudad,
                        'pais' => $record->pais,
                    ])
                    ->schema($this->profileFormSchema())
                    ->action(function (Profile $record, array $data): void {
                        $this->authorize('update', $record);

                        $conflict = app(ProfileMatchingService::class)->checkForConflictOnEdit(
                            profile: $record,
                            documentTypeId: $data['document_type_id'] ?? null,
                            numeroDocumento: $data['numero_documento'] ?? null,
                            email: $data['email'] ?? null,
                        );

                        if ($conflict) {
                            // No se guarda el documento/email nuevo — queda
                            // como estaba, el resto de campos sí se aplica.
                            $record->update([
                                'nombres' => $data['nombre_completo'] ?? null,
                                'apellidos' => null,
                                'telefono' => $data['telefono'] ?? null,
                                'ciudad' => $data['ciudad'] ?? null,
                                'pais' => $data['pais'] ?? null,
                            ]);

                            Notification::make()
                                ->title('Documento o email coincide con otro perfil')
                                ->body('No se actualizó ese dato — se dejó un candidato de fusión pendiente en Conflictos.')
                                ->warning()
                                ->send();

                            return;
                        }

                        $record->update([
                            'document_type_id' => $data['document_type_id'] ?? null,
                            'numero_documento' => $data['numero_documento'] ?? null,
                            'email' => $data['email'] ?? null,
                            'nombres' => $data['nombre_completo'] ?? null,
                            'apellidos' => null,
                            'telefono' => $data['telefono'] ?? null,
                            'ciudad' => $data['ciudad'] ?? null,
                            'pais' => $data['pais'] ?? null,
                        ]);

                        Notification::make()->title('Perfil actualizado')->success()->send();
                    }),
            ])
            ->toolbarActions([
                Action::make('crear')
                    ->label('Crear perfil')
                    ->color('accent')
                    ->schema([
                        ...$this->profileFormSchema(),
                        Select::make('profile_status_id')
                            ->label('Estado inicial')
                            ->helperText('Si lo dejas vacío, se usa el estado por defecto de la empresa.')
                            ->options(fn () => ProfileStatus::where('company_id', $this->company->id)->active()->pluck('nombre', 'id')),
                    ])
                    ->action(function (array $data): void {
                        $this->authorize('create', [Profile::class, $this->company]);

                        $result = app(ProfileMatchingService::class)->createOrMatch([
                            'company_id' => $this->company->id,
                            'document_type_id' => $data['document_type_id'] ?? null,
                            'numero_documento' => $data['numero_documento'] ?? null,
                            'email' => $data['email'] ?? null,
                            'nombres' => $data['nombre_completo'] ?? null,
                            'telefono' => $data['telefono'] ?? null,
                            'ciudad' => $data['ciudad'] ?? null,
                            'pais' => $data['pais'] ?? null,
                            'profile_status_id' => $data['profile_status_id'] ?? null,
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
            ])
            ->defaultSort('created_at', 'desc');
    }

    /**
     * Campos compartidos entre "Crear perfil" y "Editar" — todo salvo el
     * estado, que en creación es opcional (cae al default de la empresa) y
     * en edición se cambia únicamente vía la acción "Cambiar estado" de
     * ProfileStatusHistoryTable, para no perder el historial de auditoría.
     */
    protected function profileFormSchema(): array
    {
        return [
            Select::make('document_type_id')
                ->label('Tipo de documento')
                ->options(fn () => DocumentType::query()->active()->pluck('nombre', 'id')),
            TextInput::make('numero_documento')->label('Número de documento'),
            TextInput::make('email')->email(),
            TextInput::make('nombre_completo')->label('Nombre completo')->required(),
            TextInput::make('telefono')->label('Teléfono'),
            TextInput::make('ciudad'),
            TextInput::make('pais')->label('País'),
        ];
    }

    public function render(): View
    {
        return view('livewire.profiles.profile-index');
    }
}
