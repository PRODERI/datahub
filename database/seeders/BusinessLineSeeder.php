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
        Company::all()->each(fn (Company $company) => self::seedForCompany($company));
    }

    /**
     * Expuesto como estático para que crear una empresa nueva desde el
     * panel (App\Livewire\Admin\CompanyCrud) pueda darle los mismos
     * catálogos por defecto sin duplicar esta lista en otro lugar.
     */
    public static function seedForCompany(Company $company): void
    {
        $lineas = [
            ['nombre' => 'Cursos', 'slug' => 'cursos'],
            ['nombre' => 'Membresías', 'slug' => 'membresias'],
            ['nombre' => 'Certificaciones', 'slug' => 'certificaciones'],
        ];

        foreach ($lineas as $linea) {
            BusinessLine::updateOrCreate(
                ['company_id' => $company->id, 'slug' => $linea['slug']],
                ['nombre' => $linea['nombre'], 'is_active' => true]
            );
        }
    }
}
