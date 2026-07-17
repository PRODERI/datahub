<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Profile extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'company_id',
        'document_type_id',
        'numero_documento',
        'email',
        'telefono',
        'nombres',
        'apellidos',
        'ciudad',
        'pais',
        'profile_status_id',
        'created_by_user_id',
    ];

    // ── Relaciones ──────────────────────────────────────────────

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(ProfileStatus::class, 'profile_status_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function formSubmissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class);
    }

    /**
     * Para eager-load sin N+1 (ej. en el export a CSV) donde antes se hacía
     * formSubmissions()->latest()->first() fila por fila.
     */
    public function latestFormSubmission(): HasOne
    {
        return $this->hasOne(FormSubmission::class)->latestOfMany('submitted_at');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(ProfileStatusHistory::class)->latest();
    }

    public function profileProducts(): HasMany
    {
        return $this->hasMany(ProfileProduct::class);
    }

    public function latestProfileProduct(): HasOne
    {
        return $this->hasOne(ProfileProduct::class)->latestOfMany('fecha_adquisicion');
    }

    /**
     * Acceso conveniente a los Product comprados, con las columnas extra
     * del pivot (fecha_adquisicion, monto, etc.) vía withPivot.
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'profile_products')
            ->using(ProfileProduct::class)
            ->withPivot(['fecha_adquisicion', 'monto', 'payment_reference', 'source', 'registered_by_user_id', 'notes'])
            ->withTimestamps();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ProfileComment::class)->latest();
    }

    public function mergeCandidatesAsA(): HasMany
    {
        return $this->hasMany(ProfileMergeCandidate::class, 'profile_id_a');
    }

    public function mergeCandidatesAsB(): HasMany
    {
        return $this->hasMany(ProfileMergeCandidate::class, 'profile_id_b');
    }

    // ── Scopes ──────────────────────────────────────────────────

    public function scopeForCompany($query, string $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    /**
     * Busca por nombre, apellido, email o documento — usado en el
     * buscador del panel. Normaliza el término igual que el
     * ProfileMatchingService para consistencia.
     */
    public function scopeSearch($query, ?string $term)
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function ($q) use ($term) {
            $q->where('nombres', 'like', "%{$term}%")
                ->orWhere('apellidos', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('numero_documento', 'like', "%{$term}%");
        });
    }

    /**
     * Comparten lógica con los filtros de ProfileIndex y con
     * ProcessProfileExportJob — una sola fuente de verdad para que el
     * export siempre coincida con lo que el usuario ve filtrado en pantalla.
     */
    public function scopeWithLeadSource($query, ?string $leadSourceId)
    {
        return $query->when(
            $leadSourceId,
            fn ($q, $id) => $q->whereHas('formSubmissions.form', fn ($q2) => $q2->where('lead_source_id', $id))
        );
    }

    public function scopeWithBusinessLine($query, ?string $businessLineId)
    {
        return $query->when(
            $businessLineId,
            fn ($q, $id) => $q->whereHas('profileProducts.product', fn ($q2) => $q2->where('business_line_id', $id))
        );
    }

    public function scopeCreatedBetween($query, ?string $desde, ?string $hasta)
    {
        return $query
            ->when($desde, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($hasta, fn ($q, $date) => $q->whereDate('created_at', '<=', $date));
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim("{$this->nombres} {$this->apellidos}");
    }
}
