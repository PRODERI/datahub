<?php

namespace App\Models;

// Nota: este es el User estándar de Laravel con la relación `companies()`
// agregada. Si ya tienes campos custom en tu User, solo mergea el método
// `companies()` y el use de BelongsToMany/CompanyUser — no reemplaces
// el archivo completo si difiere del scaffold por defecto.

use App\Enums\CompanyPermission;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, HasUuids, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Caché de roleInCompany() por company_id — por instancia, no static:
     * un `static` local aquí se comparte entre TODOS los usuarios de la
     * request (bug real que hubo antes), no solo entre llamadas del mismo
     * usuario.
     *
     * @var array<string, string|null>
     */
    protected array $roleInCompanyCache = [];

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

    /**
     * @return array<string, string>
     */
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

    /**
     * @return BelongsToMany<Company, $this, CompanyUser>
     */
    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_user')
            ->using(CompanyUser::class)
            ->withTimestamps();
    }

    /**
     * @return HasMany<Profile, $this>
     */
    public function createdProfiles(): HasMany
    {
        return $this->hasMany(Profile::class, 'created_by_user_id');
    }

    /**
     * @return HasMany<ProfileComment, $this>
     */
    public function comments(): HasMany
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

        if ($companyId && ($company = $this->companies()->firstWhere('companies.id', $companyId))) {
            return $company;
        }

        return $this->companies()->first();
    }

    /**
     * Nombre del (único) rol del usuario dentro de la empresa dada, o null
     * si no pertenece. Puede ser 'admin'/'comercial' (roles base, globales)
     * o el nombre de un rol personalizado creado por un admin de la
     * empresa vía RoleCrud. Es solo para lectura/display — la autorización
     * real pasa por hasPermissionInCompany(), no por comparar este string.
     */
    public function roleInCompany(Company $company): ?string
    {
        if ($this->isSuperAdmin()) {
            return 'admin';
        }

        if (! array_key_exists($company->id, $this->roleInCompanyCache)) {
            setPermissionsTeamId($company->id);
            $name = $this->roles()->value('name');
            $this->roleInCompanyCache[$company->id] = is_string($name) ? $name : null;
        }

        return $this->roleInCompanyCache[$company->id];
    }

    /**
     * ¿Tiene este usuario el permiso dado dentro de esta empresa? admin y
     * comercial son roles independientes por empresa (no globales, ver
     * RoleSeeder) — se evalúan contra los permisos reales que tengan
     * asignados vía Spatie, escopeados por company_id, igual que cualquier
     * rol personalizado. Solo el superadmin de plataforma bypasea esto.
     */
    public function hasPermissionInCompany(Company $company, CompanyPermission $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        setPermissionsTeamId($company->id);

        return $this->can($permission->value);
    }
}
