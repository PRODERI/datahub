<?php

use App\Enums\EmailFrequency;
use App\Models\Company;
use App\Models\EmailCampaign;
use App\Models\EmailTemplate;
use App\Models\ProfileStatus;

function makeEmailCampaign(EmailFrequency $frecuencia, ?int $diaSemana = null, ?int $diaMes = null, string $hora = '08:30:00'): EmailCampaign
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
        'contenido' => '<p>Contenido</p>',
        'es_html_crudo' => true,
    ]);

    return EmailCampaign::create([
        'company_id' => $company->id,
        'email_template_id' => $template->id,
        'profile_status_id' => $status->id,
        'nombre' => 'Campaña de prueba',
        'frecuencia' => $frecuencia,
        'dia_semana' => $diaSemana,
        'dia_mes' => $diaMes,
        'hora' => $hora,
    ]);
}

test('toCronExpression para frecuencia diaria', function () {
    $campaign = makeEmailCampaign(EmailFrequency::Diario, hora: '08:30:00');

    expect($campaign->toCronExpression())->toBe('30 8 * * *');
});

test('toCronExpression para frecuencia semanal', function () {
    $campaign = makeEmailCampaign(EmailFrequency::Semanal, diaSemana: 1, hora: '09:00:00');

    expect($campaign->toCronExpression())->toBe('0 9 * * 1');
});

test('toCronExpression para frecuencia mensual', function () {
    $campaign = makeEmailCampaign(EmailFrequency::Mensual, diaMes: 15, hora: '23:05:00');

    expect($campaign->toCronExpression())->toBe('5 23 15 * *');
});

test('toCronExpression acepta dia_mes 31 aunque no corra en meses cortos', function () {
    $campaign = makeEmailCampaign(EmailFrequency::Mensual, diaMes: 31, hora: '00:00:00');

    expect($campaign->toCronExpression())->toBe('0 0 31 * *');
});
