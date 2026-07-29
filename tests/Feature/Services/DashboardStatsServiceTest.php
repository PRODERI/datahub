<?php

use App\Enums\ProfileProductSource;
use App\Models\BusinessLine;
use App\Models\Company;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\LeadSource;
use App\Models\Product;
use App\Models\Profile;
use App\Models\ProfileStatus;
use App\Services\DashboardStatsService;

function dashboardCompany(string $nombre = 'ACME', string $slug = 'acme'): Company
{
    return Company::create(['nombre' => $nombre, 'slug' => $slug]);
}

function dashboardProfile(Company $company, ProfileStatus $status, string $createdAt): Profile
{
    $profile = Profile::create([
        'company_id' => $company->id,
        'nombres' => 'Perfil de prueba',
        'profile_status_id' => $status->id,
    ]);
    $profile->forceFill(['created_at' => $createdAt])->save();

    return $profile;
}

test('profilesByStatus incluye estados sin perfiles', function () {
    $company = dashboardCompany();

    $statusA = ProfileStatus::create(['company_id' => $company->id, 'nombre' => 'No Afiliado', 'slug' => 'no-afiliado', 'color' => '#8B8578', 'is_default' => true]);
    $statusB = ProfileStatus::create(['company_id' => $company->id, 'nombre' => 'Asociado', 'slug' => 'asociado', 'color' => '#1E7A5F']);

    dashboardProfile($company, $statusA, '2026-06-10 10:00:00');

    $stats = (new DashboardStatsService)->forCompany($company->id, '2026-06-01', '2026-06-30');

    $byLabel = collect($stats->profilesByStatus)->keyBy('label');

    expect($byLabel['No Afiliado']['value'])->toBe(1);
    expect($byLabel['Asociado']['value'])->toBe(0);
    expect($byLabel['Asociado']['color'])->toBe('#1E7A5F');
});

test('profilesByStatus cuenta el total de la empresa sin importar el rango de fechas', function () {
    $company = dashboardCompany();

    $status = ProfileStatus::create(['company_id' => $company->id, 'nombre' => 'Afiliado', 'slug' => 'afiliado', 'color' => '#1B3A5C', 'is_default' => true]);

    // Uno dentro del rango consultado, dos muy afuera (uno antes, uno
    // después) — profilesByStatus debe contar los tres, a diferencia de
    // newProfilesSeries/totalNewProfiles que sí respetan el rango.
    dashboardProfile($company, $status, '2020-01-01 00:00:00');
    dashboardProfile($company, $status, '2026-06-10 10:00:00');
    dashboardProfile($company, $status, '2030-01-01 00:00:00');

    $stats = (new DashboardStatsService)->forCompany($company->id, '2026-06-01', '2026-06-30');

    $byLabel = collect($stats->profilesByStatus)->keyBy('label');

    expect($byLabel['Afiliado']['value'])->toBe(3);
    expect($stats->totalNewProfiles)->toBe(1);
});

test('newProfilesTimeSeries agrupa por mes, excluye fuera de rango y rellena meses sin altas con 0', function () {
    $company = dashboardCompany();
    $status = ProfileStatus::create(['company_id' => $company->id, 'nombre' => 'No Afiliado', 'slug' => 'no-afiliado', 'color' => '#8B8578', 'is_default' => true]);

    dashboardProfile($company, $status, '2026-06-05 09:00:00');
    dashboardProfile($company, $status, '2026-06-20 15:00:00');
    dashboardProfile($company, $status, '2026-08-01 09:00:00');
    dashboardProfile($company, $status, '2026-05-31 09:00:00');

    $stats = (new DashboardStatsService)->forCompany($company->id, '2026-06-01', '2026-08-31');

    expect($stats->newProfilesSeries['labels'])->toHaveCount(3);
    expect($stats->totalNewProfiles)->toBe(3);
    expect($stats->newProfilesSeries['values'])->toBe([2, 0, 1]);
});

