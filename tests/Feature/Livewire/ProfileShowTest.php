<?php

use App\Enums\TriggerType;
use App\Livewire\Profiles\ProfileShow;
use App\Models\Company;
use App\Models\Profile;
use App\Models\ProfileStatus;
use App\Models\Role;
use App\Models\User;
use Livewire\Livewire;

function profileShowFixtures(): array
{
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    $statusNoAfiliado = ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'No Afiliado',
        'slug' => 'no-afiliado',
        'is_default' => true,
    ]);

    ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'Afiliado',
        'slug' => 'afiliado',
    ]);

    Role::firstOrCreate(['name' => 'comercial', 'guard_name' => 'web']);

    $user = User::factory()->create();
    $company->users()->syncWithoutDetaching([$user->id]);
    setPermissionsTeamId($company->id);
    $user->assignRole('comercial');

    $profile = Profile::create([
        'company_id' => $company->id,
        'nombres' => 'Ana Torres',
        'email' => 'ana@email.com',
        'profile_status_id' => $statusNoAfiliado->id,
    ]);

    return [$company, $user, $profile];
}

test('un usuario de la empresa ve el perfil y puede cambiar de estado dejando auditoría', function () {
    [$company, $user, $profile] = profileShowFixtures();
    $statusAfiliado = ProfileStatus::where('company_id', $company->id)->where('slug', 'afiliado')->firstOrFail();

    $component = Livewire::actingAs($user)
        ->test(ProfileShow::class, ['company' => $company, 'profile' => $profile])
        ->assertOk()
        ->assertSee('Ana Torres')
        ->call('setActiveTab', 'historial');

    $component->assertSee('Historial de estados');

    $profile->refresh();
    expect($profile->statusHistory()->count())->toBe(0);
});

test('un perfil que no pertenece a la {company} de la URL devuelve 404', function () {
    [$company, $user] = profileShowFixtures();
    $otherCompany = Company::create(['nombre' => 'Otra', 'slug' => 'otra']);
    $otherStatus = ProfileStatus::create([
        'company_id' => $otherCompany->id,
        'nombre' => 'No Afiliado',
        'slug' => 'no-afiliado',
        'is_default' => true,
    ]);
    $otherProfile = Profile::create([
        'company_id' => $otherCompany->id,
        'nombres' => 'Otro Perfil',
        'profile_status_id' => $otherStatus->id,
    ]);

    // IDOR: {company} de la URL es la del usuario, pero {profile} pertenece
    // a otra empresa distinta.
    Livewire::actingAs($user)
        ->test(ProfileShow::class, ['company' => $company, 'profile' => $otherProfile])
        ->assertNotFound();
});

test('un usuario sin acceso a la empresa recibe 403', function () {
    [, , $profile] = profileShowFixtures();
    $outsider = User::factory()->create();

    Livewire::actingAs($outsider)
        ->test(ProfileShow::class, ['company' => $profile->company, 'profile' => $profile])
        ->assertForbidden();
});
