<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Company extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'nombre',
        'slug',
        'is_active',
        'epayco_p_cust_id_cliente',
        'epayco_p_key',
        'notify_new_leads',
    ];

    protected $hidden = [
        'epayco_p_key',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'notify_new_leads' => 'boolean',
    ];

    // ── Relaciones ──────────────────────────────────────────────

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_user')
            ->using(CompanyUser::class)
            ->withTimestamps();
    }

    /**
     * Usuarios con rol admin en esta empresa. El rol vive en Spatie
     * (teams escopeados por company_id), no en el pivot company_user.
     */
    public function admins(): Collection
    {
        setPermissionsTeamId($this->id);

        return $this->users->filter(fn (User $user) => $user->roleInCompany($this) === 'admin');
    }

    /**
     * Usuarios con rol comercial en esta empresa — quienes trabajan los
     * leads y por eso son los destinatarios de "lead nuevo registrado".
     */
    public function comerciales(): Collection
    {
        setPermissionsTeamId($this->id);

        return $this->users->filter(fn (User $user) => $user->roleInCompany($this) === 'comercial');
    }

    public function profiles(): HasMany
    {
        return $this->hasMany(Profile::class);
    }

    public function profileStatuses(): HasMany
    {
        return $this->hasMany(ProfileStatus::class);
    }

    public function leadSources(): HasMany
    {
        return $this->hasMany(LeadSource::class);
    }

    public function businessLines(): HasMany
    {
        return $this->hasMany(BusinessLine::class);
    }

    public function forms(): HasMany
    {
        return $this->hasMany(Form::class);
    }

    public function apiClients(): HasMany
    {
        return $this->hasMany(ApiClient::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function profileMergeCandidates(): HasMany
    {
        return $this->hasMany(ProfileMergeCandidate::class);
    }

    public function paymentWebhookLogs(): HasMany
    {
        return $this->hasMany(PaymentWebhookLog::class);
    }

    // ── Scopes ──────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
