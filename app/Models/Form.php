<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Form extends Model
{
    use HasUuids;

    protected $fillable = [
        'company_id',
        'lead_source_id',
        'default_profile_status_id',
        'nombre',
        'external_form_id',
        'is_active',
    ];

    protected $casts = [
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
     * @return BelongsTo<LeadSource, $this>
     */
    public function leadSource(): BelongsTo
    {
        return $this->belongsTo(LeadSource::class);
    }

    /**
     * Estado con el que arranca un perfil creado desde este formulario, si
     * se configura. Nulo = cae al estado por defecto de la empresa (mismo
     * comportamiento que si nunca se hubiera agregado esta columna).
     *
     * @return BelongsTo<ProfileStatus, $this>
     */
    public function defaultProfileStatus(): BelongsTo
    {
        return $this->belongsTo(ProfileStatus::class, 'default_profile_status_id');
    }

    /**
     * @return HasMany<ApiClient, $this>
     */
    public function apiClients(): HasMany
    {
        return $this->hasMany(ApiClient::class);
    }

    /**
     * @return HasMany<FormSubmission, $this>
     */
    public function formSubmissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
