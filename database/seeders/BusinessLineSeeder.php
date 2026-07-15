<?php

namespace Database\Seeders;

use App\Models\BusinessLine;
use App\Models\Company;
use Illuminate\Database\Seeder;

class BusinessLineSeeder extends Seeder
{
    /**
     * Placeholders genéricos — reemplaza por las líneas comerciales reales
     * de cada empresa desde el panel una vez definidas con el área comercial.
     */
    public function run(): void
    {
        $lineas = [
            ['nombre' => 'Cursos', 'slug' => 'cursos'],
            ['nombre' => 'Membresías', 'slug' => 'membresias'],
            ['nombre' => 'Certificaciones', 'slug' => 'certificaciones'],
        ];

        Company::all()->each(function (Company $company) use ($lineas) {
            foreach ($lineas as $linea) {
                BusinessLine::updateOrCreate(
                    ['company_id' => $company->id, 'slug' => $linea['slug']],
                    ['nombre' => $linea['nombre'], 'is_active' => true]
                );
            }
        });
    }
}
