<?php

use App\Enums\EmailFrequency;
use App\Enums\TriggerType;
use App\Jobs\RunEmailCampaignJob;
use App\Livewire\Emails\EmailCampaignCrud;
use App\Models\Company;
use App\Models\EmailCampaign;
use App\Models\EmailTemplate;
use App\Models\ProfileStatus;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

function emailCampaignCrudFixtures(): array
{
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    RoleSeeder::seedForCompany($company);

    $admin = User::factory()->create();
    $company->users()->syncWithoutDetaching([$admin->id]);
    setPermissionsTeamId($company->id);
    $admin->assignRole('admin');

    $comercial = User::factory()->create();
    $company->users()->syncWithoutDetaching([$comercial->id]);
    setPermissionsTeamId($company->id);
    $comercial->assignRole('comercial');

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
        'contenido' => '<p>Afíliate</p>',
        'es_html_crudo' => true,
    ]);

    return [$company, $admin, $comercial, $status, $template];
}

test('un admin puede crear una campaña', function () {
    [$company, $admin, , $status, $template] = emailCampaignCrudFixtures();

    Livewire::actingAs($admin)
        ->test(EmailCampaignCrud::class, ['company' => $company])
        ->assertOk()
        ->callTableAction('crear', data: [
            'nombre' => 'Recordatorio semanal',
            'email_template_id' => $template->id,
            'profile_status_id' => $status->id,
            'frecuencia' => EmailFrequency::Semanal->value,
            'dia_semana' => 1,
            'hora' => '08:00',
        ])
        ->assertOk();

    expect(EmailCampaign::forCompany($company->id)->where('nombre', 'Recordatorio semanal')->exists())->toBeTrue();
});

test('un comercial no puede crear una campaña pero si verlas', function () {
    [$company, $admin, $comercial, $status, $template] = emailCampaignCrudFixtures();

    EmailCampaign::create([
        'company_id' => $company->id,
        'email_template_id' => $template->id,
        'profile_status_id' => $status->id,
        'nombre' => 'Ya existente',
        'frecuencia' => EmailFrequency::Diario,
        'hora' => '08:00:00',
    ]);

    Livewire::actingAs($comercial)
        ->test(EmailCampaignCrud::class, ['company' => $company])
        ->assertOk()
        ->assertSee('Ya existente');

    expect($comercial->can('create', [EmailCampaign::class, $company]))->toBeFalse();
});

test('enviar ahora despacha RunEmailCampaignJob con trigger Manual', function () {
    Queue::fake();

    [$company, $admin, , $status, $template] = emailCampaignCrudFixtures();

    $campaign = EmailCampaign::create([
        'company_id' => $company->id,
        'email_template_id' => $template->id,
        'profile_status_id' => $status->id,
        'nombre' => 'Recordatorio semanal',
        'frecuencia' => EmailFrequency::Semanal,
        'dia_semana' => 1,
        'hora' => '08:00:00',
    ]);

    Livewire::actingAs($admin)
        ->test(EmailCampaignCrud::class, ['company' => $company])
        ->callTableAction('enviarAhora', $campaign)
        ->assertOk();

    Queue::assertPushed(RunEmailCampaignJob::class, fn ($job) => $job->campaign->is($campaign) && $job->triggerType === TriggerType::Manual);
});

test('un comercial no puede usar enviar ahora', function () {
    Queue::fake();

    [$company, , $comercial, $status, $template] = emailCampaignCrudFixtures();

    $campaign = EmailCampaign::create([
        'company_id' => $company->id,
        'email_template_id' => $template->id,
        'profile_status_id' => $status->id,
        'nombre' => 'Recordatorio semanal',
        'frecuencia' => EmailFrequency::Diario,
        'hora' => '08:00:00',
    ]);

    expect($comercial->can('send', $campaign))->toBeFalse();

    Queue::assertNotPushed(RunEmailCampaignJob::class);
});
