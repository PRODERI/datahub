<?php

namespace App\Livewire;

use App\Enums\CompanyPermission;
use App\Models\Company;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * @property-read Schema $form Resuelto dinámicamente por
 *   ResolvesDynamicLivewireProperties (vía InteractsWithSchemas) a partir
 *   del método form() declarado abajo — no es una propiedad real de la clase.
 */
#[Title('Configuración')]
class CompanySettings extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public Company $company;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(Company $company): void
    {
        abort_unless($this->authorizeAdmin($company), 403, 'Solo un admin de la empresa puede ver esto.');

        $this->company = $company;

        $this->form->fill($company->only(['notify_new_leads', 'purchases_webhook_rate_limit_per_minute', 'email_campaigns_rate_limit_per_minute']));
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
                    ->helperText('Si está activo, los comerciales de la empresa reciben un correo cada vez que entra un lead nuevo por la API. Los conflictos de duplicados siempre se notifican a los admins, sin importar esta opción.'),
                TextInput::make('purchases_webhook_rate_limit_per_minute')
                    ->label('Límite de peticiones del webhook de compras (por minuto)')
                    ->numeric()
                    ->minValue(1)
                    ->required()
                    ->helperText('Default 60. Solo súbelo si tu plataforma de pagos necesita enviar más eventos por minuto.'),
                TextInput::make('email_campaigns_rate_limit_per_minute')
                    ->label('Límite de envío de campañas de email (por minuto)')
                    ->numeric()
                    ->minValue(1)
                    ->required()
                    ->helperText('Default 30. Evita que una campaña masiva envíe todo de golpe y tu proveedor de correo (ej. Mailjet) lo detecte como envío anómalo y limite o suspenda la cuenta. Ajusta según el límite real de tu plan.'),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        abort_unless($this->authorizeAdmin($this->company), 403);

        $this->company->update($this->form->getState());

        Notification::make()->title('Configuración guardada')->success()->send();
    }

    /**
     * "Generar secreto de webhook de compras" (docs/06-purchases-webhook-
     * contract.md sección 3): se muestra una sola vez en la notificación —
     * de aquí en adelante solo se guarda cifrado, nunca en texto plano
     * visible en ningún listado.
     */
    public function generatePurchasesWebhookSecretAction(): Action
    {
        return Action::make('generatePurchasesWebhookSecret')
            ->label($this->company->purchases_webhook_secret ? 'Regenerar secreto de webhook de compras' : 'Generar secreto de webhook de compras')
            ->color('gray')
            ->requiresConfirmation()
            ->modalDescription('Se invalidará el secreto anterior (si existía). Cópialo ahora: no se volverá a mostrar.')
            ->action(function (): void {
                abort_unless($this->authorizeAdmin($this->company), 403);

                $secret = Company::generatePurchasesWebhookSecret();
                $this->company->update(['purchases_webhook_secret' => $secret]);

                Notification::make()
                    ->title('Secreto generado')
                    ->body("Guárdalo ahora, no se volverá a mostrar de nuevo:\n\n{$secret}")
                    ->success()
                    ->persistent()
                    ->send();
            });
    }

    /**
     * URL fija a compartir con la plataforma de pagos de la empresa (no
     * cambia al regenerar el secreto — solo la firma que calculan con él sí
     * cambia). docs/06-purchases-webhook-contract.md sección 2.
     */
    public function purchasesWebhookUrl(): string
    {
        return url("/api/v1/companies/{$this->company->id}/purchases/webhook");
    }

    public function render(): View
    {
        return view('livewire.company-settings');
    }
}
