<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusinessLine extends Model
{
    use HasUuids;

    protected $fillable = [
        'company_id',
        'nombre',
        'slug',
        'default_triggers_status_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Estado que hereda automáticamente un producto nuevo creado por el
     * webhook de compras cuando su sku no existía aún en esta línea de
     * negocio (docs/06-purchases-webhook-contract.md sección 7.3).
     */
    public function defaultTriggersStatus(): BelongsTo
    {
        return $this->belongsTo(ProfileStatus::class, 'default_triggers_status_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForCompany($query, string $companyId)
    {
        return $query->where('company_id', $companyId);
    }
}
