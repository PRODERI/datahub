<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Un usuario admin por empresa, más un superadmin de plataforma (no
     * pertenece a ninguna empresa, administra empresas en sí). Cambia el
     * password ('password') antes de usar esto fuera de local.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'superadmin@nodnika.test'],
            [
                'name' => 'Superadmin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'is_superadmin' => true,
            ]
        );

        Company::all()->each(function (Company $company) {
            $user = User::updateOrCreate(
                ['email' => "admin@{$company->slug}.test"],
                [
                    'name' => "Admin {$company->nombre}",
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );

            $company->users()->syncWithoutDetaching([$user->id]);

            setPermissionsTeamId($company->id);
            $user->assignRole('admin');
        });
    }
}
