<?php

namespace App\Livewire\Catalogs;

use App\Models\Company;
use App\Models\Form;
use App\Models\LeadSource;
use App\Models\ProfileStatus;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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
use Livewire\Component;

#[Title('Formularios')]
class FormCrud extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public Company $company;

    public function mount(Company $company): void
    {
        $this->authorize('viewAny', [Form::class, $company]);

        $this->company = $company;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Form::query()
                ->where('company_id', $this->company->id)
                ->withCount(['apiClients as api_clients_activas_count' => fn ($q) => $q->active()]))
            ->columns([
                TextColumn::make('nombre'),
                TextColumn::make('leadSource.nombre')->label('Fuente de leads'),
                TextColumn::make('defaultProfileStatus.nombre')->label('Estado inicial')->placeholder('Por defecto de la empresa'),
                TextColumn::make('external_form_id')->label('ID en sistema origen')->placeholder('—'),
                TextColumn::make('api_clients_activas_count')->label('API keys activas'),
                IconColumn::make('is_active')->label('Activo')->boolean(),
            ])
            ->recordActions([
                Action::make('verApiKeys')
                    ->label('Ver API keys')
                    ->color('gray')
                    ->icon(Heroicon::Key)
                    ->url(fn (Form $record) => route('companies.forms.api-clients', [$this->company, $record])),
                Action::make('editar')
                    ->label('Editar')
                    ->icon(Heroicon::PencilSquare)
                    ->fillForm(fn (Form $record): array => $record->only(['nombre', 'lead_source_id', 'default_profile_status_id', 'external_form_id', 'is_active']))
                    ->schema($this->formSchema())
                    ->action(function (Form $record, array $data): void {
                        $this->authorize('update', $record);
                        $record->update($data);
                    }),
                Action::make('eliminar')
                    ->label('Eliminar')
                    ->color('danger')
                    ->icon(Heroicon::Trash)
                    ->requiresConfirmation()
                    ->modalDescription('Esto también elimina todas sus API keys — cualquier integración externa que las use dejará de funcionar. Considera "Desactivar" en vez de eliminar.')
                    ->action(function (Form $record): void {
                        $this->authorize('delete', $record);

                        $record->delete();

                        Notification::make()->title('Formulario eliminado')->success()->send();
                    }),
            ])
            ->toolbarActions([
                Action::make('crear')
                    ->label('Crear formulario')
                    ->color('accent')
                    ->schema($this->formSchema())
                    ->action(function (array $data): void {
                        $this->authorize('create', [Form::class, $this->company]);

                        Form::create([...$data, 'company_id' => $this->company->id]);
                    }),
            ]);
    }

    /**
     * @return array<int, \Filament\Schemas\Components\Component>
     */
    protected function formSchema(): array
    {
        return [
            TextInput::make('nombre')->required(),
            Select::make('lead_source_id')
                ->label('Fuente de leads')
                ->options(fn () => LeadSource::forCompany($this->company->id)->active()->pluck('nombre', 'id'))
                ->required(),
            Select::make('default_profile_status_id')
                ->label('Estado inicial para perfiles nuevos')
                ->helperText('Si lo dejas vacío, un perfil nuevo creado desde este formulario cae al estado por defecto de la empresa. Configúralo si este formulario es, por ejemplo, un registro de Afiliados.')
                ->options(fn () => ProfileStatus::forCompany($this->company->id)->active()->pluck('nombre', 'id')),
            TextInput::make('external_form_id')
                ->label('ID en sistema origen')
                ->helperText('ID de este formulario en WordPress u otro sistema, si aplica — opcional, solo para tu referencia.'),
            Toggle::make('is_active')->label('Activo')->default(true),
        ];
    }

    public function render(): View
    {
        return view('livewire.catalogs.form-crud');
    }
}
