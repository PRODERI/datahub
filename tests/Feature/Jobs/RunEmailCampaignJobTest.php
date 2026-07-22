<?php

use App\Enums\EmailFrequency;
use App\Enums\TriggerType;
use App\Jobs\RunEmailCampaignJob;
use App\Jobs\SendCampaignEmailJob;
use App\Models\Company;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRun;
use App\Models\EmailTemplate;
use App\Models\Profile;
use App\Models\ProfileStatus;
use Illuminate\Support\Facades\Queue;

function runEmailCampaignFixtures(): array
{
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    $noAfiliado = ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'No Afiliado',
        'slug' => 'no-afiliado',
        'is_default' => true,
    ]);

    $asociado = ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'Asociado',
        'slug' => 'asociado',
    ]);

    $template = EmailTemplate::create([
        'company_id' => $company->id,
        'nombre' => 'Recordatorio',
        'asunto' => 'Hola {{nombre}}',
        'contenido' => '<p>Afíliate</p>',
        'es_html_crudo' => true,
    ]);

    $campaign = EmailCampaign::create([
        'company_id' => $company->id,
        'email_template_id' => $template->id,
        'profile_status_id' => $noAfiliado->id,
        'nombre' => 'Recordatorio semanal',
        'frecuencia' => EmailFrequency::Semanal,
        'dia_semana' => 1,
        'hora' => '08:00:00',
    ]);

    // Emailable, del estado objetivo — sí debe encolarse.
    Profile::create([
        'company_id' => $company->id,
        'nombres' => 'Con Email',
        'email' => 'con-email@test.com',
        'profile_status_id' => $noAfiliado->id,
    ]);

    // Opt-out — no debe encolarse aunque esté en el estado objetivo.
    Profile::create([
        'company_id' => $company->id,
        'nombres' => 'Dado De Baja',
        'email' => 'baja@test.com',
        'email_opt_out_at' => now(),
        'profile_status_id' => $noAfiliado->id,
    ]);

    // Sin email — no debe encolarse.
    Profile::create([
        'company_id' => $company->id,
        'nombres' => 'Sin Email',
        'profile_status_id' => $noAfiliado->id,
    ]);

    // Estado distinto al objetivo — no debe encolarse.
    Profile::create([
        'company_id' => $company->id,
        'nombres' => 'Ya Asociado',
        'email' => 'asociado@test.com',
        'profile_status_id' => $asociado->id,
    ]);

    return [$company, $campaign];
}

test('solo encola SendCampaignEmailJob para perfiles emailable del estado objetivo', function () {
    Queue::fake();

    [, $campaign] = runEmailCampaignFixtures();

    (new RunEmailCampaignJob($campaign))->handle();

    Queue::assertPushed(SendCampaignEmailJob::class, 1);

    $run = EmailCampaignRun::where('email_campaign_id', $campaign->id)->firstOrFail();
    expect($run->trigger_type)->toBe(TriggerType::Sistema);
    expect($run->total_profiles)->toBe(1);
    expect($run->started_at)->not->toBeNull();
    expect($run->finished_at)->not->toBeNull();
});

test('un disparo manual queda registrado con trigger_type Manual', function () {
    Queue::fake();

    [, $campaign] = runEmailCampaignFixtures();

    (new RunEmailCampaignJob($campaign, TriggerType::Manual))->handle();

    $run = EmailCampaignRun::where('email_campaign_id', $campaign->id)->firstOrFail();
    expect($run->trigger_type)->toBe(TriggerType::Manual);
});
