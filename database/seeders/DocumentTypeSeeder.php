<?php

namespace Database\Seeders;

use App\Models\DocumentType;
use Illuminate\Database\Seeder;

class DocumentTypeSeeder extends Seeder
{
    /**
     * Catálogo global (no por empresa) de tipos de documento.
     */
    public function run(): void
    {
        $tipos = [
            ['codigo' => 'CC', 'nombre' => 'Cédula de Ciudadanía'],
            ['codigo' => 'CE', 'nombre' => 'Cédula de Extranjería'],
            ['codigo' => 'TI', 'nombre' => 'Tarjeta de Identidad'],
            ['codigo' => 'PAS', 'nombre' => 'Pasaporte'],
            ['codigo' => 'NIT', 'nombre' => 'NIT'],
        ];

        foreach ($tipos as $tipo) {
            DocumentType::updateOrCreate(
                ['codigo' => $tipo['codigo']],
                ['nombre' => $tipo['nombre'], 'is_active' => true]
            );
        }
    }
}
