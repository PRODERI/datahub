<?php

namespace App\Jobs;

use App\Enums\TriggerType;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRun;
use App\Models\Profile;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RunEmailCampaignJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public EmailCampaign $campaign,
        public TriggerType $triggerType = TriggerType::Sistema,
    ) {}

    /**
     * Reenvía SIEMPRE a todos los perfiles que estén en el estado
     * configurado en este momento (recordatorio recurrente, no "una vez
     * por perfil" — decisión confirmada con el usuario). Un
     * EmailCampaignRun agrupa este disparo para que el Historial se vea
     * como "se disparó tal día, X enviados, Y fallidos" en vez de miles
     * de filas sueltas.
     */
    public function handle(): void
    {
        $run = EmailCampaignRun::create([
            'email_campaign_id' => $this->campaign->id,
            'trigger_type' => $this->triggerType,
            'started_at' => now(),
        ]);

        $this->campaign->loadMissing('template');
        $template = $this->campaign->template;

        Profile::query()
            ->forCompany($this->campaign->company_id)
            ->where('profile_status_id', $this->campaign->profile_status_id)
            ->emailable()
            ->chunkById(500, function ($profiles) use ($run, $template): void {
                $run->increment('total_profiles', $profiles->count());

                foreach ($profiles as $profile) {
                    SendCampaignEmailJob::dispatch($run, $profile, $template);
                }
            });

        // Marca que se terminó de ENCOLAR, no que ya se enviaron todos los
        // correos — los SendCampaignEmailJob siguen procesándose async.
        $run->update(['finished_at' => now()]);
    }
}
