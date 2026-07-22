<?php

use App\Enums\EmailCampaignLogStatus;
use App\Enums\EmailFrequency;
use App\Enums\TriggerType;
use App\Jobs\SendCampaignEmailJob;
use App\Mail\CampaignMail;
use App\Models\Company;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignLog;
use App\Models\EmailCampaignRun;
use App\Models\EmailTemplate;
use App\Models\Profile;
use App\Models\ProfileStatus;
use Illuminate\Support\Facades\Mail;

function sendCampaignEmailFixtures(): array
{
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
        'asunto' => 'Hola {{nombre}}',
        'contenido' => '<p>Afíliate ya, {{nombre}}</p>',
        'es_html_crudo' => true,
    ]);

    $campaign = EmailCampaign::create([
        'company_id' => $company->id,
        'email_template_id' => $template->id,
        'profile_status_id' => $status->id,
        'nombre' => 'Recordatorio semanal',
        'frecuencia' => EmailFrequency::Semanal,
        'dia_semana' => 1,
        'hora' => '08:00:00',
    ]);

    $run = EmailCampaignRun::create([
        'email_campaign_id' => $campaign->id,
        'trigger_type' => TriggerType::Sistema,
        'started_at' => now(),
    ]);

    $profile = Profile::create([
        'company_id' => $company->id,
        'nombres' => 'Juan',
        'apellidos' => 'Pérez',
        'email' => 'juan@test.com',
        'profile_status_id' => $status->id,
    ]);

    return [$run, $profile, $template];
}

test('un envio exitoso registra el log Enviado e incrementa sent_count', function () {
    Mail::fake();

    [$run, $profile, $template] = sendCampaignEmailFixtures();

    (new SendCampaignEmailJob($run, $profile, $template))->handle();

    Mail::assertSent(CampaignMail::class, fn (CampaignMail $mail) => $mail->profile->is($profile));

    $run->refresh();
    expect($run->sent_count)->toBe(1);
    expect($run->failed_count)->toBe(0);

    $log = EmailCampaignLog::where('email_campaign_run_id', $run->id)->firstOrFail();
    expect($log->status)->toBe(EmailCampaignLogStatus::Enviado);
    expect($log->profile_id)->toBe($profile->id);
});

test('un envio fallido registra el log Fallido con el mensaje de error y no relanza la excepcion', function () {
    Mail::shouldReceive('to')->andThrow(new Exception('SMTP caído'));

    [$run, $profile, $template] = sendCampaignEmailFixtures();

    (new SendCampaignEmailJob($run, $profile, $template))->handle();

    $run->refresh();
    expect($run->sent_count)->toBe(0);
    expect($run->failed_count)->toBe(1);

    $log = EmailCampaignLog::where('email_campaign_run_id', $run->id)->firstOrFail();
    expect($log->status)->toBe(EmailCampaignLogStatus::Fallido);
    expect($log->error)->toBe('SMTP caído');
});
