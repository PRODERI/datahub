<?php

use App\Enums\ExportStatus;
use App\Jobs\ProcessProfileExportJob;
use App\Livewire\Profiles\ProfileIndex;
use App\Models\Company;
use App\Models\LeadSource;
use App\Models\Profile;
use App\Models\ProfileExport;
use App\Models\ProfileStatus;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

function profileIndexExportFixtures(): array
{
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    $status = ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'No Afiliado',
        'slug' => 'no-afiliado',
        'is_default' => true,
    ]);

    RoleSeeder::seedForCompany($company);

    $comercial = User::factory()->create();
    $company->users()->syncWithoutDetaching([$comercial->id]);
    setPermissionsTeamId($company->id);
    $comercial->assignRole('comercial');

    Profile::create([
        'company_id' => $company->id,
        'nombres' => 'Juan Pérez',
        'email' => 'juan@email.com',
        'profile_status_id' => $status->id,
    ]);

    return [$company, $comercial, $status];
}

test('el boton exportar (un comercial, no solo un admin) crea un ProfileExport pendiente y despacha el job', function () {
    Queue::fake();

    [$company, $comercial] = profileIndexExportFixtures();

    Livewire::actingAs($comercial)
        ->test(ProfileIndex::class, ['company' => $company])
        ->callTableAction('exportar')
        ->assertOk();

    $export = ProfileExport::forCompany($company->id)->firstOrFail();
    expect($export->status)->toBe(ExportStatus::Pending);
    expect($export->requested_by_user_id)->toBe($comercial->id);

    Queue::assertPushed(ProcessProfileExportJob::class, fn ($job) => $job->export->is($export));
});

test('exportar guarda un snapshot de la busqueda y los filtros activos', function () {
    Queue::fake();

    [$company, $comercial] = profileIndexExportFixtures();

    $leadSource = LeadSource::create(['company_id' => $company->id, 'nombre' => 'Webinar', 'slug' => 'webinar']);

    Livewire::actingAs($comercial)
        ->test(ProfileIndex::class, ['company' => $company])
        ->set('tableSearch', 'Juan')
        ->set('tableFilters.lead_source_id.lead_source_id', $leadSource->id)
        ->set('tableFilters.fecha.desde', '2026-01-01')
        ->callTableAction('exportar')
        ->assertOk();

    $export = ProfileExport::forCompany($company->id)->firstOrFail();

    expect($export->filters['search'])->toBe('Juan');
    expect($export->filters['filters']['lead_source_id']['lead_source_id'])->toBe($leadSource->id);
    expect($export->filters['filters']['fecha']['desde'])->toBe('2026-01-01');
});
