<?php

use App\Livewire\Profiles\ProfileCommentsTable;
use App\Models\Company;
use App\Models\Profile;
use App\Models\ProfileComment;
use App\Models\ProfileStatus;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

function profileCommentsFixtures(): array
{
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    $status = ProfileStatus::create([
        'company_id' => $company->id, 'nombre' => 'No Afiliado', 'slug' => 'no-afiliado', 'is_default' => true,
    ]);

    RoleSeeder::seedForCompany($company);

    $comercial = User::factory()->create();
    $company->users()->syncWithoutDetaching([$comercial->id]);
    setPermissionsTeamId($company->id);
    $comercial->assignRole('comercial');

    $profile = Profile::create(['company_id' => $company->id, 'nombres' => 'Juan Pérez', 'profile_status_id' => $status->id]);

    return [$company, $comercial, $profile];
}

test('un comercial puede agregar un comentario al perfil', function () {
    [, $comercial, $profile] = profileCommentsFixtures();

    Livewire::actingAs($comercial)
        ->test(ProfileCommentsTable::class, ['profile' => $profile])
        ->callTableAction('comentar', data: ['comment' => 'Cliente interesado en membresía'])
        ->assertOk();

    $comment = ProfileComment::where('profile_id', $profile->id)->firstOrFail();
    expect($comment->comment)->toBe('Cliente interesado en membresía');
    expect($comment->user_id)->toBe($comercial->id);
});

test('un usuario que no pertenece a la empresa no puede comentar', function () {
    [, , $profile] = profileCommentsFixtures();
    $outsider = User::factory()->create();

    Livewire::actingAs($outsider)
        ->test(ProfileCommentsTable::class, ['profile' => $profile])
        ->callTableAction('comentar', data: ['comment' => 'No debería guardarse'])
        ->assertForbidden();

    expect(ProfileComment::where('profile_id', $profile->id)->count())->toBe(0);
});
