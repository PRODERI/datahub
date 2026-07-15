<?php

namespace App\Services;

use App\Enums\MergeCandidateStatus;
use App\Models\Profile;
use App\Models\ProfileMergeCandidate;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProfileMergeService
{
    /**
     * Fusiona $candidate conservando $keptProfile y descartando el otro
     * perfil del par. Mueve form_submissions, profile_comments,
     * profile_products y profile_status_history al conservado, luego hace
     * soft-delete del descartado. El propio ProfileMergeCandidate queda
     * marcado 'merged' con kept_profile_id para auditoría.
     */
    public function merge(ProfileMergeCandidate $candidate, Profile $keptProfile, User $user): void
    {
        $discardedProfile = $candidate->profile_id_a === $keptProfile->id
            ? $candidate->profileB
            : $candidate->profileA;

        DB::transaction(function () use ($candidate, $keptProfile, $discardedProfile, $user) {
            $discardedProfile->formSubmissions()->update(['profile_id' => $keptProfile->id]);
            $discardedProfile->comments()->update(['profile_id' => $keptProfile->id]);
            $discardedProfile->profileProducts()->update(['profile_id' => $keptProfile->id]);
            $discardedProfile->statusHistory()->update(['profile_id' => $keptProfile->id]);

            $discardedProfile->delete();

            $candidate->update([
                'status' => MergeCandidateStatus::Merged,
                'resolved_by_user_id' => $user->id,
                'kept_profile_id' => $keptProfile->id,
                'resolved_at' => now(),
            ]);
        });
    }

    public function reject(ProfileMergeCandidate $candidate, User $user): void
    {
        $candidate->update([
            'status' => MergeCandidateStatus::Rejected,
            'resolved_by_user_id' => $user->id,
            'resolved_at' => now(),
        ]);
    }
}
