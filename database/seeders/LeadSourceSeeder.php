<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\LeadSource;
use Illuminate\Database\Seeder;

class LeadSourceSeeder extends Seeder
{
    /**
     * "Manual" cubre los perfiles que un comercial crea sin formulario.
     */
    public function run(): void
    {
        Company::all()->each(fn (Company $company) => self::seedForCompany($company));
    }

    /**
     * Expuesto como estático para que crear una empresa nueva desde el
     * panel (App\Livewire\Admin\CompanyCrud) pueda darle los mismos
     * catálogos por defecto sin duplicar esta lista en otro lugar.
     */
    public static function seedForCompany(Company $company): void
    {
        $fuentes = [
            ['nombre' => 'Webinar', 'slug' => 'webinar', 'color' => '#C08A2E'],
            ['nombre' => 'Curso', 'slug' => 'curso', 'color' => '#6C63A6'],
            ['nombre' => 'Membresía', 'slug' => 'membresia', 'color' => '#1E7A5F'],
            ['nombre' => 'Afiliados', 'slug' => 'afiliados', 'color' => '#B24A3D'],
            ['nombre' => 'Manual', 'slug' => 'manual', 'color' => '#8B8578'],
        ];

        foreach ($fuentes as $fuente) {
            LeadSource::updateOrCreate(
                ['company_id' => $company->id, 'slug' => $fuente['slug']],
                ['nombre' => $fuente['nombre'], 'color' => $fuente['color'], 'is_active' => true]
            );
        }
    }
}
