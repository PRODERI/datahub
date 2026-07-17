<?php

namespace App\Notifications;

use App\Models\Company;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Se envía una sola vez, al agregar un usuario a una empresa desde
 * UserCrud — lleva el correo y la contraseña en texto plano que el admin
 * acaba de asignar (nunca se guarda en texto plano, solo se usa aquí antes
 * de hashearla). Es una decisión explícita del usuario del producto para
 * este flujo interno; se recomienda cambiar la contraseña tras el primer
 * ingreso.
 */
class UserCredentialsAssigned extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Company $company,
        public string $email,
        public string $plainPassword,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Acceso a tu cuenta')
            ->greeting('Bienvenido a '.$this->company->nombre)
            ->line('Se creó una cuenta para ti en el sistema de gestión de leads. Estos son tus datos de acceso:')
            ->line('**Correo:** '.$this->email)
            ->line('**Contraseña temporal:** '.$this->plainPassword)
            ->action('Iniciar sesión', route('login'))
            ->line('Por seguridad, cambia esta contraseña apenas ingreses (Configuración → Seguridad).');
    }
}
