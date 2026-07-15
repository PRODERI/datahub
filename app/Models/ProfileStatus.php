<?php

namespace App\Models;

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

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function profiles(): HasMany
    {
        return $this->hasMany(Profile::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'triggers_status_id');
    }

    public function historyAsFrom(): HasMany
    {
        return $this->hasMany(ProfileStatusHistory::class, 'from_status_id');
    }

    public function historyAsTo(): HasMany
    {
        return $this->hasMany(ProfileStatusHistory::class, 'to_status_id');
    }

    // ── Scopes ──────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('orden');
    }

    public function scopeForCompany($query, string $companyId)
    {
        return $query->where('company_id', $companyId);
    }
}
