<?php

namespace App\Models;

use App\Enums\MatchedBy;
use App\Enums\MergeCandidateStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfileMergeCandidate extends Model
{
    use HasUuids;

    protected $fillable = [
        'company_id',
        'profile_id_a',
        'profile_id_b',
        'matched_by',
        'status',
        'resolved_by_user_id',
        'kept_profile_id',
        'moved_records',
        'resolved_at',
    ];

    protected $casts = [
        'matched_by' => MatchedBy::class,
        'status' => MergeCandidateStatus::class,
        'moved_records' => 'array',
        'resolved_at' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function profileA(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'profile_id_a');
    }

    public function profileB(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'profile_id_b');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_user_id');
    }

    public function keptProfile(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'kept_profile_id');
    }

    public function scopePending($query)
    {
        return $query->where('status', MergeCandidateStatus::Pending);
    }

    public function scopeForCompany($query, string $companyId)
    {
        return $query->where('company_id', $companyId);
    }
}
