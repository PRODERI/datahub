<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasUuids;

    protected $fillable = [
        'company_id',
        'business_line_id',
        'triggers_status_id',
        'nombre',
        'sku',
        'precio_referencia',
        'is_active',
    ];

    protected $casts = [
        'precio_referencia' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    // ── Relaciones ──────────────────────────────────────────────

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function businessLine(): BelongsTo
    {
        return $this->belongsTo(BusinessLine::class);
    }

    /**
     * Estado al que se cambia automáticamente el perfil si compra este
     * producto (ej: producto de Membresías -> estado "Asociado"). Nullable:
     * no todos los productos disparan un cambio de estado.
     */
    public function triggersStatus(): BelongsTo
    {
        return $this->belongsTo(ProfileStatus::class, 'triggers_status_id');
    }

    public function profileProducts(): HasMany
    {
        return $this->hasMany(ProfileProduct::class);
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
