<?php

use App\Enums\ExportStatus;
use App\Enums\ProfileProductSource;
use App\Jobs\ProcessProfileExportJob;
use App\Models\BusinessLine;
use App\Models\Company;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\LeadSource;
use App\Models\Product;
use App\Models\Profile;
use App\Models\ProfileExport;
use App\Models\ProfileStatus;
use Illuminate\Support\Facades\Storage;

function csvRows(ProfileExport $export): array
{
    $export->refresh();

    $content = Storage::disk('local')->get($export->file_path);

    if (str_starts_with($content, "\xEF\xBB\xBF")) {
        $content = substr($content, 3);
    }

    $lines = array_values(array_filter(explode("\n", trim($content))));

    return array_map('str_getcsv', $lines);
}

test('genera un csv con las columnas base y enriquecidas', function () {
    Storage::fake('local');

    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    $status = ProfileStatus::create([
        'company_id' => $company->id, 'nombre' => 'No Afiliado', 'slug' => 'no-afiliado', 'is_default' => true,
    ]);

    $leadSource = LeadSource::create(['company_id' => $company->id, 'nombre' => 'Webinar', 'slug' => 'webinar']);
    $form = Form::create(['company_id' => $company->id, 'lead_source_id' => $leadSource->id, 'nombre' => 'Registro']);

    $businessLine = BusinessLine::create(['company_id' => $company->id, 'nombre' => 'Membresías', 'slug' => 'membresias']);
    $product = Product::create(['company_id' => $company->id, 'business_line_id' => $businessLine->id, 'nombre' => 'Membresía Anual']);

    $profile = Profile::create([
        'company_id' => $company->id,
        'nombres' => 'Juan Pérez',
        'email' => 'juan@email.com',
        'ciudad' => 'Bogotá',
        'profile_status_id' => $status->id,
    ]);

    FormSubmission::create([
        'profile_id' => $profile->id,
        'form_id' => $form->id,
        'submitted_at' => now(),
    ]);

    $profile->products()->attach($product->id, [
        'fecha_adquisicion' => '2026-06-15',
        'source' => ProfileProductSource::Manual,
    ]);

    $export = ProfileExport::create(['company_id' => $company->id, 'status' => ExportStatus::Pending]);

    (new ProcessProfileExportJob($export))->handle();

    expect($export->fresh()->status)->toBe(ExportStatus::Completed);
    expect($export->fresh()->total_rows)->toBe(1);

    $rows = csvRows($export);
    $header = $rows[0];
    $row = array_combine($header, $rows[1]);

    expect($row['Nombre completo'])->toBe('Juan Pérez');
    expect($row['Email'])->toBe('juan@email.com');
    expect($row['Ciudad'])->toBe('Bogotá');
    expect($row['Estado'])->toBe('No Afiliado');
    expect($row['Origen'])->toBe('Webinar');
    expect($row['Línea de negocio'])->toBe('Membresías');
    expect($row['Último producto'])->toBe('Membresía Anual');
    expect($row['Fecha última compra'])->toBe('2026-06-15');
});

test('respeta los filtros guardados en el snapshot (estado, origen, linea de negocio, fecha)', function () {
    Storage::fake('local');

    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    $statusA = ProfileStatus::create(['company_id' => $company->id, 'nombre' => 'No Afiliado', 'slug' => 'no-afiliado', 'is_default' => true]);
    $statusB = ProfileStatus::create(['company_id' => $company->id, 'nombre' => 'Asociado', 'slug' => 'asociado']);

    $leadSourceA = LeadSource::create(['company_id' => $company->id, 'nombre' => 'Webinar', 'slug' => 'webinar']);
    $leadSourceB = LeadSource::create(['company_id' => $company->id, 'nombre' => 'Orgánico', 'slug' => 'organico']);
    $formA = Form::create(['company_id' => $company->id, 'lead_source_id' => $leadSourceA->id, 'nombre' => 'Form A']);
    $formB = Form::create(['company_id' => $company->id, 'lead_source_id' => $leadSourceB->id, 'nombre' => 'Form B']);

    $incluido = Profile::create(['company_id' => $company->id, 'nombres' => 'Incluido', 'profile_status_id' => $statusB->id]);
    $incluido->forceFill(['created_at' => '2026-06-10'])->save();
    FormSubmission::create(['profile_id' => $incluido->id, 'form_id' => $formA->id, 'submitted_at' => now()]);

    $excluidoPorEstado = Profile::create(['company_id' => $company->id, 'nombres' => 'Excluido Estado', 'profile_status_id' => $statusA->id]);
    FormSubmission::create(['profile_id' => $excluidoPorEstado->id, 'form_id' => $formA->id, 'submitted_at' => now()]);

    $excluidoPorOrigen = Profile::create(['company_id' => $company->id, 'nombres' => 'Excluido Origen', 'profile_status_id' => $statusB->id]);
    FormSubmission::create(['profile_id' => $excluidoPorOrigen->id, 'form_id' => $formB->id, 'submitted_at' => now()]);

    $excluidoPorFecha = Profile::create(['company_id' => $company->id, 'nombres' => 'Excluido Fecha', 'profile_status_id' => $statusB->id]);
    $excluidoPorFecha->forceFill(['created_at' => '2020-01-01'])->save();
    FormSubmission::create(['profile_id' => $excluidoPorFecha->id, 'form_id' => $formA->id, 'submitted_at' => now()]);

    $export = ProfileExport::create([
        'company_id' => $company->id,
        'status' => ExportStatus::Pending,
        'filters' => [
            'search' => null,
            'filters' => [
                'profile_status_id' => ['value' => $statusB->id],
                'lead_source_id' => ['lead_source_id' => $leadSourceA->id],
                'fecha' => ['desde' => '2026-01-01', 'hasta' => '2026-12-31'],
            ],
        ],
    ]);

    (new ProcessProfileExportJob($export))->handle();

    expect($export->fresh()->total_rows)->toBe(1);

    $rows = csvRows($export);
    expect($rows[1][0])->toBe('Incluido');
});
