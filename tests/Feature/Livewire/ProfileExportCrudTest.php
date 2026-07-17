<?php

use App\Enums\ExportStatus;
use App\Livewire\Profiles\ProfileExportCrud;
use App\Models\Company;
use App\Models\ProfileExport;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function profileExportCrudFixtures(): array
{
    Storage::fake('local');

    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    RoleSeeder::seedForCompany($company);

    $comercial = User::factory()->create();
    $company->users()->syncWithoutDetaching([$comercial->id]);
    setPermissionsTeamId($company->id);
    $comercial->assignRole('comercial');

    return [$company, $comercial];
}

test('un comercial (no solo un admin) puede ver el historico de exportaciones', function () {
    [$company, $comercial] = profileExportCrudFixtures();

    ProfileExport::create([
        'company_id' => $company->id,
        'requested_by_user_id' => $comercial->id,
        'status' => ExportStatus::Completed,
        'total_rows' => 42,
        'file_path' => 'exports/algo.csv',
    ]);

    Livewire::actingAs($comercial)
        ->test(ProfileExportCrud::class, ['company' => $company])
        ->assertOk()
        ->assertSee('42')
        ->assertSee('Completado');
});

test('un usuario que no pertenece a la empresa no puede ver el historico', function () {
    [$company] = profileExportCrudFixtures();
    $outsider = User::factory()->create();

    Livewire::actingAs($outsider)
        ->test(ProfileExportCrud::class, ['company' => $company])
        ->assertForbidden();
});

test('la accion descargar solo aparece cuando el export esta completado', function () {
    [$company, $comercial] = profileExportCrudFixtures();

    $pending = ProfileExport::create([
        'company_id' => $company->id,
        'status' => ExportStatus::Pending,
    ]);

    $completed = ProfileExport::create([
        'company_id' => $company->id,
        'status' => ExportStatus::Completed,
        'file_path' => 'exports/listo.csv',
    ]);

    Livewire::actingAs($comercial)
        ->test(ProfileExportCrud::class, ['company' => $company])
        ->assertTableActionVisible('descargar', $completed)
        ->assertTableActionHidden('descargar', $pending);
});
