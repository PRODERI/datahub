<?php

use App\Livewire\Catalogs\ProfileStatusCrud;
use App\Models\Company;
use App\Models\Profile;
use App\Models\ProfileStatus;
use App\Models\ProfileStatusHistory;
use App\Models\Role;
use App\Models\User;
use Livewire\Livewire;

function profileStatusCrudFixtures(): array
{
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

    $admin = User::factory()->create();
    $company->users()->syncWithoutDetaching([$admin->id]);
    setPermissionsTeamId($company->id);
    $admin->assignRole('admin');

    return [$company, $admin];
}

test('un admin puede ver el listado de estados de perfil', function () {
    [$company, $admin] = profileStatusCrudFixtures();

    ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'No Afiliado',
        'slug' => 'no-afiliado',
        'is_default' => true,
    ]);

    Livewire::actingAs($admin)
        ->test(ProfileStatusCrud::class, ['company' => $company])
        ->assertOk()
        ->assertSee('No Afiliado');
});

test('eliminar un estado usado en historial muestra error en vez de 500', function () {
    [$company, $admin] = profileStatusCrudFixtures();

    $status = ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'No Afiliado',
        'slug' => 'no-afiliado',
        'is_default' => true,
    ]);

    $profile = Profile::create([
        'company_id' => $company->id,
        'nombres' => 'Cliente',
        'profile_status_id' => $status->id,
    ]);

    ProfileStatusHistory::create([
        'profile_id' => $profile->id,
        'to_status_id' => $status->id,
        'trigger_type' => 'manual',
    ]);

    Livewire::actingAs($admin)
        ->test(ProfileStatusCrud::class, ['company' => $company])
        ->callTableAction('eliminar', $status)
        ->assertOk();

    expect(ProfileStatus::find($status->id))->not->toBeNull();
});
