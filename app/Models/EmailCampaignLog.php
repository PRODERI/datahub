<?php

namespace App\Models;

use App\Enums\EmailCampaignLogStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailCampaignLog extends Model
{
    use HasUuids;

    protected $fillable = [
        'email_campaign_run_id',
        'profile_id',
        'status',
        'error',
    ];

    protected $casts = [
        'status' => EmailCampaignLogStatus::class,
    ];

    // ── Relaciones ──────────────────────────────────────────────

    /**
     * @return BelongsTo<EmailCampaignRun, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(EmailCampaignRun::class, 'email_campaign_run_id');
    }

    /**
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }
}
