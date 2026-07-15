<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    /**
     * ¿Puede este usuario operar dentro de esta empresa? Es el chequeo base
     * que usa el middleware de rutas — antes de cualquier Policy más
     * específica (ProfilePolicy, CatalogPolicy...).
     */
    public function access(User $user, Company $company): bool
    {
        return $user->belongsToCompany($company);
    }
}
