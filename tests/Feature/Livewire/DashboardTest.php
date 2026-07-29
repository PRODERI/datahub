<?php

use App\Livewire\Dashboard;
use App\Models\Company;
use App\Models\Profile;
use App\Models\ProfileStatus;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

function dashboardFixtures(): array
{
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    $status = ProfileStatus::create([
        'company_id' => $company->id, 'nombre' => 'No Afiliado', 'slug' => 'no-afiliado', 'is_default' => true,
    ]);

    RoleSeeder::seedForCompany($company);

    $comercial = User::factory()->create();
    $company->users()->syncWithoutDetaching([$comercial->id]);
    setPermissionsTeamId($company->id);
    $comercial->assignRole('comercial');

    return [$company, $comercial, $status];
}

test('un usuario sin ninguna empresa ve el estado vacio sin crashear', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(Dashboard::class)
        ->assertOk()
        ->assertSee('Sin empresa asignada');
});

test('un usuario con empresa ve las estadisticas de su empresa activa', function () {
    [$company, $comercial, $status] = dashboardFixtures();

    $profile = Profile::create(['company_id' => $company->id, 'nombres' => 'Juan Pérez', 'profile_status_id' => $status->id]);
    $profile->forceFill(['created_at' => now()->subDays(2)])->save();

    session(['current_company_id' => $company->id]);

    $component = Livewire::actingAs($comercial)
        ->test(Dashboard::class)
        ->assertOk()
        ->assertSee($company->nombre);

    expect($component->instance()->stats()->totalNewProfiles)->toBe(1);
});

test('un usuario no ve datos de una empresa a la que no pertenece aunque este forzada en sesion', function () {
    [$companyA, $userA] = dashboardFixtures();
    $companyB = Company::create(['nombre' => 'Otra', 'slug' => 'otra']);

    // Fuerza en sesión una empresa a la que userA NO pertenece — debe
    // caer de vuelta a companyA (User::currentCompany() ya tiene ese
    // fallback), no a companyB.
    session(['current_company_id' => $companyB->id]);

    Livewire::actingAs($userA)
        ->test(Dashboard::class)
        ->assertOk()
        ->assertSee($companyA->nombre)
        ->assertDontSee($companyB->nombre);
});

test('una empresa desactivada devuelve 403', function () {
    [$company, $comercial] = dashboardFixtures();
    $company->update(['is_active' => false]);

    session(['current_company_id' => $company->id]);

    Livewire::actingAs($comercial)
        ->test(Dashboard::class)
        ->assertForbidden();
});

test('cambiar el año recalcula las estadisticas', function () {
    [$company, $comercial, $status] = dashboardFixtures();

    $esteAnio = Profile::create(['company_id' => $company->id, 'nombres' => 'Este año', 'profile_status_id' => $status->id]);
    $esteAnio->forceFill(['created_at' => '2026-06-10 00:00:00'])->save();

    $otroAnio = Profile::create(['company_id' => $company->id, 'nombres' => 'Otro año', 'profile_status_id' => $status->id]);
    $otroAnio->forceFill(['created_at' => '2025-06-10 00:00:00'])->save();

    session(['current_company_id' => $company->id]);

    $component = Livewire::actingAs($comercial)->test(Dashboard::class);

    $component->set('anio', 2026);
    expect($component->instance()->stats()->totalNewProfiles)->toBe(1);

    $component->set('anio', 2025);
    expect($component->instance()->stats()->totalNewProfiles)->toBe(1);
});

test('aniosDisponibles incluye el año del perfil mas antiguo hasta el actual', function () {
    [$company, $comercial, $status] = dashboardFixtures();

    $antiguo = Profile::create(['company_id' => $company->id, 'nombres' => 'Antiguo', 'profile_status_id' => $status->id]);
    $antiguo->forceFill(['created_at' => '2023-03-01 00:00:00'])->save();

    session(['current_company_id' => $company->id]);

    $component = Livewire::actingAs($comercial)->test(Dashboard::class);

    expect($component->instance()->aniosDisponibles())->toBe([now()->year, now()->year - 1, now()->year - 2, now()->year - 3]);
});
