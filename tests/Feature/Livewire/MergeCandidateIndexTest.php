<?php

use App\Enums\MatchedBy;
use App\Enums\MergeCandidateStatus;
use App\Livewire\MergeCandidates\MergeCandidateIndex;
use App\Models\Company;
use App\Models\Profile;
use App\Models\ProfileMergeCandidate;
use App\Models\ProfileStatus;
use App\Models\Role;
use App\Models\User;
use Livewire\Livewire;

function mergeCandidateFixtures(): array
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

    $profileA = Profile::create([
        'company_id' => $company->id,
        'nombres' => 'Perfil A',
        'numero_documento' => '111',
        'profile_status_id' => $status->id,
    ]);

    $profileB = Profile::create([
        'company_id' => $company->id,
        'nombres' => 'Perfil B',
        'email' => 'b@email.com',
        'profile_status_id' => $status->id,
    ]);

    $candidate = ProfileMergeCandidate::create([
        'company_id' => $company->id,
        'profile_id_a' => $profileA->id,
        'profile_id_b' => $profileB->id,
        'matched_by' => MatchedBy::Documento,
        'status' => MergeCandidateStatus::Pending,
    ]);

    return [$company, $user, $candidate, $profileA, $profileB];
}

test('un usuario de la empresa ve los candidatos pendientes de fusion', function () {
    [$company, $user] = mergeCandidateFixtures();

    Livewire::actingAs($user)
        ->test(MergeCandidateIndex::class, ['company' => $company])
        ->assertOk()
        ->assertSee('Perfil A')
        ->assertSee('Perfil B');
});

test('un usuario que no pertenece a la empresa recibe 403', function () {
    [$company] = mergeCandidateFixtures();
    $outsider = User::factory()->create();

    Livewire::actingAs($outsider)
        ->test(MergeCandidateIndex::class, ['company' => $company])
        ->assertForbidden();
});

test('fusionar mueve los datos, marca el candidato merged y ya no aparece en pendientes', function () {
    [$company, $user, $candidate, $profileA, $profileB] = mergeCandidateFixtures();

    Livewire::actingAs($user)
        ->test(MergeCandidateIndex::class, ['company' => $company])
        ->callTableAction('fusionar', $candidate, data: ['kept_profile_id' => $profileA->id])
        ->assertOk();

    $candidate->refresh();
    expect($candidate->status)->toBe(MergeCandidateStatus::Merged);
    expect($candidate->kept_profile_id)->toBe($profileA->id);
    expect($profileB->fresh()->trashed())->toBeTrue();
});

test('descartar marca el candidato rejected sin tocar los perfiles', function () {
    [$company, $user, $candidate, $profileA, $profileB] = mergeCandidateFixtures();

    Livewire::actingAs($user)
        ->test(MergeCandidateIndex::class, ['company' => $company])
        ->callTableAction('descartar', $candidate)
        ->assertOk();

    $candidate->refresh();
    expect($candidate->status)->toBe(MergeCandidateStatus::Rejected);
    expect($profileA->fresh()->trashed())->toBeFalse();
    expect($profileB->fresh()->trashed())->toBeFalse();
});
