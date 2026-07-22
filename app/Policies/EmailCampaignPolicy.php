<?php

namespace App\Policies;

use App\Enums\CompanyPermission;
use App\Models\Company;
use App\Models\EmailCampaign;
use App\Models\EmailTemplate;
use App\Models\User;

/**
 * Policy propia y separada de CatalogPolicy a propósito: enviar correos
 * reales a miles de perfiles es un radio de impacto distinto a editar un
 * catálogo, por eso usa CompanyPermission::ManageEmailCampaigns en vez de
 * ManageCatalogs — meter esto en CatalogPolicy (que ya cubre 7 modelos,
 * todos hardcodeados a ManageCatalogs) obligaría a un condicional por
 * clase que rompería el principio de esa policy.
 */
class EmailCampaignPolicy
{
    public function viewAny(User $user, Company $company): bool
    {
        return $user->belongsToCompany($company);
    }

    public function view(User $user, EmailTemplate|EmailCampaign $item): bool
    {
        return $user->belongsToCompany($item->company);
    }

    public function create(User $user, Company $company): bool
    {
        return $user->hasPermissionInCompany($company, CompanyPermission::ManageEmailCampaigns);
    }

    public function update(User $user, EmailTemplate|EmailCampaign $item): bool
    {
        return $user->hasPermissionInCompany($item->company, CompanyPermission::ManageEmailCampaigns);
    }

    public function delete(User $user, EmailTemplate|EmailCampaign $item): bool
    {
        return $user->hasPermissionInCompany($item->company, CompanyPermission::ManageEmailCampaigns);
    }

    public function send(User $user, EmailCampaign $campaign): bool
    {
        return $user->hasPermissionInCompany($campaign->company, CompanyPermission::ManageEmailCampaigns);
    }
}
