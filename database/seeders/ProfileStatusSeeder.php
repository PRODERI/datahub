<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\ProfileStatus;
use Illuminate\Database\Seeder;

class ProfileStatusSeeder extends Seeder
{
    /**
     * "No Afiliado" queda como is_default: true -> es el estado con el que
     * nace un perfil nuevo si no se especifica otro.
     */
    public function run(): void
    {
        $estados = [
            ['nombre' => 'No Afiliado', 'slug' => 'no-afiliado', 'color' => '#8B8578', 'is_default' => true, 'orden' => 1],
            ['nombre' => 'Afiliado', 'slug' => 'afiliado', 'color' => '#1B3A5C', 'is_default' => false, 'orden' => 2],
            ['nombre' => 'Asociado', 'slug' => 'asociado', 'color' => '#1E7A5F', 'is_default' => false, 'orden' => 3],
        ];

        Company::all()->each(function (Company $company) use ($estados) {
            foreach ($estados as $estado) {
                ProfileStatus::updateOrCreate(
                    ['company_id' => $company->id, 'slug' => $estado['slug']],
                    [
                        'nombre' => $estado['nombre'],
                        'color' => $estado['color'],
                        'is_default' => $estado['is_default'],
                        'orden' => $estado['orden'],
                        'is_active' => true,
                    ]
                );
            }
        });
    }
}
