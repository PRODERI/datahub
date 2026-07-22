<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailTemplate extends Model
{
    use HasUuids;

    protected $fillable = [
        'company_id',
        'nombre',
        'asunto',
        'contenido',
        'contenido_json',
        'es_html_crudo',
        'is_active',
    ];

    protected $casts = [
        'contenido_json' => 'array',
        'es_html_crudo' => 'boolean',
        'is_active' => 'boolean',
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
     * @return HasMany<EmailCampaign, $this>
     */
    public function campaigns(): HasMany
    {
        return $this->hasMany(EmailCampaign::class);
    }

    // ── Scopes ──────────────────────────────────────────────────

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForCompany(Builder $query, string $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }
}
