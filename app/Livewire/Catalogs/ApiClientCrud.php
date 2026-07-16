<?php

namespace App\Livewire\Catalogs;

use App\Models\ApiClient;
use App\Models\Company;
use App\Models\Form;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Title('API keys')]
class ApiClientCrud extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public Company $company;

    public Form $form;

    #[Locked]
    public ?string $generatedPlainKey = null;

    public ?string $generatedKeyName = null;

    public function mount(Company $company, Form $form): void
    {
        abort_if($form->company_id !== $company->id, 404);

        $this->authorize('viewAny', [ApiClient::class, $company]);

        $this->company = $company;
        $this->form = $form;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => ApiClient::query()->where('form_id', $this->form->id))
            ->columns([
                TextColumn::make('nombre'),
                IconColumn::make('is_active')->label('Activa')->boolean(),
                TextColumn::make('last_used_at')->label('Último uso')->dateTime('d/m/Y H:i')->placeholder('Nunca usada'),
                TextColumn::make('rate_limit_per_minute')->label('Límite por minuto'),
            ])
            ->recordActions([
                Action::make('toggleActiva')
                    ->label(fn (ApiClient $record) => $record->is_active ? 'Desactivar' : 'Activar')
                    ->color(fn (ApiClient $record) => $record->is_active ? 'danger' : 'success')
                    ->icon(fn (ApiClient $record) => $record->is_active ? Heroicon::NoSymbol : Heroicon::CheckCircle)
                    ->requiresConfirmation()
                    ->action(function (ApiClient $record): void {
                        $this->authorize('update', $record);

                        $record->update(['is_active' => ! $record->is_active]);

                        Notification::make()
                            ->title($record->is_active ? 'API key activada' : 'API key desactivada')
                            ->success()
                            ->send();
                    }),
                Action::make('regenerar')
                    ->label('Regenerar')
                    ->color('warning')
                    ->icon(Heroicon::ArrowPath)
                    ->requiresConfirmation()
                    ->modalHeading('Regenerar API key')
                    ->modalDescription('La clave actual dejará de funcionar de inmediato. Guarda la nueva clave cuando se muestre.')
                    ->modalSubmitActionLabel('Regenerar clave')
                    ->action(function (ApiClient $record): void {
                        $this->authorize('update', $record);

                        [$plainKey, $hash] = ApiClient::generateKey();

                        $record->update([
                            'api_key_hash' => $hash,
                            'is_active' => true,
                            'last_used_at' => null,
                        ]);

                        $this->showGeneratedKey($plainKey, $record->nombre);
                    }),
            ])
            ->toolbarActions([
                Action::make('generar')
                    ->label('Generar API key')
                    ->color('accent')
                    ->schema([
                        TextInput::make('nombre')
                            ->label('Nombre')
                            ->helperText('Para identificar esta key, ej: "Producción", "Staging".')
                            ->required(),
                        TextInput::make('rate_limit_per_minute')
                            ->label('Límite por minuto')
                            ->numeric()
                            ->default(60)
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $this->authorize('create', [ApiClient::class, $this->company]);

                        [$plainKey, $hash] = ApiClient::generateKey();

                        $apiClient = ApiClient::create([
                            'company_id' => $this->company->id,
                            'form_id' => $this->form->id,
                            'nombre' => $data['nombre'],
                            'api_key_hash' => $hash,
                            'rate_limit_per_minute' => $data['rate_limit_per_minute'],
                        ]);

                        $this->showGeneratedKey($plainKey, $apiClient->nombre);
                    }),
            ]);
    }

    public function dismissGeneratedKey(): void
    {
        $this->generatedPlainKey = null;
        $this->generatedKeyName = null;
    }

    private function showGeneratedKey(string $plainKey, string $name): void
    {
        $this->generatedPlainKey = $plainKey;
        $this->generatedKeyName = $name;

        Notification::make()
            ->title('API key lista para copiar')
            ->body('Se muestra a continuación una única vez. Guárdala antes de cerrar esta página.')
            ->success()
            ->send();
    }

    public function webhookUrl(): string
    {
        return url('/api/v1/leads');
    }

    public function render(): View
    {
        return view('livewire.catalogs.api-client-crud');
    }
}
