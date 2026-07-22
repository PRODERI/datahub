<?php

namespace App\Jobs;

use App\Enums\EmailCampaignLogStatus;
use App\Mail\CampaignMail;
use App\Models\EmailCampaignLog;
use App\Models\EmailCampaignRun;
use App\Models\EmailTemplate;
use App\Models\Profile;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendCampaignEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public EmailCampaignRun $run,
        public Profile $profile,
        public EmailTemplate $template,
    ) {}

    /**
     * Un correo por perfil, encolado individualmente — así una dirección
     * inválida no tumba el lote completo y el worker throttle naturalmente
     * el envío masivo. El fallo se atrapa y se registra, nunca se relanza
     * (no queremos reintentos automáticos de un email que ya falló).
     */
    public function handle(): void
    {
        try {
            Mail::to($this->profile->email)->send(new CampaignMail($this->template, $this->profile));

            EmailCampaignLog::create([
                'email_campaign_run_id' => $this->run->id,
                'profile_id' => $this->profile->id,
                'status' => EmailCampaignLogStatus::Enviado,
            ]);
            $this->run->increment('sent_count');
        } catch (Throwable $e) {
            EmailCampaignLog::create([
                'email_campaign_run_id' => $this->run->id,
                'profile_id' => $this->profile->id,
                'status' => EmailCampaignLogStatus::Fallido,
                'error' => $e->getMessage(),
            ]);
            $this->run->increment('failed_count');
        }
    }
}
