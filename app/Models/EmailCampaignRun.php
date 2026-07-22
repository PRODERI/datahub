<?php

namespace App\Models;

use App\Enums\TriggerType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailCampaignRun extends Model
{
    use HasUuids;

    protected $fillable = [
        'email_campaign_id',
        'trigger_type',
        'total_profiles',
        'sent_count',
        'failed_count',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'trigger_type' => TriggerType::class,
        'total_profiles' => 'integer',
        'sent_count' => 'integer',
        'failed_count' => 'integer',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    // ── Relaciones ──────────────────────────────────────────────

    /**
     * @return BelongsTo<EmailCampaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(EmailCampaign::class, 'email_campaign_id');
    }

    /**
     * @return HasMany<EmailCampaignLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(EmailCampaignLog::class);
    }
}
