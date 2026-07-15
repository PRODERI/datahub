<?php

namespace App\Enums;

enum MergeCandidateStatus: string
{
    case Pending = 'pending';
    case Merged = 'merged';
    case Rejected = 'rejected';
}
