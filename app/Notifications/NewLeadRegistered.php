<?php

namespace App\Notifications;

use App\Models\Profile;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Slack\SlackMessage;

class NewLeadRegistered extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Profile $profile)
    {
        $this->profile->loadMissing('company');
    }

    public function via(object $notifiable): array
    {
        return $notifiable instanceof AnonymousNotifiable ? ['slack'] : ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Nuevo lead registrado')
            ->greeting('Nuevo lead en '.$this->profile->company->nombre)
            ->line('Nombre: '.$this->profile->nombre_completo)
            ->line('Email: '.($this->profile->email ?? '—'))
            ->line('Teléfono: '.($this->profile->telefono ?? '—'))
            ->action('Ver perfil', route('companies.profiles.show', [$this->profile->company, $this->profile]));
    }

    public function toSlack(object $notifiable): SlackMessage
    {
        return (new SlackMessage)
            ->text('🆕 Nuevo lead: '.$this->profile->nombre_completo.' en '.$this->profile->company->nombre);
    }
}
