<?php

use App\Livewire\Catalogs\FormCrud;
use App\Models\ApiClient;
use App\Models\Company;
use App\Models\Form;
use App\Models\LeadSource;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

function formCrudFixtures(): array
{
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    $leadSource = LeadSource::create([
        'company_id' => $company->id,
        'nombre' => 'Webinar',
        'slug' => 'webinar',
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

    return [$company, $admin, $comercial, $leadSource];
}

test('un admin puede crear un formulario', function () {
    [$company, $admin, , $leadSource] = formCrudFixtures();

    Livewire::actingAs($admin)
        ->test(FormCrud::class, ['company' => $company])
        ->assertOk()
        ->callTableAction('crear', data: [
            'nombre' => 'Registro Webinar Julio',
            'lead_source_id' => $leadSource->id,
        ])
        ->assertOk();

    expect(Form::where('company_id', $company->id)->where('nombre', 'Registro Webinar Julio')->exists())->toBeTrue();
});

test('un comercial puede ver la lista pero no crear/editar/eliminar formularios', function () {
    [$company, , $comercial, $leadSource] = formCrudFixtures();

    $form = Form::create([
        'company_id' => $company->id,
        'lead_source_id' => $leadSource->id,
        'nombre' => 'Registro Webinar',
    ]);

    Livewire::actingAs($comercial)
        ->test(FormCrud::class, ['company' => $company])
        ->assertOk()
        ->assertSee('Registro Webinar');

    expect($comercial->can('create', [Form::class, $company]))->toBeFalse();
    expect($comercial->can('update', $form))->toBeFalse();
    expect($comercial->can('delete', $form))->toBeFalse();
});

test('eliminar un formulario tambien elimina sus api keys en cascada', function () {
    [$company, $admin, , $leadSource] = formCrudFixtures();

    $form = Form::create([
        'company_id' => $company->id,
        'lead_source_id' => $leadSource->id,
        'nombre' => 'Registro Webinar',
    ]);

    [, $hash] = ApiClient::generateKey();
    $apiClient = ApiClient::create([
        'company_id' => $company->id,
        'form_id' => $form->id,
        'nombre' => 'Producción',
        'api_key_hash' => $hash,
    ]);

    Livewire::actingAs($admin)
        ->test(FormCrud::class, ['company' => $company])
        ->callTableAction('eliminar', $form)
        ->assertOk();

    expect(Form::find($form->id))->toBeNull();
    expect(ApiClient::find($apiClient->id))->toBeNull();
});
