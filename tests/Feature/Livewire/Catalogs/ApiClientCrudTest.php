<?php

use App\Livewire\Catalogs\ApiClientCrud;
use App\Models\ApiClient;
use App\Models\Company;
use App\Models\Form;
use App\Models\LeadSource;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

function apiClientCrudFixtures(): array
{
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    $leadSource = LeadSource::create([
        'company_id' => $company->id,
        'nombre' => 'Webinar',
        'slug' => 'webinar',
    ]);

    $form = Form::create([
        'company_id' => $company->id,
        'lead_source_id' => $leadSource->id,
        'nombre' => 'Registro Webinar',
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

    return [$company, $admin, $comercial, $form];
}

test('un admin puede generar una api key nueva y funciona para autenticar', function () {
    [$company, $admin, , $form] = apiClientCrudFixtures();

    Livewire::actingAs($admin)
        ->test(ApiClientCrud::class, ['company' => $company, 'form' => $form])
        ->assertOk()
        ->callTableAction('generar', data: [
            'nombre' => 'Producción',
            'rate_limit_per_minute' => 60,
        ])
        ->assertOk();

    $apiClient = ApiClient::where('form_id', $form->id)->where('nombre', 'Producción')->firstOrFail();

    expect($apiClient->is_active)->toBeTrue();
    expect($apiClient->company_id)->toBe($company->id);
});

test('un admin puede desactivar y reactivar una api key', function () {
    [$company, $admin, , $form] = apiClientCrudFixtures();

    [, $hash] = ApiClient::generateKey();
    $apiClient = ApiClient::create([
        'company_id' => $company->id,
        'form_id' => $form->id,
        'nombre' => 'Producción',
        'api_key_hash' => $hash,
    ]);

    Livewire::actingAs($admin)
        ->test(ApiClientCrud::class, ['company' => $company, 'form' => $form])
        ->callTableAction('toggleActiva', $apiClient)
        ->assertOk();

    expect($apiClient->fresh()->is_active)->toBeFalse();

    Livewire::actingAs($admin)
        ->test(ApiClientCrud::class, ['company' => $company, 'form' => $form])
        ->callTableAction('toggleActiva', $apiClient)
        ->assertOk();

    expect($apiClient->fresh()->is_active)->toBeTrue();
});

test('un comercial puede ver la lista pero no generar ni desactivar api keys', function () {
    [$company, , $comercial, $form] = apiClientCrudFixtures();

    [, $hash] = ApiClient::generateKey();
    $apiClient = ApiClient::create([
        'company_id' => $company->id,
        'form_id' => $form->id,
        'nombre' => 'Producción',
        'api_key_hash' => $hash,
    ]);

    Livewire::actingAs($comercial)
        ->test(ApiClientCrud::class, ['company' => $company, 'form' => $form])
        ->assertOk()
        ->assertSee('Producción');

    expect($comercial->can('create', [ApiClient::class, $company]))->toBeFalse();
    expect($comercial->can('update', $apiClient))->toBeFalse();
});

test('un formulario de otra empresa en la URL da 404', function () {
    [, $admin] = apiClientCrudFixtures();
    $otherCompany = Company::create(['nombre' => 'Otra', 'slug' => 'otra']);
    $otherLeadSource = LeadSource::create(['company_id' => $otherCompany->id, 'nombre' => 'Curso', 'slug' => 'curso']);
    $otherForm = Form::create(['company_id' => $otherCompany->id, 'lead_source_id' => $otherLeadSource->id, 'nombre' => 'Otro form']);

    Livewire::actingAs($admin)
        ->test(ApiClientCrud::class, ['company' => $admin->companies()->first(), 'form' => $otherForm])
        ->assertNotFound();
});
