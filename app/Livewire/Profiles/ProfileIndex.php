<?php

namespace App\Livewire\Profiles;

use App\Enums\ExportStatus;
use App\Enums\ProfileMatchStatus;
use App\Jobs\ProcessProfileExportJob;
use App\Models\BusinessLine;
use App\Models\Company;
use App\Models\DocumentType;
use App\Models\LeadSource;
use App\Models\Profile;
use App\Models\ProfileExport;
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
                ->search($this->tableSearch ?? null)
                ->with(['latestFormSubmission.form.leadSource', 'latestProfileProduct.product.businessLine']))
            ->searchable()
            ->searchPlaceholder('Buscar por nombre, documento o email')
            ->recordUrl(fn (Profile $record) => route('companies.profiles.show', [$this->company, $record]))
            ->columns([
                TextColumn::make('nombre_completo')->label('Nombre')->searchable(false)->toggleable(false),
                TextColumn::make('numero_documento')->label('Documento')->extraCellAttributes(['class' => 'font-mono text-subtle'])->toggleable(false),
                TextColumn::make('latestProfileProduct.product.businessLine.nombre')->label('Linea de negocio')->getStateUsing(fn (Profile $record) => $record->latestProfileProduct?->product?->businessLine?->nombre ?? '—')->toggleable(),
                TextColumn::make('latestFormSubmission.form.leadSource.nombre')->label('Origen')->getStateUsing(fn (Profile $record) => $record->latestFormSubmission?->form?->leadSource?->nombre ?? '—')->toggleable(),
                TextColumn::make('email')->toggleable(),
                TextColumn::make('telefono')->label('Teléfono')->placeholder('—')->toggleable(),
                TextColumn::make('status_badge')
                    ->label('Estado')
                    ->html()
                    ->getStateUsing(fn (Profile $record) => view('components.status-badge', [
                        'status' => $record->status,
                        'origin' => $record->latestFormSubmission?->form?->leadSource,
                    ])->render())
                    ->toggleable(),
                TextColumn::make('created_at')->label('Creado')->dateTime('d/m/Y H:i')->extraCellAttributes(['class' => 'font-mono text-subtle'])->toggleable(),
            ])
            ->toggleColumnsTriggerAction(
                fn (Action $action) => $action->label('Columnas')->icon(Heroicon::ViewColumns),
            )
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
                    ->query(fn ($query, array $data) => $query->withLeadSource($data['lead_source_id'] ?? null)),
                Filter::make('business_line_id')
                    ->schema([
                        Select::make('business_line_id')
                            ->label('Línea de negocio')
                            ->options(fn () => BusinessLine::where('company_id', $this->company->id)->pluck('nombre', 'id')),
                    ])
                    ->query(fn ($query, array $data) => $query->withBusinessLine($data['business_line_id'] ?? null)),
                Filter::make('fecha')
                    ->schema([
                        DatePicker::make('desde'),
                        DatePicker::make('hasta'),
                    ])
                    ->query(fn ($query, array $data) => $query->createdBetween($data['desde'] ?? null, $data['hasta'] ?? null)),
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
                Action::make('eliminar')
                    ->label('Eliminar')
                    ->color('danger')
                    ->icon(Heroicon::Trash)
                    ->visible(fn (Profile $record) => auth()->user()->can('delete', $record))
                    ->requiresConfirmation()
                    ->modalDescription('El perfil se archiva (soft delete) — su historial no se pierde y puede restaurarse por soporte si hace falta.')
                    ->action(function (Profile $record): void {
                        $this->authorize('delete', $record);

                        $record->delete();

                        Notification::make()->title('Perfil eliminado')->success()->send();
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
                        }
                    }),
                Action::make('exportar')
                    ->label('Exportar')
                    ->color('gray')
                    ->icon(Heroicon::ArrowDownTray)
                    ->action(function (): void {
                        $this->authorize('viewAny', [Profile::class, $this->company]);

                        $export = ProfileExport::create([
                            'company_id' => $this->company->id,
                            'requested_by_user_id' => auth()->id(),
                            'status' => ExportStatus::Pending,
                            'filters' => [
                                'search' => $this->tableSearch,
                                'filters' => $this->tableFilters,
                            ],
                        ]);

                        ProcessProfileExportJob::dispatch($export);

                        Notification::make()
                            ->title('Exportación en curso')
                            ->body('Puedes seguir el avance y descargar el archivo en Exportaciones.')
                            ->success()
                            ->send();
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }

    /**
     * Campos compartidos entre "Crear perfil" y "Editar" — todo salvo el
     * estado, que en creación es opcional (cae al default de la empresa) y
     * en edición se cambia únicamente vía la acción "Cambiar estado" de
     * ProfileStatusHistoryTable, para no perder el historial de auditoría.
     *
     * @return array<int, \Filament\Schemas\Components\Component>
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
