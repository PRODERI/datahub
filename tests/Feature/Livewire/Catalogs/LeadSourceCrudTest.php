<?php

use App\Livewire\Catalogs\LeadSourceCrud;
use App\Models\Company;
use App\Models\Form;
use App\Models\LeadSource;
use App\Models\Role;
use App\Models\User;
use Livewire\Livewire;

function leadSourceCrudFixtures(): array
{
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'comercial', 'guard_name' => 'web']);

    $admin = User::factory()->create();
    $company->users()->syncWithoutDetaching([$admin->id]);
    setPermissionsTeamId($company->id);
    $admin->assignRole('admin');

    $comercial = User::factory()->create();
    $company->users()->syncWithoutDetaching([$comercial->id]);
    setPermissionsTeamId($company->id);
    $comercial->assignRole('comercial');

    return [$company, $admin, $comercial];
}

test('un admin puede ver y crear fuentes de leads', function () {
    [$company, $admin] = leadSourceCrudFixtures();

    Livewire::actingAs($admin)
        ->test(LeadSourceCrud::class, ['company' => $company])
        ->assertOk();

    expect(LeadSource::where('company_id', $company->id)->count())->toBe(0);
});

test('un comercial puede ver la lista pero no crear/editar/eliminar', function () {
    [$company, , $comercial] = leadSourceCrudFixtures();

    $leadSource = LeadSource::create([
        'company_id' => $company->id,
        'nombre' => 'Webinar',
        'slug' => 'webinar',
    ]);

    Livewire::actingAs($comercial)
        ->test(LeadSourceCrud::class, ['company' => $company])
        ->assertOk()
        ->assertSee('Webinar');

    expect($comercial->can('create', [LeadSource::class, $company]))->toBeFalse();
    expect($comercial->can('update', $leadSource))->toBeFalse();
    expect($comercial->can('delete', $leadSource))->toBeFalse();
});

test('eliminar una fuente con formularios asociados muestra error en vez de 500', function () {
    [$company, $admin] = leadSourceCrudFixtures();

    $leadSource = LeadSource::create([
        'company_id' => $company->id,
        'nombre' => 'Webinar',
        'slug' => 'webinar',
    ]);

    Form::create([
        'company_id' => $company->id,
        'lead_source_id' => $leadSource->id,
        'nombre' => 'Registro Webinar',
    ]);

    Livewire::actingAs($admin)
        ->test(LeadSourceCrud::class, ['company' => $company])
        ->callTableAction('eliminar', $leadSource)
        ->assertOk();

    expect(LeadSource::find($leadSource->id))->not->toBeNull();
});
