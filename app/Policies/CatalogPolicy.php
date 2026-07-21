<?php

namespace App\Policies;

use App\Enums\CompanyPermission;
use App\Models\ApiClient;
use App\Models\BusinessLine;
use App\Models\Company;
use App\Models\Form;
use App\Models\LeadSource;
use App\Models\Product;
use App\Models\ProfileImport;
use App\Models\ProfileStatus;
use App\Models\User;

/**
 * Se registra para varios modelos a la vez en AppServiceProvider (todos los
 * catálogos configurables comparten la misma regla: cualquier miembro de la
 * empresa puede ver, solo un admin puede crear/editar/eliminar). Cada
 * modelo cubierto expone una relación company() — es lo único que esta
 * Policy asume de él. El tipo unión (en vez de un Model genérico) es lo que
 * le permite a PHPStan/Larastan resolver `$catalogItem->company` como
 * propiedad mágica de Eloquent para cada uno.
 */
class CatalogPolicy
{
    public function viewAny(User $user, Company $company): bool
    {
        return $user->belongsToCompany($company);
    }

    public function view(User $user, LeadSource|BusinessLine|Product|ProfileStatus|Form|ApiClient|ProfileImport $catalogItem): bool
    {
        return $user->belongsToCompany($catalogItem->company);
    }

    public function create(User $user, Company $company): bool
    {
        return $user->hasPermissionInCompany($company, CompanyPermission::ManageCatalogs);
    }

    public function update(User $user, LeadSource|BusinessLine|Product|ProfileStatus|Form|ApiClient|ProfileImport $catalogItem): bool
    {
        return $user->hasPermissionInCompany($catalogItem->company, CompanyPermission::ManageCatalogs);
    }

    public function delete(User $user, LeadSource|BusinessLine|Product|ProfileStatus|Form|ApiClient|ProfileImport $catalogItem): bool
    {
        return $user->hasPermissionInCompany($catalogItem->company, CompanyPermission::ManageCatalogs);
    }
}
