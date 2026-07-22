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
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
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
     * Sin límite de reintentos por número fijo: con RateLimited, un job
     * puede quedar "released" (no fallido) muchas veces mientras espera su
     * turno en una campaña grande — un $tries fijo bajo lo mandaría a
     * failed_jobs sin haberse enviado nunca. retryUntil() es el patrón
     * recomendado por Laravel para esta combinación.
     */
    public function retryUntil(): Carbon
    {
        return now()->addHours(6);
    }

    /**
     * Throttle configurable por empresa (Configuración →
     * "Límite de envío de campañas de email") — sin esto, una campaña de
     * miles de perfiles se enviaría toda de golpe y el proveedor SMTP
     * (Mailjet) podría detectarlo como envío anómalo y limitar/suspender
     * la cuenta. Ver RateLimiter::for('email-campaign-send', ...) en
     * AppServiceProvider.
     *
     * @return array<int, RateLimited>
     */
    public function middleware(): array
    {
        return [new RateLimited('email-campaign-send')];
    }

    /**
     * Un correo por perfil, encolado individualmente — así una dirección
     * inválida no tumba el lote completo. El fallo se atrapa y se
     * registra, nunca se relanza (no queremos reintentos automáticos de
     * un email que ya falló de verdad, a diferencia de un release por
     * rate limit, que no pasa por aquí).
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
