<?php

namespace App\Models;

// Nota: este es el User estándar de Laravel con la relación `companies()`
// agregada. Si ya tienes campos custom en tu User, solo mergea el método
// `companies()` y el use de BelongsToMany/CompanyUser — no reemplaces
// el archivo completo si difiere del scaffold por defecto.

use App\Enums\CompanyUserRole;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements PasskeyUser
{
    use HasFactory, HasRoles, HasUuids, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_superadmin',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_superadmin' => 'boolean',
        ];
    }

    /**
     * Iniciales para el avatar del usuario en la UI (Flux), ej: "Juan Pérez" -> "JP".
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn (string $name) => Str::substr($name, 0, 1))
            ->implode('');
    }

    // ── Relaciones ──────────────────────────────────────────────

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_user')
            ->using(CompanyUser::class)
            ->withTimestamps();
    }

    public function createdProfiles()
    {
        return $this->hasMany(Profile::class, 'created_by_user_id');
    }

    public function comments()
    {
        return $this->hasMany(ProfileComment::class);
    }

    /**
     * ¿Pertenece este usuario a la empresa dada? Base para las Policies.
     * Un superadmin siempre pasa esto — si no, una empresa recién creada
     * quedaría inaccesible para todos (ni siquiera quien la creó podría
     * entrar a configurarla o invitar al primer admin real).
     */
    public function belongsToCompany(Company $company): bool
    {
        return $this->isSuperAdmin() || $this->companies()->where('companies.id', $company->id)->exists();
    }

    /**
     * Rol de plataforma (crear/administrar cualquier empresa), ortogonal a
     * admin/comercial que son roles por empresa vía Spatie teams.
     */
    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_superadmin;
    }

    /**
     * Empresa "activa" para el nav lateral fuera de las rutas
     * /companies/{company}/... (que no tienen $company en el request):
     * la última visitada (recordada en sesión por EnsureBelongsToCompany),
     * o la primera a la que pertenece si todavía no ha visitado ninguna.
     */
    public function currentCompany(): ?Company
    {
        $companyId = session('current_company_id');

        if ($companyId && ($company = $this->companies()->find($companyId))) {
            return $company;
        }

        return $this->companies()->first();
    }

    /**
     * Rol del usuario dentro de la empresa dada, o null si no pertenece.
     * El rol vive en Spatie (teams escopeados por company_id), no en el
     * pivot company_user — company_user solo responde "pertenece o no".
     * Cachea en memoria durante el request para no repetir la query en
     * cada chequeo de Policy dentro del mismo ciclo de vida.
     */
    public function roleInCompany(Company $company): ?CompanyUserRole
    {
        if ($this->isSuperAdmin()) {
            return CompanyUserRole::Admin;
        }

        static $cache = [];

        if (! array_key_exists($company->id, $cache)) {
            setPermissionsTeamId($company->id);
            $roleName = $this->roles()->first()?->name;
            $cache[$company->id] = $roleName ? CompanyUserRole::from($roleName) : null;
        }

        return $cache[$company->id];
    }
}
