<?php

use App\Livewire\Catalogs\ProductCrud;
use App\Models\BusinessLine;
use App\Models\Company;
use App\Models\Product;
use App\Models\Profile;
use App\Models\ProfileProduct;
use App\Models\ProfileStatus;
use App\Models\Role;
use App\Models\User;
use Livewire\Livewire;

function productCrudFixtures(): array
{
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    $businessLine = BusinessLine::create([
        'company_id' => $company->id,
        'nombre' => 'Membresías',
        'slug' => 'membresias',
    ]);

    Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

    $admin = User::factory()->create();
    $company->users()->syncWithoutDetaching([$admin->id]);
    setPermissionsTeamId($company->id);
    $admin->assignRole('admin');

    return [$company, $admin, $businessLine];
}

test('un admin puede ver el listado de productos', function () {
    [$company, $admin, $businessLine] = productCrudFixtures();

    Product::create([
        'company_id' => $company->id,
        'business_line_id' => $businessLine->id,
        'nombre' => 'Membresía Anual',
    ]);

    Livewire::actingAs($admin)
        ->test(ProductCrud::class, ['company' => $company])
        ->assertOk()
        ->assertSee('Membresía Anual');
});

test('eliminar un producto con compras registradas muestra error en vez de 500', function () {
    [$company, $admin, $businessLine] = productCrudFixtures();

    $status = ProfileStatus::create([
        'company_id' => $company->id,
        'nombre' => 'No Afiliado',
        'slug' => 'no-afiliado',
        'is_default' => true,
    ]);

    $product = Product::create([
        'company_id' => $company->id,
        'business_line_id' => $businessLine->id,
        'nombre' => 'Membresía Anual',
    ]);

    $profile = Profile::create([
        'company_id' => $company->id,
        'nombres' => 'Cliente',
        'profile_status_id' => $status->id,
    ]);

    ProfileProduct::create([
        'profile_id' => $profile->id,
        'product_id' => $product->id,
        'fecha_adquisicion' => now()->toDateString(),
        'source' => 'manual',
    ]);

    Livewire::actingAs($admin)
        ->test(ProductCrud::class, ['company' => $company])
        ->callTableAction('eliminar', $product)
        ->assertOk();

    expect(Product::find($product->id))->not->toBeNull();
});
