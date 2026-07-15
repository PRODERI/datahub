<?php

use App\Enums\MatchedBy;
use App\Enums\MergeCandidateStatus;
use App\Models\Company;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\LeadSource;
use App\Models\Profile;
use App\Models\ProfileComment;
use App\Models\ProfileMergeCandidate;
use App\Models\ProfileStatus;
use App\Models\User;
use App\Services\ProfileMergeService;

test('merge mueve el historial del descartado al conservado y lo soft-deletea', function () {
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    $status = ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'No Afiliado',
        'slug' => 'no-afiliado',
        'is_default' => true,
    ]);

    $leadSource = LeadSource::create(['company_id' => $company->id, 'nombre' => 'Webinar', 'slug' => 'webinar']);
    $form = Form::create(['company_id' => $company->id, 'lead_source_id' => $leadSource->id, 'nombre' => 'Registro']);

    $user = User::factory()->create();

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

    FormSubmission::create([
        'profile_id' => $profileB->id,
        'form_id' => $form->id,
        'submitted_at' => now(),
    ]);

    ProfileComment::create([
        'profile_id' => $profileB->id,
        'user_id' => $user->id,
        'comment' => 'Nota sobre B',
    ]);

    $candidate = ProfileMergeCandidate::create([
        'company_id' => $company->id,
        'profile_id_a' => $profileA->id,
        'profile_id_b' => $profileB->id,
        'matched_by' => MatchedBy::Documento,
        'status' => MergeCandidateStatus::Pending,
    ]);

    $formSubmissionId = $profileB->formSubmissions()->value('id');
    $commentId = $profileB->comments()->value('id');

    $result = app(ProfileMergeService::class)->merge($candidate, $profileA->id, $user);

    expect($profileA->formSubmissions()->count())->toBe(1);
    expect($profileA->comments()->count())->toBe(1);

    $profileB->refresh();
    expect($profileB->trashed())->toBeTrue();

    expect($result->status)->toBe(MergeCandidateStatus::Merged);
    expect($result->kept_profile_id)->toBe($profileA->id);
    expect($result->resolved_by_user_id)->toBe($user->id);
    expect($result->moved_records)->toBe([
        'form_submissions' => [$formSubmissionId],
        'profile_comments' => [$commentId],
        'profile_products' => [],
        'profile_status_history' => [],
    ]);
});

test('merge lanza excepción si el perfil a conservar no pertenece al candidato', function () {
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);
    $status = ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'No Afiliado',
        'slug' => 'no-afiliado',
        'is_default' => true,
    ]);
    $user = User::factory()->create();

    $profileA = Profile::create(['company_id' => $company->id, 'nombres' => 'A', 'profile_status_id' => $status->id]);
    $profileB = Profile::create(['company_id' => $company->id, 'nombres' => 'B', 'profile_status_id' => $status->id]);
    $profileC = Profile::create(['company_id' => $company->id, 'nombres' => 'C', 'profile_status_id' => $status->id]);

    $candidate = ProfileMergeCandidate::create([
        'company_id' => $company->id,
        'profile_id_a' => $profileA->id,
        'profile_id_b' => $profileB->id,
        'matched_by' => MatchedBy::Documento,
        'status' => MergeCandidateStatus::Pending,
    ]);

    expect(fn () => app(ProfileMergeService::class)->merge($candidate, $profileC->id, $user))
        ->toThrow(InvalidArgumentException::class);
});

test('reject marca el candidato como rechazado sin tocar los perfiles', function () {
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);
    $status = ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'No Afiliado',
        'slug' => 'no-afiliado',
        'is_default' => true,
    ]);
    $user = User::factory()->create();

    $profileA = Profile::create(['company_id' => $company->id, 'nombres' => 'A', 'profile_status_id' => $status->id]);
    $profileB = Profile::create(['company_id' => $company->id, 'nombres' => 'B', 'profile_status_id' => $status->id]);

    $candidate = ProfileMergeCandidate::create([
        'company_id' => $company->id,
        'profile_id_a' => $profileA->id,
        'profile_id_b' => $profileB->id,
        'matched_by' => MatchedBy::Email,
        'status' => MergeCandidateStatus::Pending,
    ]);

    app(ProfileMergeService::class)->reject($candidate, $user);

    $candidate->refresh();
    expect($candidate->status)->toBe(MergeCandidateStatus::Rejected);
    expect($candidate->resolved_by_user_id)->toBe($user->id);

    expect($profileA->fresh()->trashed())->toBeFalse();
    expect($profileB->fresh()->trashed())->toBeFalse();
});
