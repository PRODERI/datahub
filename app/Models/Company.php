<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Company extends Model
{
    use HasUuids;

    // Espeja los defaults de la migración para que un Company::create() sin
    // estos campos explícitos ya tenga el valor correcto en memoria (sin
    // esto, un formulario que dependa de este valor justo después de crear
    // la empresa vería null en vez del default real de la columna).
    protected $attributes = [
        'purchases_webhook_rate_limit_per_minute' => 60,
        'email_campaigns_rate_limit_per_minute' => 30,
        'notify_new_leads' => true,
    ];

    protected $fillable = [
        'nombre',
        'slug',
        'is_active',
        'purchases_webhook_secret',
        'purchases_webhook_rate_limit_per_minute',
        'email_campaigns_rate_limit_per_minute',
        'notify_new_leads',
    ];

    protected $hidden = [
        'purchases_webhook_secret',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'notify_new_leads' => 'boolean',
        'purchases_webhook_secret' => 'encrypted',
        'purchases_webhook_rate_limit_per_minute' => 'integer',
        'email_campaigns_rate_limit_per_minute' => 'integer',
    ];

    // ── Relaciones ──────────────────────────────────────────────

    /**
     * @return BelongsToMany<User, $this, CompanyUser>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_user')
            ->using(CompanyUser::class)
            ->withTimestamps();
    }

    /**
     * Usuarios con rol admin en esta empresa. El rol vive en Spatie
     * (teams escopeados por company_id), no en el pivot company_user.
     *
     * @return Collection<int, User>
     */
    public function admins(): Collection
    {
        setPermissionsTeamId($this->id);

        return $this->users->filter(fn (User $user) => $user->roleInCompany($this) === 'admin');
    }

    /**
     * Usuarios con rol comercial en esta empresa — quienes trabajan los
     * leads y por eso son los destinatarios de "lead nuevo registrado".
     *
     * @return Collection<int, User>
     */
    public function comerciales(): Collection
    {
        setPermissionsTeamId($this->id);

        return $this->users->filter(fn (User $user) => $user->roleInCompany($this) === 'comercial');
    }

    /**
     * @return HasMany<Profile, $this>
     */
    public function profiles(): HasMany
    {
        return $this->hasMany(Profile::class);
    }

    /**
     * @return HasMany<ProfileStatus, $this>
     */
    public function profileStatuses(): HasMany
    {
        return $this->hasMany(ProfileStatus::class);
    }

    /**
     * @return HasMany<LeadSource, $this>
     */
    public function leadSources(): HasMany
    {
        return $this->hasMany(LeadSource::class);
    }

    /**
     * @return HasMany<BusinessLine, $this>
     */
    public function businessLines(): HasMany
    {
        return $this->hasMany(BusinessLine::class);
    }

    /**
     * @return HasMany<Form, $this>
     */
    public function forms(): HasMany
    {
        return $this->hasMany(Form::class);
    }

    /**
     * @return HasMany<ApiClient, $this>
     */
    public function apiClients(): HasMany
    {
        return $this->hasMany(ApiClient::class);
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @return HasMany<ProfileMergeCandidate, $this>
     */
    public function profileMergeCandidates(): HasMany
    {
        return $this->hasMany(ProfileMergeCandidate::class);
    }

    /**
     * @return HasMany<PaymentWebhookLog, $this>
     */
    public function paymentWebhookLogs(): HasMany
    {
        return $this->hasMany(PaymentWebhookLog::class);
    }

    // ── Webhook de compras (docs/06-purchases-webhook-contract.md) ─

    /**
     * Genera un secreto en texto plano. Solo se muestra una vez al
     * generarlo desde el panel — quien llama debe mostrarlo y luego
     * guardarlo con update(['purchases_webhook_secret' => $secret]).
     */
    public static function generatePurchasesWebhookSecret(): string
    {
        return Str::random(48);
    }

    /**
     * firma = HMAC_SHA256(cuerpo_crudo_del_request, secreto), enviada como
     * "sha256=<hex>" en X-Signature. El cuerpo debe firmarse tal cual llegó
     * (bytes exactos), no un objeto reconstruido.
     */
    public function verifyPurchasesWebhookSignature(string $rawBody, ?string $signatureHeader): bool
    {
        if (blank($this->purchases_webhook_secret) || blank($signatureHeader)) {
            return false;
        }

        if (! str_starts_with($signatureHeader, 'sha256=')) {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $this->purchases_webhook_secret);

        return hash_equals($expected, substr($signatureHeader, strlen('sha256=')));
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
}
