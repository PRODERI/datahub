<?php

use App\Enums\CompanyPermission;
use App\Livewire\Admin\RoleCrud;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

function roleCrudFixtures(): array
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

    return [$company, $admin, $comercial];
}

test('un admin puede crear un rol personalizado con permisos especificos', function () {
    [$company, $admin] = roleCrudFixtures();

    Livewire::actingAs($admin)
        ->test(RoleCrud::class, ['company' => $company])
        ->assertOk()
        ->callTableAction('crear', data: [
            'nombre' => 'Supervisor',
            'permisos' => [CompanyPermission::ManageCatalogs->value],
        ])
        ->assertOk();

    $role = Role::where('name', 'Supervisor')->where('company_id', $company->id)->firstOrFail();

    expect($role->hasPermissionTo(CompanyPermission::ManageCatalogs->value))->toBeTrue();
    expect($role->hasPermissionTo(CompanyPermission::DeleteProfiles->value))->toBeFalse();
});

test('un usuario con un rol personalizado solo tiene los permisos otorgados', function () {
    [$company, $admin] = roleCrudFixtures();

    Livewire::actingAs($admin)
        ->test(RoleCrud::class, ['company' => $company])
        ->callTableAction('crear', data: [
            'nombre' => 'Supervisor',
            'permisos' => [CompanyPermission::ManageCatalogs->value],
        ]);

    $supervisor = User::factory()->create();
    $company->users()->syncWithoutDetaching([$supervisor->id]);
    setPermissionsTeamId($company->id);
    $supervisor->assignRole('Supervisor');

    expect($supervisor->hasPermissionInCompany($company, CompanyPermission::ManageCatalogs))->toBeTrue();
    expect($supervisor->hasPermissionInCompany($company, CompanyPermission::DeleteProfiles))->toBeFalse();
    expect($supervisor->hasPermissionInCompany($company, CompanyPermission::ManageUsers))->toBeFalse();
});

test('un comercial sin el permiso roles.gestionar no puede ver la gestion de roles', function () {
    [$company, , $comercial] = roleCrudFixtures();

    Livewire::actingAs($comercial)
        ->test(RoleCrud::class, ['company' => $company])
        ->assertForbidden();
});

test('un admin puede editar los permisos de su propio rol admin o comercial, son independientes por empresa', function () {
    [$company, $admin] = roleCrudFixtures();

    $comercialRole = Role::where('name', 'comercial')->where('company_id', $company->id)->firstOrFail();

    Livewire::actingAs($admin)
        ->test(RoleCrud::class, ['company' => $company])
        ->callTableAction('editarPermisos', $comercialRole, data: [
            'permisos' => [CompanyPermission::ManageCatalogs->value],
        ])
        ->assertOk();

    expect($comercialRole->fresh()->hasPermissionTo(CompanyPermission::ManageCatalogs->value))->toBeTrue();

    // Otra empresa no se ve afectada por este cambio — cada empresa tiene su propia fila de 'comercial'.
    $otherCompany = Company::create(['nombre' => 'Otra', 'slug' => 'otra']);
    RoleSeeder::seedForCompany($otherCompany);
    $otherComercialRole = Role::where('name', 'comercial')->where('company_id', $otherCompany->id)->firstOrFail();

    expect($otherComercialRole->hasPermissionTo(CompanyPermission::ManageCatalogs->value))->toBeFalse();
});

test('eliminar un rol con usuarios asignados muestra error en vez de borrarlo', function () {
    [$company, $admin] = roleCrudFixtures();

    $comercialRole = Role::where('name', 'comercial')->where('company_id', $company->id)->firstOrFail();

    Livewire::actingAs($admin)
        ->test(RoleCrud::class, ['company' => $company])
        ->callTableAction('eliminar', $comercialRole)
        ->assertOk();

    expect(Role::find($comercialRole->id))->not->toBeNull();
});

test('crear un rol con un nombre ya usado en la misma empresa falla la validacion', function () {
    [$company, $admin] = roleCrudFixtures();

    Livewire::actingAs($admin)
        ->test(RoleCrud::class, ['company' => $company])
        ->callTableAction('crear', data: [
            'nombre' => 'admin',
            'permisos' => [],
        ])
        ->assertHasTableActionErrors(['nombre']);

    expect(Role::where('company_id', $company->id)->where('name', 'admin')->count())->toBe(1);
});
