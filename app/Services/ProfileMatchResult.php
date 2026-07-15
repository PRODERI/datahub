<?php

namespace App\Services;

use App\Enums\ProfileMatchStatus;
use App\Models\Profile;
use App\Models\ProfileMergeCandidate;

final class ProfileMatchResult
{
    public function __construct(
        public readonly Profile $profile,
        public readonly ProfileMatchStatus $status,
        public readonly ?ProfileMergeCandidate $mergeCandidate = null,
    ) {
    }
}
