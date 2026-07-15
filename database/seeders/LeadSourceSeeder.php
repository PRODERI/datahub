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
            ['nombre' => 'Webinar', 'slug' => 'webinar'],
            ['nombre' => 'Curso', 'slug' => 'curso'],
            ['nombre' => 'Membresía', 'slug' => 'membresia'],
            ['nombre' => 'Afiliados', 'slug' => 'afiliados'],
            ['nombre' => 'Manual', 'slug' => 'manual'],
        ];

        Company::all()->each(function (Company $company) use ($fuentes) {
            foreach ($fuentes as $fuente) {
                LeadSource::updateOrCreate(
                    ['company_id' => $company->id, 'slug' => $fuente['slug']],
                    ['nombre' => $fuente['nombre'], 'is_active' => true]
                );
            }
        });
    }
}
