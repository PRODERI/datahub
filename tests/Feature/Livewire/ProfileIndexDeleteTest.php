<?php

use App\Livewire\Profiles\ProfileIndex;
use App\Models\Company;
use App\Models\Profile;
use App\Models\ProfileStatus;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

function profileIndexDeleteFixtures(): array
{
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    $status = ProfileStatus::create([
        'company_id' => $company->id, 'nombre' => 'No Afiliado', 'slug' => 'no-afiliado', 'is_default' => true,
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

    $profile = Profile::create(['company_id' => $company->id, 'nombres' => 'Juan Pérez', 'profile_status_id' => $status->id]);

    return [$company, $admin, $comercial, $profile];
}

test('un admin puede eliminar (soft delete) un perfil', function () {
    [, $admin, , $profile] = profileIndexDeleteFixtures();

    Livewire::actingAs($admin)
        ->test(ProfileIndex::class, ['company' => $profile->company])
        ->callTableAction('eliminar', $profile)
        ->assertOk();

    expect(Profile::find($profile->id))->toBeNull();
    expect(Profile::withTrashed()->find($profile->id))->not->toBeNull();
});

test('un comercial no puede eliminar un perfil', function () {
    [, , $comercial, $profile] = profileIndexDeleteFixtures();

    Livewire::actingAs($comercial)
        ->test(ProfileIndex::class, ['company' => $profile->company])
        ->assertTableActionHidden('eliminar', $profile);

    expect($comercial->can('delete', $profile))->toBeFalse();
});
