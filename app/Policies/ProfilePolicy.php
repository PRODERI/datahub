<?php

namespace App\Policies;

use App\Enums\CompanyPermission;
use App\Models\Company;
use App\Models\Profile;
use App\Models\User;

class ProfilePolicy
{
    /**
     * Decisión de negocio confirmada: todos los comerciales de la empresa
     * ven todos los perfiles, sin restricción por asignación individual.
     */
    public function viewAny(User $user, Company $company): bool
    {
        return $user->belongsToCompany($company);
    }

    public function view(User $user, Profile $profile): bool
    {
        return $user->belongsToCompany($profile->company);
    }

    public function create(User $user, Company $company): bool
    {
        return $user->belongsToCompany($company);
    }

    public function update(User $user, Profile $profile): bool
    {
        return $user->belongsToCompany($profile->company);
    }

    /**
     * Eliminar (soft delete) sí se restringe a admin — a diferencia de ver
     * o editar, borrar un perfil es una acción destructiva sobre datos que
     * marketing/comercial dependen para reportar.
     */
    public function delete(User $user, Profile $profile): bool
    {
        return $user->hasPermissionInCompany($profile->company, CompanyPermission::DeleteProfiles);
    }

    public function changeStatus(User $user, Profile $profile): bool
    {
        return $user->belongsToCompany($profile->company);
    }

    public function comment(User $user, Profile $profile): bool
    {
        return $user->belongsToCompany($profile->company);
    }
}
