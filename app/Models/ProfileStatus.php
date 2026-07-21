<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProfileStatus extends Model
{
    use HasUuids;

    protected $fillable = [
        'company_id',
        'nombre',
        'slug',
        'color',
        'is_default',
        'orden',
        'is_active',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'orden' => 'integer',
    ];

    // ── Relaciones ──────────────────────────────────────────────

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return HasMany<Profile, $this>
     */
    public function profiles(): HasMany
    {
        return $this->hasMany(Profile::class);
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'triggers_status_id');
    }

    /**
     * @return HasMany<ProfileStatusHistory, $this>
     */
    public function historyAsFrom(): HasMany
    {
        return $this->hasMany(ProfileStatusHistory::class, 'from_status_id');
    }

    /**
     * @return HasMany<ProfileStatusHistory, $this>
     */
    public function historyAsTo(): HasMany
    {
        return $this->hasMany(ProfileStatusHistory::class, 'to_status_id');
    }

    // ── Scopes ──────────────────────────────────────────────────

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('orden');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForCompany(Builder $query, string $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }
}
