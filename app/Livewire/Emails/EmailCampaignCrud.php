<?php

namespace App\Livewire\Emails;

use App\Enums\EmailFrequency;
use App\Enums\TriggerType;
use App\Jobs\RunEmailCampaignJob;
use App\Models\Company;
use App\Models\EmailCampaign;
use App\Models\EmailTemplate;
use App\Models\ProfileStatus;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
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

#[Title('Campañas de email')]
class EmailCampaignCrud extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public Company $company;

    public function mount(Company $company): void
    {
        $this->authorize('viewAny', [EmailCampaign::class, $company]);

        $this->company = $company;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => EmailCampaign::query()->forCompany($this->company->id))
            ->columns([
                TextColumn::make('nombre'),
                TextColumn::make('template.nombre')->label('Plantilla'),
                TextColumn::make('profileStatus.nombre')->label('Estado objetivo'),
                TextColumn::make('frecuencia')->badge()->formatStateUsing(fn (EmailFrequency $state) => $state->label()),
                TextColumn::make('hora')->label('Hora'),
                IconColumn::make('is_active')->label('Activa')->boolean(),
            ])
            ->recordActions([
                Action::make('enviarAhora')
                    ->label('Enviar ahora')
                    ->color('accent')
                    ->icon(Heroicon::PaperAirplane)
                    ->requiresConfirmation()
                    ->modalDescription(fn (EmailCampaign $record) => 'Esto reenvía la plantilla "'.$record->template->nombre.'" a TODOS los perfiles en estado "'.$record->profileStatus->nombre.'" ahora mismo, sin esperar a la programación.')
                    ->action(function (EmailCampaign $record): void {
                        $this->authorize('send', $record);

                        RunEmailCampaignJob::dispatch($record, TriggerType::Manual);

                        Notification::make()
                            ->title('Campaña encolada')
                            ->body('El envío está en curso — revisa el Historial en unos minutos.')
                            ->success()
                            ->send();
                    }),
                Action::make('editar')
                    ->label('Editar')
                    ->icon(Heroicon::PencilSquare)
                    ->fillForm(fn (EmailCampaign $record): array => $record->only(['nombre', 'email_template_id', 'profile_status_id', 'frecuencia', 'dia_semana', 'dia_mes', 'hora', 'is_active']))
                    ->schema($this->formSchema())
                    ->action(function (EmailCampaign $record, array $data): void {
                        $this->authorize('update', $record);
                        $record->update($data);
                    }),
                Action::make('eliminar')
                    ->label('Eliminar')
                    ->color('danger')
                    ->icon(Heroicon::Trash)
                    ->requiresConfirmation()
                    ->action(function (EmailCampaign $record): void {
                        $this->authorize('delete', $record);

                        $record->delete();

                        Notification::make()->title('Campaña eliminada')->success()->send();
                    }),
            ])
            ->toolbarActions([
                Action::make('crear')
                    ->label('Crear campaña')
                    ->color('accent')
                    ->schema($this->formSchema())
                    ->action(function (array $data): void {
                        $this->authorize('create', [EmailCampaign::class, $this->company]);

                        EmailCampaign::create([...$data, 'company_id' => $this->company->id]);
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
            Select::make('email_template_id')
                ->label('Plantilla')
                ->options(fn () => EmailTemplate::forCompany($this->company->id)->where('is_active', true)->pluck('nombre', 'id'))
                ->required(),
            Select::make('profile_status_id')
                ->label('Estado objetivo')
                ->helperText('Cada vez que la campaña se dispare, se les reenvía a TODOS los perfiles que estén en este estado en ese momento.')
                ->options(fn () => ProfileStatus::forCompany($this->company->id)->active()->pluck('nombre', 'id'))
                ->required(),
            Select::make('frecuencia')
                ->label('Frecuencia')
                ->live()
                ->options(collect(EmailFrequency::cases())->mapWithKeys(fn (EmailFrequency $f) => [$f->value => $f->label()]))
                ->required(),
            Select::make('dia_semana')
                ->label('Día de la semana')
                ->options([
                    0 => 'Domingo', 1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles',
                    4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado',
                ])
                ->visible(fn (Get $get) => $get('frecuencia') === EmailFrequency::Semanal->value)
                ->required(fn (Get $get) => $get('frecuencia') === EmailFrequency::Semanal->value),
            TextInput::make('dia_mes')
                ->label('Día del mes')
                ->numeric()
                ->minValue(1)
                ->maxValue(31)
                ->helperText('Si eliges un día que no existe en un mes (ej. 31 en febrero), ese mes no se envía.')
                ->visible(fn (Get $get) => $get('frecuencia') === EmailFrequency::Mensual->value)
                ->required(fn (Get $get) => $get('frecuencia') === EmailFrequency::Mensual->value),
            TimePicker::make('hora')
                ->label('Hora de envío')
                ->seconds(false)
                ->required(),
            Toggle::make('is_active')->label('Activa')->default(true),
        ];
    }

    public function render(): View
    {
        return view('livewire.emails.email-campaign-crud');
    }
}
