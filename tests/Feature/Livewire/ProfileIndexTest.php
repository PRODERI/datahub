<?php

use App\Livewire\Profiles\ProfileIndex;
use App\Models\Company;
use App\Models\Profile;
use App\Models\ProfileStatus;
use App\Models\Role;
use App\Models\User;
use Livewire\Livewire;

function profileIndexFixtures(): array
{
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    $status = ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'No Afiliado',
        'slug' => 'no-afiliado',
        'is_default' => true,
    ]);

    Role::firstOrCreate(['name' => 'comercial', 'guard_name' => 'web']);

    $user = User::factory()->create();
    $company->users()->syncWithoutDetaching([$user->id]);
    setPermissionsTeamId($company->id);
    $user->assignRole('comercial');

    $profile = Profile::create([
        'company_id' => $company->id,
        'nombres' => 'Juan Pérez',
        'email' => 'juan@email.com',
        'profile_status_id' => $status->id,
    ]);

    return [$company, $user, $profile];
}

test('un usuario autenticado de la empresa ve la tabla de perfiles', function () {
    [$company, $user, $profile] = profileIndexFixtures();

    Livewire::actingAs($user)
        ->test(ProfileIndex::class, ['company' => $company])
        ->assertOk()
        ->assertSee('Juan Pérez');
});

test('un usuario que no pertenece a la empresa no puede ver el listado', function () {
    [$company] = profileIndexFixtures();
    $outsider = User::factory()->create();

    Livewire::actingAs($outsider)
        ->test(ProfileIndex::class, ['company' => $company])
        ->assertForbidden();
});
