<?php

namespace App\Policies;

use App\Enums\CompanyPermission;
use App\Models\Company;
use App\Models\ProfileMergeCandidate;
use App\Models\User;

class ProfileMergeCandidatePolicy
{
    public function viewAny(User $user, Company $company): bool
    {
        return $user->belongsToCompany($company);
    }

    public function resolve(User $user, ProfileMergeCandidate $candidate): bool
    {
        return $user->hasPermissionInCompany($candidate->company, CompanyPermission::ResolveMergeCandidates);
    }
}
