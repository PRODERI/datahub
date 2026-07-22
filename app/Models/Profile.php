<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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
        'email_opt_out_at',
        'telefono',
        'nombres',
        'apellidos',
        'ciudad',
        'pais',
        'profile_status_id',
        'created_by_user_id',
    ];

    protected $casts = [
        'email_opt_out_at' => 'datetime',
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
     * @return BelongsTo<DocumentType, $this>
     */
    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    /**
     * @return BelongsTo<ProfileStatus, $this>
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(ProfileStatus::class, 'profile_status_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @return HasMany<FormSubmission, $this>
     */
    public function formSubmissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class);
    }

    /**
     * Para eager-load sin N+1 (ej. en el export a CSV) donde antes se hacía
     * formSubmissions()->latest()->first() fila por fila.
     *
     * @return HasOne<FormSubmission, $this>
     */
    public function latestFormSubmission(): HasOne
    {
        return $this->hasOne(FormSubmission::class)->latestOfMany('submitted_at');
    }

    /**
     * @return HasMany<ProfileStatusHistory, $this>
     */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(ProfileStatusHistory::class)->latest();
    }

    /**
     * @return HasMany<ProfileProduct, $this>
     */
    public function profileProducts(): HasMany
    {
        return $this->hasMany(ProfileProduct::class);
    }

    /**
     * @return HasOne<ProfileProduct, $this>
     */
    public function latestProfileProduct(): HasOne
    {
        return $this->hasOne(ProfileProduct::class)->latestOfMany('fecha_adquisicion');
    }

    /**
     * Acceso conveniente a los Product comprados, con las columnas extra
     * del pivot (fecha_adquisicion, monto, etc.) vía withPivot.
     *
     * @return BelongsToMany<Product, $this, ProfileProduct>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'profile_products')
            ->using(ProfileProduct::class)
            ->withPivot(['fecha_adquisicion', 'monto', 'payment_reference', 'source', 'registered_by_user_id', 'notes'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<ProfileComment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(ProfileComment::class)->latest();
    }

    /**
     * @return HasMany<ProfileMergeCandidate, $this>
     */
    public function mergeCandidatesAsA(): HasMany
    {
        return $this->hasMany(ProfileMergeCandidate::class, 'profile_id_a');
    }

    /**
     * @return HasMany<ProfileMergeCandidate, $this>
     */
    public function mergeCandidatesAsB(): HasMany
    {
        return $this->hasMany(ProfileMergeCandidate::class, 'profile_id_b');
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

    /**
     * Perfiles a los que sí se les puede enviar un correo masivo: con
     * email cargado y sin haberse dado de baja. Usado por
     * RunEmailCampaignJob para no repetir el filtro en cada caller/test.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeEmailable(Builder $query): Builder
    {
        return $query->whereNotNull('email')->whereNull('email_opt_out_at');
    }

    /**
     * Busca por nombre, apellido, email o documento — usado en el
     * buscador del panel. Normaliza el término igual que el
     * ProfileMatchingService para consistencia.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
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
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeWithLeadSource(Builder $query, ?string $leadSourceId): Builder
    {
        return $query->when(
            $leadSourceId,
            fn (Builder $q, string $id) => $q->whereHas('formSubmissions.form', fn (Builder $q2) => $q2->where('lead_source_id', $id))
        );
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeWithBusinessLine(Builder $query, ?string $businessLineId): Builder
    {
        return $query->when(
            $businessLineId,
            fn (Builder $q, string $id) => $q->whereHas('profileProducts.product', fn (Builder $q2) => $q2->where('business_line_id', $id))
        );
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeCreatedBetween(Builder $query, ?string $desde, ?string $hasta): Builder
    {
        return $query
            ->when($desde, fn (Builder $q, string $date) => $q->whereDate('created_at', '>=', $date))
            ->when($hasta, fn (Builder $q, string $date) => $q->whereDate('created_at', '<=', $date));
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim("{$this->nombres} {$this->apellidos}");
    }
}
