<?php

namespace App\Livewire\Catalogs;

use App\Enums\ImportStatus;
use App\Jobs\ProcessProfileImportJob;
use App\Models\Company;
use App\Models\ProfileImport;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Importar')]
class ProfileImportCrud extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public Company $company;

    public function mount(Company $company): void
    {
        $this->authorize('viewAny', [ProfileImport::class, $company]);

        $this->company = $company;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => ProfileImport::query()->forCompany($this->company->id))
            ->poll($this->hasImportInProgress() ? '5s' : null)
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('original_filename')->label('Archivo'),
                TextColumn::make('uploadedBy.name')->label('Subido por')->placeholder('—'),
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i'),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (ImportStatus $state) => $state->label())
                    ->color(fn (ImportStatus $state) => $state->color()),
                TextColumn::make('created_count')->label('Creados'),
                TextColumn::make('matched_count')->label('Coincidentes'),
                TextColumn::make('conflict_count')->label('Conflictos'),
                TextColumn::make('error_count')->label('Errores'),
            ])
            ->recordActions([
                Action::make('verErrores')
                    ->label('Ver errores')
                    ->color('danger')
                    ->icon(Heroicon::ExclamationTriangle)
                    ->visible(fn (ProfileImport $record) => $record->error_count > 0)
                    ->modalHeading('Errores de la importación')
                    ->modalContent(fn (ProfileImport $record) => view('livewire.catalogs.profile-import-errors', ['errors' => $record->row_errors ?? []]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar'),
            ])
            ->toolbarActions([
                Action::make('subir')
                    ->label('Subir CSV')
                    ->color('accent')
                    ->disabled(fn () => $this->hasImportInProgress())
                    ->schema([
                        FileUpload::make('archivo')
                            ->label('Archivo CSV')
                            ->disk('local')
                            ->directory('imports')
                            ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                            ->maxSize(10240)
                            ->storeFileNamesIn('archivo_nombre_original')
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $this->authorize('create', [ProfileImport::class, $this->company]);

                        if ($this->hasImportInProgress()) {
                            Notification::make()
                                ->title('Ya hay una importación en curso')
                                ->body('Espera a que termine antes de subir otra.')
                                ->warning()
                                ->send();

                            return;
                        }

                        $storedPath = $data['archivo'];

                        $import = ProfileImport::create([
                            'company_id' => $this->company->id,
                            'uploaded_by_user_id' => auth()->id(),
                            'original_filename' => $data['archivo_nombre_original'] ?? basename($storedPath),
                            'file_path' => $storedPath,
                            'status' => ImportStatus::Pending,
                        ]);

                        ProcessProfileImportJob::dispatch($import);

                        Notification::make()
                            ->title('Importación en curso')
                            ->body('Puedes seguir el avance en la tabla de abajo — se actualiza sola.')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    protected function hasImportInProgress(): bool
    {
        return ProfileImport::forCompany($this->company->id)
            ->whereIn('status', [ImportStatus::Pending, ImportStatus::Processing])
            ->exists();
    }

    public function render(): View
    {
        return view('livewire.catalogs.profile-import-crud');
    }
}
