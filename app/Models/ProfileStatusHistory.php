<?php

namespace App\Models;

use App\Enums\TriggerType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfileStatusHistory extends Model
{
    use HasUuids;

    protected $table = 'profile_status_history';

    protected $fillable = [
        'profile_id',
        'from_status_id',
        'to_status_id',
        'changed_by_user_id',
        'trigger_type',
        'source_reference',
        'note',
    ];

    protected $casts = [
        'trigger_type' => TriggerType::class,
    ];

    /**
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * @return BelongsTo<ProfileStatus, $this>
     */
    public function fromStatus(): BelongsTo
    {
        return $this->belongsTo(ProfileStatus::class, 'from_status_id');
    }

    /**
     * @return BelongsTo<ProfileStatus, $this>
     */
    public function toStatus(): BelongsTo
    {
        return $this->belongsTo(ProfileStatus::class, 'to_status_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function changedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by_user_id');
    }
}
