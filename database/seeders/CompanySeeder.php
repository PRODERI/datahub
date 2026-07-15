<?php

namespace Database\Seeders;

use App\Models\Company;
use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    /**
     * Empresas base. Estos son placeholders de desarrollo — reemplaza
     * nombre/slug por los reales antes de sembrar en producción.
     */
    public function run(): void
    {
        $companies = [
            ['nombre' => 'Empresa Uno', 'slug' => 'empresa-uno'],
            ['nombre' => 'Empresa Dos', 'slug' => 'empresa-dos'],
        ];

        foreach ($companies as $company) {
            Company::updateOrCreate(
                ['slug' => $company['slug']],
                ['nombre' => $company['nombre'], 'is_active' => true]
            );
        }
    }
}
