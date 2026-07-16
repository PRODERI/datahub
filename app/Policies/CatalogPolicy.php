<?php

namespace App\Policies;

use App\Enums\CompanyPermission;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Se registra para varios modelos a la vez en AppServiceProvider (todos los
 * catálogos configurables comparten la misma regla: cualquier miembro de la
 * empresa puede ver, solo un admin puede crear/editar/eliminar). Cada
 * modelo cubierto expone una relación company() — es lo único que esta
 * Policy asume de él.
 */
class CatalogPolicy
{
    public function viewAny(User $user, Company $company): bool
    {
        return $user->belongsToCompany($company);
    }

    public function view(User $user, Model $catalogItem): bool
    {
        return $user->belongsToCompany($catalogItem->company);
    }

    public function create(User $user, Company $company): bool
    {
        return $user->hasPermissionInCompany($company, CompanyPermission::ManageCatalogs);
    }

    public function update(User $user, Model $catalogItem): bool
    {
        return $user->hasPermissionInCompany($catalogItem->company, CompanyPermission::ManageCatalogs);
    }

    public function delete(User $user, Model $catalogItem): bool
    {
        return $user->hasPermissionInCompany($catalogItem->company, CompanyPermission::ManageCatalogs);
    }
}
