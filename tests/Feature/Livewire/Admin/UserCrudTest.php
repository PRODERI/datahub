<?php

use App\Livewire\Admin\UserCrud;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Livewire\Livewire;

function userCrudFixtures(): array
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

test('un admin puede agregar un usuario nuevo a la empresa', function () {
    [$company, $admin] = userCrudFixtures();

    Livewire::actingAs($admin)
        ->test(UserCrud::class, ['company' => $company])
        ->assertOk()
        ->callTableAction('invitar', data: [
            'name' => 'Nuevo Comercial',
            'email' => 'nuevo@acme.test',
            'password' => 'password123',
            'role' => 'comercial',
        ])
        ->assertOk();

    $newUser = User::where('email', 'nuevo@acme.test')->firstOrFail();
    expect($newUser->belongsToCompany($company))->toBeTrue();

    setPermissionsTeamId($company->id);
    expect($newUser->hasRole('comercial'))->toBeTrue();
});

test('un admin puede cambiar el rol de un usuario', function () {
    [$company, $admin, $comercial] = userCrudFixtures();

    Livewire::actingAs($admin)
        ->test(UserCrud::class, ['company' => $company])
        ->callTableAction('cambiarRol', $comercial, data: ['role' => 'admin'])
        ->assertOk();

    setPermissionsTeamId($company->id);
    expect($comercial->fresh()->hasRole('admin'))->toBeTrue();
});

test('un admin puede quitar a un usuario de la empresa', function () {
    [$company, $admin, $comercial] = userCrudFixtures();

    Livewire::actingAs($admin)
        ->test(UserCrud::class, ['company' => $company])
        ->callTableAction('quitar', $comercial)
        ->assertOk();

    expect($comercial->fresh()->belongsToCompany($company))->toBeFalse();
});

test('un comercial no puede ver la gestion de usuarios', function () {
    [$company, , $comercial] = userCrudFixtures();

    Livewire::actingAs($comercial)
        ->test(UserCrud::class, ['company' => $company])
        ->assertForbidden();
});
