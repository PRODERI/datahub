<?php

use App\Enums\ImportStatus;
use App\Jobs\ProcessProfileImportJob;
use App\Models\Company;
use App\Models\DocumentType;
use App\Models\Profile;
use App\Models\ProfileImport;
use App\Models\ProfileStatus;
use App\Services\ProfileMatchingService;
use Illuminate\Support\Facades\Storage;

function profileImportFixtures(): array
{
    Storage::fake('local');

    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    DocumentType::firstOrCreate(['codigo' => 'CC'], ['nombre' => 'Cédula de Ciudadanía']);

    $statusDefault = ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'No Afiliado',
        'slug' => 'no-afiliado',
        'is_default' => true,
    ]);

    ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'Asociado',
        'slug' => 'asociado',
    ]);

    $existingMatch = Profile::create([
        'company_id' => $company->id,
        'nombres' => 'Ya Existe',
        'email' => 'existe@email.com',
        'profile_status_id' => $statusDefault->id,
    ]);

    $cc = DocumentType::resolveId('CC');

    $conflictA = Profile::create([
        'company_id' => $company->id,
        'nombres' => 'Conflicto A',
        'document_type_id' => $cc,
        'numero_documento' => '999000111',
        'profile_status_id' => $statusDefault->id,
    ]);

    $conflictB = Profile::create([
        'company_id' => $company->id,
        'nombres' => 'Conflicto B',
        'email' => 'conflictob@email.com',
        'profile_status_id' => $statusDefault->id,
    ]);

    return [$company, $existingMatch, $conflictA, $conflictB];
}

function makeImportForCsv(Company $company, string $csvContents): ProfileImport
{
    $path = 'imports/'.uniqid('test_', true).'.csv';
    Storage::disk('local')->put($path, $csvContents);

    return ProfileImport::create([
        'company_id' => $company->id,
        'original_filename' => 'contactos.csv',
        'file_path' => $path,
        'status' => ImportStatus::Pending,
    ]);
}

test('procesa un csv y clasifica correctamente creados, coincidentes, conflictos y errores', function () {
    [$company, $existingMatch, $conflictA, $conflictB] = profileImportFixtures();

    $csv = "nombre_completo,tipo_documento,numero_documento,email,telefono,ciudad,pais,estado\n".
        "Perfil Nuevo,CC,123456789,nuevo@email.com,3001112233,Bogotá,Colombia,Asociado\n".
        "Ya Existe,,,existe@email.com,,,,\n".
        "Conflicto Cruzado,CC,999000111,conflictob@email.com,,,,\n".
        "Sin Datos,,,,,,,\n";

    $import = makeImportForCsv($company, $csv);

    (new ProcessProfileImportJob($import))->handle(app(ProfileMatchingService::class));

    $import->refresh();

    expect($import->status)->toBe(ImportStatus::Completed);
    expect($import->total_rows)->toBe(4);
    expect($import->created_count)->toBe(1);
    expect($import->matched_count)->toBe(1);
    expect($import->conflict_count)->toBe(1);
    expect($import->error_count)->toBe(1);
    expect($import->row_errors)->toHaveCount(1);
    expect($import->row_errors[0]['mensaje'])->toContain('numero_documento o email');

    $nuevo = Profile::where('company_id', $company->id)->where('email', 'nuevo@email.com')->firstOrFail();
    expect($nuevo->status->nombre)->toBe('Asociado');
});

test('un estado que no existe en la empresa no bloquea la fila, solo advierte', function () {
    [$company] = profileImportFixtures();

    $csv = "nombre_completo,tipo_documento,numero_documento,email,telefono,ciudad,pais,estado\n".
        "Con Estado Raro,CC,555666777,rara@email.com,,,,EstadoQueNoExiste\n";

    $import = makeImportForCsv($company, $csv);

    (new ProcessProfileImportJob($import))->handle(app(ProfileMatchingService::class));

    $import->refresh();

    expect($import->created_count)->toBe(1);
    expect($import->row_errors)->toHaveCount(1);
    expect($import->row_errors[0]['mensaje'])->toContain('EstadoQueNoExiste');

    $perfil = Profile::where('email', 'rara@email.com')->firstOrFail();
    expect($perfil->status->is_default)->toBeTrue();
});

test('un archivo ilegible marca el import como failed', function () {
    [$company] = profileImportFixtures();

    $import = ProfileImport::create([
        'company_id' => $company->id,
        'original_filename' => 'no-existe.csv',
        'file_path' => 'imports/no-existe.csv',
        'status' => ImportStatus::Pending,
    ]);

    (new ProcessProfileImportJob($import))->handle(app(ProfileMatchingService::class));

    expect($import->fresh()->status)->toBe(ImportStatus::Failed);
});
