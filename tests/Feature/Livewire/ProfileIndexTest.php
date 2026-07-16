<?php

use App\Livewire\Profiles\ProfileIndex;
use App\Models\Company;
use App\Models\DocumentType;
use App\Models\Profile;
use App\Models\ProfileMergeCandidate;
use App\Models\ProfileStatus;
use App\Models\User;
use Database\Seeders\RoleSeeder;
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

    RoleSeeder::seedForCompany($company);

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

test('el buscador filtra por nombre o por numero de documento', function () {
    [$company, $user, $profile] = profileIndexFixtures();

    $status = ProfileStatus::where('company_id', $company->id)->firstOrFail();
    $otro = Profile::create([
        'company_id' => $company->id,
        'nombres' => 'María Gómez',
        'numero_documento' => '1020304050',
        'profile_status_id' => $status->id,
    ]);

    Livewire::actingAs($user)
        ->test(ProfileIndex::class, ['company' => $company])
        ->set('tableSearch', 'Juan')
        ->assertSee('Juan Pérez')
        ->assertDontSee('María Gómez');

    Livewire::actingAs($user)
        ->test(ProfileIndex::class, ['company' => $company])
        ->set('tableSearch', '1020304050')
        ->assertSee('María Gómez')
        ->assertDontSee($profile->nombre_completo);
});

test('un usuario que no pertenece a la empresa no puede ver el listado', function () {
    [$company] = profileIndexFixtures();
    $outsider = User::factory()->create();

    Livewire::actingAs($outsider)
        ->test(ProfileIndex::class, ['company' => $company])
        ->assertForbidden();
});

test('crear perfil permite elegir un estado inicial distinto al default', function () {
    [$company, $user] = profileIndexFixtures();

    $afiliado = ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'Afiliado',
        'slug' => 'afiliado',
    ]);

    Livewire::actingAs($user)
        ->test(ProfileIndex::class, ['company' => $company])
        ->callTableAction('crear', data: [
            'nombre_completo' => 'Nuevo Perfil',
            'email' => 'nuevo@email.com',
            'profile_status_id' => $afiliado->id,
        ])
        ->assertOk();

    $profile = Profile::where('email', 'nuevo@email.com')->firstOrFail();
    expect($profile->profile_status_id)->toBe($afiliado->id);
});

test('editar perfil actualiza los campos basicos sin tocar el estado', function () {
    [$company, $user, $profile] = profileIndexFixtures();

    Livewire::actingAs($user)
        ->test(ProfileIndex::class, ['company' => $company])
        ->callTableAction('editar', $profile, data: [
            'nombre_completo' => 'Juan Pérez Editado',
            'email' => $profile->email,
            'telefono' => '3001234567',
            'ciudad' => 'Bogotá',
        ])
        ->assertOk();

    $profile->refresh();
    expect($profile->nombres)->toBe('Juan Pérez Editado');
    expect($profile->telefono)->toBe('3001234567');
    expect($profile->ciudad)->toBe('Bogotá');
});

test('editar perfil con documento que coincide con otro perfil no lo guarda y deja un merge candidate', function () {
    [$company, $user, $profile] = profileIndexFixtures();

    $cc = DocumentType::firstOrCreate(['codigo' => 'CC'], ['nombre' => 'Cédula de Ciudadanía']);

    $status = ProfileStatus::where('company_id', $company->id)->firstOrFail();
    $otherProfile = Profile::create([
        'company_id' => $company->id,
        'nombres' => 'Otro Perfil',
        'document_type_id' => $cc->id,
        'numero_documento' => '999888777',
        'profile_status_id' => $status->id,
    ]);

    Livewire::actingAs($user)
        ->test(ProfileIndex::class, ['company' => $company])
        ->callTableAction('editar', $profile, data: [
            'nombre_completo' => $profile->nombre_completo,
            'document_type_id' => $cc->id,
            'numero_documento' => '999888777',
            'email' => $profile->email,
        ])
        ->assertOk();

    $profile->refresh();
    expect($profile->numero_documento)->not->toBe('999888777');
    expect(ProfileMergeCandidate::where('company_id', $company->id)->count())->toBe(1);

    $candidate = ProfileMergeCandidate::where('company_id', $company->id)->firstOrFail();
    expect([$candidate->profile_id_a, $candidate->profile_id_b])->toContain($profile->id, $otherProfile->id);
});
