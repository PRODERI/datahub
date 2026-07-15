<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Roles globales (definición) que luego se asignan por empresa vía el
     * feature de "teams" de spatie/laravel-permission (team_foreign_key =
     * company_id). No confundir con la membresía de company_user.
     */
    public function run(): void
    {
        foreach (['admin', 'comercial'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }
    }
}
