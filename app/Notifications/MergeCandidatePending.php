<?php

namespace App\Notifications;

use App\Models\ProfileMergeCandidate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Slack\SlackMessage;

class MergeCandidatePending extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ProfileMergeCandidate $candidate)
    {
        $this->candidate->loadMissing(['company', 'profileA', 'profileB']);
    }

    public function via(object $notifiable): array
    {
        return $notifiable instanceof AnonymousNotifiable ? ['slack'] : ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Conflicto de perfiles por revisar')
            ->greeting('Se detectó un posible duplicado en '.$this->candidate->company->nombre)
            ->line('Coincidencia por: '.$this->candidate->matched_by->value)
            ->line('Perfil A: '.$this->candidate->profileA->nombre_completo.' ('.($this->candidate->profileA->email ?? '—').')')
            ->line('Perfil B: '.$this->candidate->profileB->nombre_completo.' ('.($this->candidate->profileB->email ?? '—').')')
            ->action('Revisar conflicto', route('companies.merge-candidates.index', $this->candidate->company));
    }

    public function toSlack(object $notifiable): SlackMessage
    {
        return (new SlackMessage)
            ->text('⚠️ Conflicto de perfiles por revisar en '.$this->candidate->company->nombre.' — coincidencia por '.$this->candidate->matched_by->value);
    }
}
