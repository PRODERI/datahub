<?php

namespace App\Models;

use App\Enums\ImportStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfileImport extends Model
{
    use HasUuids;

    protected $fillable = [
        'company_id',
        'uploaded_by_user_id',
        'original_filename',
        'file_path',
        'status',
        'total_rows',
        'created_count',
        'matched_count',
        'conflict_count',
        'error_count',
        'row_errors',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'status' => ImportStatus::class,
        'row_errors' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    public function scopeForCompany($query, string $companyId)
    {
        return $query->where('company_id', $companyId);
    }
}
