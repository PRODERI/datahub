<?php

use App\Livewire\Profiles\ProfileProductsTable;
use App\Models\BusinessLine;
use App\Models\Company;
use App\Models\Product;
use App\Models\Profile;
use App\Models\ProfileStatus;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

function profileProductsFixtures(): array
{
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    $statusInicial = ProfileStatus::create([
        'company_id' => $company->id, 'nombre' => 'No Afiliado', 'slug' => 'no-afiliado', 'is_default' => true,
    ]);
    $statusAsociado = ProfileStatus::create(['company_id' => $company->id, 'nombre' => 'Asociado', 'slug' => 'asociado']);

    $businessLine = BusinessLine::create(['company_id' => $company->id, 'nombre' => 'Membresías', 'slug' => 'membresias']);

    RoleSeeder::seedForCompany($company);

    $comercial = User::factory()->create();
    $company->users()->syncWithoutDetaching([$comercial->id]);
    setPermissionsTeamId($company->id);
    $comercial->assignRole('comercial');

    $profile = Profile::create(['company_id' => $company->id, 'nombres' => 'Juan Pérez', 'profile_status_id' => $statusInicial->id]);

    return [$company, $comercial, $profile, $businessLine, $statusAsociado];
}

test('registrar una compra sin producto con disparador no cambia el estado del perfil', function () {
    [, $comercial, $profile, $businessLine] = profileProductsFixtures();

    $product = Product::create([
        'company_id' => $profile->company_id, 'business_line_id' => $businessLine->id, 'nombre' => 'Curso suelto',
    ]);

    Livewire::actingAs($comercial)
        ->test(ProfileProductsTable::class, ['profile' => $profile])
        ->callTableAction('registrarCompra', data: [
            'product_id' => $product->id,
            'fecha_adquisicion' => now()->toDateString(),
            'monto' => 50000,
        ])
        ->assertOk();

    expect($profile->products()->where('product_id', $product->id)->exists())->toBeTrue();
    expect($profile->fresh()->profile_status_id)->toBe($profile->profile_status_id);
});

test('registrar una compra de un producto con disparador cambia el estado del perfil', function () {
    [, $comercial, $profile, $businessLine, $statusAsociado] = profileProductsFixtures();

    $product = Product::create([
        'company_id' => $profile->company_id,
        'business_line_id' => $businessLine->id,
        'nombre' => 'Membresía Anual',
        'triggers_status_id' => $statusAsociado->id,
    ]);

    Livewire::actingAs($comercial)
        ->test(ProfileProductsTable::class, ['profile' => $profile])
        ->callTableAction('registrarCompra', data: [
            'product_id' => $product->id,
            'fecha_adquisicion' => now()->toDateString(),
            'monto' => 150000,
        ])
        ->assertOk();

    $profile->refresh();
    expect($profile->profile_status_id)->toBe($statusAsociado->id);
    expect($profile->products()->where('product_id', $product->id)->exists())->toBeTrue();
});

test('un usuario que no pertenece a la empresa no puede registrar una compra', function () {
    [, , $profile, $businessLine] = profileProductsFixtures();
    $outsider = User::factory()->create();

    $product = Product::create([
        'company_id' => $profile->company_id, 'business_line_id' => $businessLine->id, 'nombre' => 'Curso suelto',
    ]);

    Livewire::actingAs($outsider)
        ->test(ProfileProductsTable::class, ['profile' => $profile])
        ->callTableAction('registrarCompra', data: [
            'product_id' => $product->id,
            'fecha_adquisicion' => now()->toDateString(),
        ])
        ->assertForbidden();

    expect($profile->products()->count())->toBe(0);
});
