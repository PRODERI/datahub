<?php

namespace Database\Seeders;

use App\Enums\CompanyPermission;
use App\Models\Company;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * admin/comercial son roles independientes por empresa (no globales) —
     * cada empresa puede editarlos o eliminarlos como cualquier otro rol
     * personalizado. Lo único que se mantiene fijo/global es el catálogo
     * de permisos (App\Enums\CompanyPermission); admin arranca con todos.
     * Sembrar los Permission aquí también (no solo en PermissionSeeder) hace
     * este método autosuficiente sin importar el orden de seeders/tests.
     */
    public static function seedForCompany(Company $company): void
    {
        foreach (CompanyPermission::cases() as $permission) {
            Permission::firstOrCreate(['name' => $permission->value, 'guard_name' => 'web']);
        }

        setPermissionsTeamId($company->id);

        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web', 'company_id' => $company->id]);
        $admin->syncPermissions(array_column(CompanyPermission::cases(), 'value'));

        Role::firstOrCreate(['name' => 'comercial', 'guard_name' => 'web', 'company_id' => $company->id]);
    }

    public function run(): void
    {
        Company::all()->each(fn (Company $company) => self::seedForCompany($company));
    }
}
