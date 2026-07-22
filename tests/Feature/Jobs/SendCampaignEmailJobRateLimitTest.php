<?php

use App\Enums\EmailFrequency;
use App\Enums\TriggerType;
use App\Jobs\SendCampaignEmailJob;
use App\Models\Company;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignRun;
use App\Models\EmailTemplate;
use App\Models\Profile;
use App\Models\ProfileStatus;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Support\Facades\RateLimiter as RateLimiterFacade;

test('el job declara el middleware RateLimited de email-campaign-send', function () {
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    $status = ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'No Afiliado',
        'slug' => 'no-afiliado',
        'is_default' => true,
    ]);

    $template = EmailTemplate::create([
        'company_id' => $company->id,
        'nombre' => 'Recordatorio',
        'asunto' => 'Hola',
        'contenido' => '<p>Hola</p>',
        'es_html_crudo' => true,
    ]);

    $campaign = EmailCampaign::create([
        'company_id' => $company->id,
        'email_template_id' => $template->id,
        'profile_status_id' => $status->id,
        'nombre' => 'Campaña',
        'frecuencia' => EmailFrequency::Diario,
        'hora' => '08:00:00',
    ]);

    $run = EmailCampaignRun::create([
        'email_campaign_id' => $campaign->id,
        'trigger_type' => TriggerType::Manual,
        'started_at' => now(),
    ]);

    $profile = Profile::create([
        'company_id' => $company->id,
        'nombres' => 'Juan',
        'email' => 'juan@test.com',
        'profile_status_id' => $status->id,
    ]);

    $job = new SendCampaignEmailJob($run, $profile, $template);

    expect($job->middleware())->toHaveCount(1);
    expect($job->middleware()[0])->toBeInstanceOf(RateLimited::class);
});

test('el limite de envio respeta email_campaigns_rate_limit_per_minute configurado en la empresa', function () {
    $company = Company::create([
        'nombre' => 'ACME',
        'slug' => 'acme',
        'email_campaigns_rate_limit_per_minute' => 5,
    ]);

    $status = ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'No Afiliado',
        'slug' => 'no-afiliado',
        'is_default' => true,
    ]);

    $template = EmailTemplate::create([
        'company_id' => $company->id,
        'nombre' => 'Recordatorio',
        'asunto' => 'Hola',
        'contenido' => '<p>Hola</p>',
        'es_html_crudo' => true,
    ]);

    $campaign = EmailCampaign::create([
        'company_id' => $company->id,
        'email_template_id' => $template->id,
        'profile_status_id' => $status->id,
        'nombre' => 'Campaña',
        'frecuencia' => EmailFrequency::Diario,
        'hora' => '08:00:00',
    ]);

    $run = EmailCampaignRun::create([
        'email_campaign_id' => $campaign->id,
        'trigger_type' => TriggerType::Manual,
        'started_at' => now(),
    ]);

    $profile = Profile::create([
        'company_id' => $company->id,
        'nombres' => 'Juan',
        'email' => 'juan@test.com',
        'profile_status_id' => $status->id,
    ]);

    $job = new SendCampaignEmailJob($run, $profile, $template);

    $limiter = RateLimiterFacade::limiter('email-campaign-send');
    $limit = $limiter($job);

    expect($limit->maxAttempts)->toBe(5);
});
