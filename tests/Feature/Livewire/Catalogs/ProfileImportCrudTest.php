<?php

use App\Enums\ImportStatus;
use App\Jobs\ProcessProfileImportJob;
use App\Livewire\Catalogs\ProfileImportCrud;
use App\Models\Company;
use App\Models\ProfileImport;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function profileImportCrudFixtures(): array
{
    Storage::fake('local');

    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    RoleSeeder::seedForCompany($company);

    $admin = User::factory()->create();
    $company->users()->syncWithoutDetaching([$admin->id]);
    setPermissionsTeamId($company->id);
    $admin->assignRole('admin');

    $comercial = User::factory()->create();
    $company->users()->syncWithoutDetaching([$comercial->id]);
    setPermissionsTeamId($company->id);
    $comercial->assignRole('comercial');

    return [$company, $admin, $comercial];
}

test('un admin puede subir un csv y queda un import pendiente con el job despachado', function () {
    Queue::fake();

    [$company, $admin] = profileImportCrudFixtures();

    $csv = "nombre_completo,tipo_documento,numero_documento,email,telefono,ciudad,pais,estado\nJuan Perez,CC,111,juan@email.com,,,,\n";
    $file = UploadedFile::fake()->createWithContent('contactos.csv', $csv);

    Livewire::actingAs($admin)
        ->test(ProfileImportCrud::class, ['company' => $company])
        ->assertOk()
        ->callTableAction('subir', data: ['archivo' => $file])
        ->assertOk();

    $import = ProfileImport::forCompany($company->id)->firstOrFail();
    expect($import->status)->toBe(ImportStatus::Pending);
    expect($import->original_filename)->toBe('contactos.csv');

    Queue::assertPushed(ProcessProfileImportJob::class, fn ($job) => $job->import->is($import));
});

test('un comercial no puede subir csv pero si ver el historico', function () {
    [$company, $admin, $comercial] = profileImportCrudFixtures();

    ProfileImport::create([
        'company_id' => $company->id,
        'uploaded_by_user_id' => $admin->id,
        'original_filename' => 'anterior.csv',
        'file_path' => 'imports/anterior.csv',
        'status' => ImportStatus::Completed,
        'created_count' => 5,
    ]);

    Livewire::actingAs($comercial)
        ->test(ProfileImportCrud::class, ['company' => $company])
        ->assertOk()
        ->assertSee('anterior.csv');

    expect($comercial->can('create', [ProfileImport::class, $company]))->toBeFalse();
});

test('no se puede subir un csv nuevo mientras haya uno en proceso', function () {
    Queue::fake();

    [$company, $admin] = profileImportCrudFixtures();

    ProfileImport::create([
        'company_id' => $company->id,
        'uploaded_by_user_id' => $admin->id,
        'original_filename' => 'en-curso.csv',
        'file_path' => 'imports/en-curso.csv',
        'status' => ImportStatus::Processing,
    ]);

    $csv = "nombre_completo,tipo_documento,numero_documento,email,telefono,ciudad,pais,estado\nOtro,CC,222,otro@email.com,,,,\n";
    $file = UploadedFile::fake()->createWithContent('nuevo.csv', $csv);

    Livewire::actingAs($admin)
        ->test(ProfileImportCrud::class, ['company' => $company])
        ->callTableAction('subir', data: ['archivo' => $file])
        ->assertOk();

    expect(ProfileImport::forCompany($company->id)->count())->toBe(1);
    Queue::assertNotPushed(ProcessProfileImportJob::class);
});
