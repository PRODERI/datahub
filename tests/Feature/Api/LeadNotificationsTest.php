<?php

use App\Models\ApiClient;
use App\Models\Company;
use App\Models\DocumentType;
use App\Models\Form;
use App\Models\LeadSource;
use App\Models\ProfileStatus;
use App\Models\User;
use App\Notifications\MergeCandidatePending;
use App\Notifications\NewLeadRegistered;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Notification;

function leadNotificationFixtures(bool $notifyNewLeads = true): array
{
    $company = Company::create([
        'nombre' => 'ACME',
        'slug' => 'acme',
        'notify_new_leads' => $notifyNewLeads,
    ]);

    ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'No Afiliado',
        'slug' => 'no-afiliado',
        'is_default' => true,
    ]);

    DocumentType::firstOrCreate(['codigo' => 'CC'], ['nombre' => 'Cédula de Ciudadanía']);

    $leadSource = LeadSource::create(['company_id' => $company->id, 'nombre' => 'Webinar', 'slug' => 'webinar']);
    $form = Form::create(['company_id' => $company->id, 'lead_source_id' => $leadSource->id, 'nombre' => 'Registro']);

    [$plainKey, $hash] = ApiClient::generateKey();
    $apiClient = ApiClient::create([
        'company_id' => $company->id,
        'form_id' => $form->id,
        'nombre' => 'Formulario Webinar',
        'api_key_hash' => $hash,
    ]);

    RoleSeeder::seedForCompany($company);

    $admin = User::factory()->create();
    $company->users()->syncWithoutDetaching([$admin->id]);
    setPermissionsTeamId($company->id);
    $admin->assignRole('admin');

    $comercial = User::factory()->create();
    $company->users()->syncWithoutDetaching([$comercial->id]);
    setPermissionsTeamId($company->id);
    $comercial->assignRole('comercial');

    return [$company, $plainKey, $admin, $comercial];
}

test('un lead nuevo notifica a los comerciales (no a los admins) solo si notify_new_leads esta activo', function () {
    Notification::fake();

    [, $plainKey, $admin, $comercial] = leadNotificationFixtures(notifyNewLeads: true);

    $this->postJson('/api/v1/leads', [
        'profile' => ['numero_documento' => '111', 'nombre_completo' => 'Juan Pérez'],
    ], ['Authorization' => "Bearer {$plainKey}"])->assertStatus(201);

    Notification::assertSentTimes(NewLeadRegistered::class, 1);
    Notification::assertSentTo($comercial, NewLeadRegistered::class);
    Notification::assertNotSentTo($admin, NewLeadRegistered::class);
});

test('un lead nuevo no notifica si notify_new_leads esta desactivado', function () {
    Notification::fake();

    [, $plainKey] = leadNotificationFixtures(notifyNewLeads: false);

    $this->postJson('/api/v1/leads', [
        'profile' => ['numero_documento' => '111', 'nombre_completo' => 'Juan Pérez'],
    ], ['Authorization' => "Bearer {$plainKey}"])->assertStatus(201);

    Notification::assertNothingSent();
});

test('un conflicto de dedup notifica siempre, sin importar notify_new_leads', function () {
    Notification::fake();

    [, $plainKey] = leadNotificationFixtures(notifyNewLeads: false);

    $this->postJson('/api/v1/leads', [
        'profile' => ['numero_documento' => '111', 'email' => 'a@email.com', 'nombre_completo' => 'A'],
    ], ['Authorization' => "Bearer {$plainKey}"])->assertStatus(201);

    $this->postJson('/api/v1/leads', [
        'profile' => ['numero_documento' => '222', 'email' => 'b@email.com', 'nombre_completo' => 'B'],
    ], ['Authorization' => "Bearer {$plainKey}"])->assertStatus(201);

    $this->postJson('/api/v1/leads', [
        'profile' => ['numero_documento' => '111', 'email' => 'b@email.com', 'nombre_completo' => 'A otra vez'],
    ], ['Authorization' => "Bearer {$plainKey}"])->assertStatus(201)->assertJsonPath('status', 'conflict');

    Notification::assertSentTimes(MergeCandidatePending::class, 1);
});
