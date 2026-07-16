<?php

namespace Database\Seeders;

use App\Enums\CompanyPermission;
use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Catálogo global de permisos (guard 'web'), fuente única de verdad en
     * App\Enums\CompanyPermission. Los roles personalizados por empresa
     * seleccionan un subconjunto de estos vía RoleCrud.
     */
    public function run(): void
    {
        foreach (CompanyPermission::cases() as $permission) {
            Permission::firstOrCreate(['name' => $permission->value, 'guard_name' => 'web']);
        }
    }
}
