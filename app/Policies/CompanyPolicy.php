<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    /**
     * ¿Puede este usuario operar dentro de esta empresa? Es el chequeo base
     * que usa el middleware de rutas — antes de cualquier Policy más
     * específica (ProfilePolicy, CatalogPolicy...). Una empresa desactivada
     * bloquea el acceso operativo para todos, incluido el superadmin — para
     * reactivarla se usa /admin/companies, que no pasa por este chequeo.
     */
    public function access(User $user, Company $company): bool
    {
        return $company->is_active && $user->belongsToCompany($company);
    }
}
