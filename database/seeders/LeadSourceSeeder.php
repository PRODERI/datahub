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
        $fuentes = [
            ['nombre' => 'Webinar', 'slug' => 'webinar', 'color' => '#C08A2E'],
            ['nombre' => 'Curso', 'slug' => 'curso', 'color' => '#6C63A6'],
            ['nombre' => 'Membresía', 'slug' => 'membresia', 'color' => '#1E7A5F'],
            ['nombre' => 'Afiliados', 'slug' => 'afiliados', 'color' => '#B24A3D'],
            ['nombre' => 'Manual', 'slug' => 'manual', 'color' => '#8B8578'],
        ];

        Company::all()->each(function (Company $company) use ($fuentes) {
            foreach ($fuentes as $fuente) {
                LeadSource::updateOrCreate(
                    ['company_id' => $company->id, 'slug' => $fuente['slug']],
                    ['nombre' => $fuente['nombre'], 'color' => $fuente['color'], 'is_active' => true]
                );
            }
        });
    }
}
