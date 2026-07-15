<?php

use App\Livewire\Catalogs\BusinessLineCrud;
use App\Models\BusinessLine;
use App\Models\Company;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Livewire\Livewire;

function businessLineCrudFixtures(): array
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

test('un admin puede ver el listado de lineas de negocio', function () {
    [$company, $admin] = businessLineCrudFixtures();

    Livewire::actingAs($admin)
        ->test(BusinessLineCrud::class, ['company' => $company])
        ->assertOk();
});

test('un comercial no puede crear/editar/eliminar lineas de negocio', function () {
    [$company, , $comercial] = businessLineCrudFixtures();

    $businessLine = BusinessLine::create([
        'company_id' => $company->id,
        'nombre' => 'Membresías',
        'slug' => 'membresias',
    ]);

    expect($comercial->can('create', [BusinessLine::class, $company]))->toBeFalse();
    expect($comercial->can('update', $businessLine))->toBeFalse();
    expect($comercial->can('delete', $businessLine))->toBeFalse();
});

test('eliminar una linea de negocio con productos asociados muestra error en vez de 500', function () {
    [$company, $admin] = businessLineCrudFixtures();

    $businessLine = BusinessLine::create([
        'company_id' => $company->id,
        'nombre' => 'Membresías',
        'slug' => 'membresias',
    ]);

    Product::create([
        'company_id' => $company->id,
        'business_line_id' => $businessLine->id,
        'nombre' => 'Membresía Anual',
    ]);

    Livewire::actingAs($admin)
        ->test(BusinessLineCrud::class, ['company' => $company])
        ->callTableAction('eliminar', $businessLine)
        ->assertOk();

    expect(BusinessLine::find($businessLine->id))->not->toBeNull();
});