test('revenueByProduct y revenueByBusinessLine suman monto solo dentro del rango', function () {
    $company = dashboardCompany();
    $status = ProfileStatus::create(['company_id' => $company->id, 'nombre' => 'No Afiliado', 'slug' => 'no-afiliado', 'is_default' => true]);
    $businessLine = BusinessLine::create(['company_id' => $company->id, 'nombre' => 'Membresías', 'slug' => 'membresias']);
    $product = Product::create(['company_id' => $company->id, 'business_line_id' => $businessLine->id, 'nombre' => 'Membresía Anual']);
    $profile = dashboardProfile($company, $status, '2026-06-01 00:00:00');

    $profile->products()->attach($product->id, ['fecha_adquisicion' => '2026-06-10', 'monto' => 100000, 'source' => ProfileProductSource::Manual]);
    $profile->products()->attach($product->id, ['fecha_adquisicion' => '2026-08-01', 'monto' => 999999, 'source' => ProfileProductSource::Manual]);

    $stats = (new DashboardStatsService)->forCompany($company->id, '2026-06-01', '2026-06-30');

    expect($stats->revenueByProduct)->toHaveCount(1);
    expect($stats->revenueByProduct[0]['revenue'])->toBe(100000.0);
    expect($stats->revenueByProduct[0]['count'])->toBe(1);
    expect($stats->totalRevenue)->toBe(100000.0);

    expect($stats->revenueByBusinessLine[0]['label'])->toBe('Membresías');
    expect($stats->revenueByBusinessLine[0]['revenue'])->toBe(100000.0);
});

test('leadsByForm y leadsBySource cuentan solo dentro del rango y usan el color de la fuente', function () {
    $company = dashboardCompany();
    $leadSource = LeadSource::create(['company_id' => $company->id, 'nombre' => 'Webinar', 'slug' => 'webinar', 'color' => '#C08A2E']);
    $form = Form::create(['company_id' => $company->id, 'lead_source_id' => $leadSource->id, 'nombre' => 'Registro Webinar']);
    $status = ProfileStatus::create(['company_id' => $company->id, 'nombre' => 'No Afiliado', 'slug' => 'no-afiliado', 'is_default' => true]);
    $profile = dashboardProfile($company, $status, '2026-06-01 00:00:00');

    FormSubmission::create(['profile_id' => $profile->id, 'form_id' => $form->id, 'submitted_at' => '2026-06-10 10:00:00']);
    FormSubmission::create(['profile_id' => $profile->id, 'form_id' => $form->id, 'submitted_at' => '2026-09-01 10:00:00']);

    $stats = (new DashboardStatsService)->forCompany($company->id, '2026-06-01', '2026-06-30');

    expect($stats->leadsByForm)->toHaveCount(1);
    expect($stats->leadsByForm[0])->toBe(['label' => 'Registro Webinar', 'value' => 1]);

    expect($stats->leadsBySource[0]['label'])->toBe('Webinar');
    expect($stats->leadsBySource[0]['value'])->toBe(1);
    expect($stats->leadsBySource[0]['color'])->toBe('#C08A2E');
    expect($stats->totalLeads)->toBe(1);
});

test('las estadisticas no cruzan datos entre empresas distintas', function () {
    $companyA = dashboardCompany('ACME', 'acme');
    $companyB = dashboardCompany('Otra', 'otra');

    $statusA = ProfileStatus::create(['company_id' => $companyA->id, 'nombre' => 'No Afiliado', 'slug' => 'no-afiliado', 'is_default' => true]);
    $statusB = ProfileStatus::create(['company_id' => $companyB->id, 'nombre' => 'No Afiliado', 'slug' => 'no-afiliado', 'is_default' => true]);

    $businessLineA = BusinessLine::create(['company_id' => $companyA->id, 'nombre' => 'Membresías', 'slug' => 'membresias']);
    $businessLineB = BusinessLine::create(['company_id' => $companyB->id, 'nombre' => 'Membresías', 'slug' => 'membresias']);

    $productA = Product::create(['company_id' => $companyA->id, 'business_line_id' => $businessLineA->id, 'nombre' => 'Membresía Anual']);
    $productB = Product::create(['company_id' => $companyB->id, 'business_line_id' => $businessLineB->id, 'nombre' => 'Membresía Anual']);

    $profileA = dashboardProfile($companyA, $statusA, '2026-06-05 00:00:00');
    $profileB = dashboardProfile($companyB, $statusB, '2026-06-05 00:00:00');

    $profileA->products()->attach($productA->id, ['fecha_adquisicion' => '2026-06-10', 'monto' => 100000, 'source' => ProfileProductSource::Manual]);
    $profileB->products()->attach($productB->id, ['fecha_adquisicion' => '2026-06-10', 'monto' => 500000, 'source' => ProfileProductSource::Manual]);

    $statsA = (new DashboardStatsService)->forCompany($companyA->id, '2026-06-01', '2026-06-30');

    expect($statsA->totalNewProfiles)->toBe(1);
    expect($statsA->totalRevenue)->toBe(100000.0);
    expect($statsA->revenueByProduct)->toHaveCount(1);
});
