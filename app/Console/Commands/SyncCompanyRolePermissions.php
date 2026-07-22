<?php

namespace App\Console\Commands;

use App\Models\Company;
use Database\Seeders\RoleSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Rollout necesario cada vez que se agrega un caso nuevo a
 * App\Enums\CompanyPermission: el enum no crea el Permission en BD ni se
 * lo asigna al rol admin de las empresas que ya existían — solo
 * RoleSeeder::seedForCompany() lo hace (idempotente vía firstOrCreate/
 * syncPermissions), y hoy solo corre al crear una empresa nueva.
 */
#[Signature('app:sync-company-role-permissions')]
#[Description('Sincroniza los permisos del enum CompanyPermission con el rol admin de todas las empresas existentes')]
class SyncCompanyRolePermissions extends Command
{
    public function handle(): int
    {
        $companies = Company::all();

        $this->components->info("Sincronizando permisos para {$companies->count()} empresa(s)...");

        $companies->each(function (Company $company): void {
            RoleSeeder::seedForCompany($company);

            $this->components->twoColumnDetail($company->nombre, '<fg=green>listo</>');
        });

        $this->components->info('Listo — permisos del rol admin actualizados en todas las empresas.');

        return self::SUCCESS;
    }
}
