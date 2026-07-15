<?php

namespace App\Services;

use App\Enums\MergeCandidateStatus;
use App\Models\ProfileMergeCandidate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ProfileMergeService
{
    /**
     * Fusiona $candidate conservando el perfil identificado por
     * $keepProfileId (debe ser profile_id_a o profile_id_b del propio
     * candidato) y descartando el otro. Mueve form_submissions,
     * profile_comments, profile_products y profile_status_history del
     * descartado al conservado dentro de una transacción, guardando los IDs
     * movidos por tabla en moved_records (bitácora para poder revisar/
     * revertir manualmente qué se movió). Hace soft-delete del descartado.
     */
    public function merge(ProfileMergeCandidate $candidate, string $keepProfileId, User $user): ProfileMergeCandidate
    {
        if (! in_array($keepProfileId, [$candidate->profile_id_a, $candidate->profile_id_b], strict: true)) {
            throw new InvalidArgumentException('El perfil a conservar debe ser profile_id_a o profile_id_b del candidato.');
        }

        $keptProfile = $keepProfileId === $candidate->profile_id_a ? $candidate->profileA : $candidate->profileB;
        $discardedProfile = $keepProfileId === $candidate->profile_id_a ? $candidate->profileB : $candidate->profileA;

        return DB::transaction(function () use ($candidate, $keptProfile, $discardedProfile, $user) {
            $movedRecords = [
                'form_submissions' => $discardedProfile->formSubmissions()->pluck('id')->all(),
                'profile_comments' => $discardedProfile->comments()->pluck('id')->all(),
                'profile_products' => $discardedProfile->profileProducts()->pluck('id')->all(),
                'profile_status_history' => $discardedProfile->statusHistory()->pluck('id')->all(),
            ];

            $discardedProfile->formSubmissions()->update(['profile_id' => $keptProfile->id]);
            $discardedProfile->comments()->update(['profile_id' => $keptProfile->id]);
            $discardedProfile->profileProducts()->update(['profile_id' => $keptProfile->id]);
            $discardedProfile->statusHistory()->update(['profile_id' => $keptProfile->id]);

            $discardedProfile->delete();

            $candidate->update([
                'status' => MergeCandidateStatus::Merged,
                'resolved_by_user_id' => $user->id,
                'kept_profile_id' => $keptProfile->id,
                'moved_records' => $movedRecords,
                'resolved_at' => now(),
            ]);

            return $candidate->fresh();
        });
    }

    public function reject(ProfileMergeCandidate $candidate, User $user): ProfileMergeCandidate
    {
        $candidate->update([
            'status' => MergeCandidateStatus::Rejected,
            'resolved_by_user_id' => $user->id,
            'resolved_at' => now(),
        ]);

        return $candidate->fresh();
    }
}
