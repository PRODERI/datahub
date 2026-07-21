<?php

use App\Enums\ExportStatus;
use App\Models\Company;
use App\Models\ProfileExport;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Storage;

function profileExportDownloadFixtures(): array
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

test('descarga el csv si el export esta completado y el usuario pertenece a la empresa', function () {
    [$company, $comercial] = profileExportDownloadFixtures();

    Storage::disk('local')->put('exports/listo.csv', "Nombre completo\nJuan Pérez\n");

    $export = ProfileExport::create([
        'company_id' => $company->id,
        'status' => ExportStatus::Completed,
        'file_path' => 'exports/listo.csv',
    ]);

    $this->actingAs($comercial)
        ->get(route('companies.profile-exports.download', [$company, $export]))
        ->assertOk()
        ->assertHeader('content-disposition');
});

test('devuelve 404 si el export no esta completado', function () {
    [$company, $comercial] = profileExportDownloadFixtures();

    $export = ProfileExport::create(['company_id' => $company->id, 'status' => ExportStatus::Processing]);

    $this->actingAs($comercial)
        ->get(route('companies.profile-exports.download', [$company, $export]))
        ->assertNotFound();
});

test('devuelve 404 si el export pertenece a otra empresa', function () {
    [$company, $comercial] = profileExportDownloadFixtures();

    $otherCompany = Company::create(['nombre' => 'Otra', 'slug' => 'otra']);
    Storage::disk('local')->put('exports/otro.csv', "x\n");

    $export = ProfileExport::create([
        'company_id' => $otherCompany->id,
        'status' => ExportStatus::Completed,
        'file_path' => 'exports/otro.csv',
    ]);

    $this->actingAs($comercial)
        ->get(route('companies.profile-exports.download', [$company, $export]))
        ->assertNotFound();
});

test('un usuario que no pertenece a la empresa no puede descargar', function () {
    [$company] = profileExportDownloadFixtures();
    $outsider = User::factory()->create();

    Storage::disk('local')->put('exports/listo.csv', "x\n");
    $export = ProfileExport::create([
        'company_id' => $company->id,
        'status' => ExportStatus::Completed,
        'file_path' => 'exports/listo.csv',
    ]);

    $this->actingAs($outsider)
        ->get(route('companies.profile-exports.download', [$company, $export]))
        ->assertForbidden();
});
