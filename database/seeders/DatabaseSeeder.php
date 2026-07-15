<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CompanySeeder::class,
            RoleSeeder::class,
            UserSeeder::class,
            DocumentTypeSeeder::class,
            ProfileStatusSeeder::class,
            LeadSourceSeeder::class,
            BusinessLineSeeder::class,
        ]);
    }
}
