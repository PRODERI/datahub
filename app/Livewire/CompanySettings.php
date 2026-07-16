<?php

namespace App\Livewire;

use App\Enums\CompanyPermission;
use App\Models\Company;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Configuración')]
class CompanySettings extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    public Company $company;

    public ?array $data = [];

    public function mount(Company $company): void
    {
        abort_unless($this->authorizeAdmin($company), 403, 'Solo un admin de la empresa puede ver esto.');

        $this->company = $company;

        $this->form->fill($company->only(['notify_new_leads', 'slack_webhook_url']));
    }

    protected function authorizeAdmin(Company $company): bool
    {
        return auth()->user()->hasPermissionInCompany($company, CompanyPermission::ManageSettings);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Toggle::make('notify_new_leads')
                    ->label('Notificar leads nuevos')
                    ->helperText('Si está activo, los admins de la empresa reciben un correo cada vez que entra un lead nuevo por la API. Los conflictos de duplicados siempre notifican, sin importar esta opción.'),
                TextInput::make('slack_webhook_url')
                    ->label('Webhook de Slack (opcional)')
                    ->url()
                    ->helperText('Si se configura, además del correo se manda un mensaje corto a este canal de Slack.'),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        abort_unless($this->authorizeAdmin($this->company), 403);

        $this->company->update($this->form->getState());

        Notification::make()->title('Configuración guardada')->success()->send();
    }

    public function render(): View
    {
        return view('livewire.company-settings');
    }
}
