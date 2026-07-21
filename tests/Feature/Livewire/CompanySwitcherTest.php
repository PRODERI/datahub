<?php

use App\Livewire\CompanySwitcher;
use App\Models\Company;
use App\Models\User;
use Livewire\Livewire;

test('un usuario ve las empresas a las que pertenece', function () {
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);
    $user = User::factory()->create();
    $company->users()->syncWithoutDetaching([$user->id]);

    Livewire::actingAs($user)
        ->test(CompanySwitcher::class)
        ->assertOk()
        ->assertSee('ACME');
});

test('switchTo guarda la empresa elegida en sesion y redirige al listado de perfiles', function () {
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);
    $user = User::factory()->create();
    $company->users()->syncWithoutDetaching([$user->id]);

    Livewire::actingAs($user)
        ->test(CompanySwitcher::class)
        ->call('switchTo', $company)
        ->assertRedirect(route('companies.profiles.index', $company));

    expect(session('current_company_id'))->toBe($company->id);
});

test('switchTo con una empresa a la que no pertenece devuelve 403', function () {
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);
    $outsider = User::factory()->create();

    Livewire::actingAs($outsider)
        ->test(CompanySwitcher::class)
        ->call('switchTo', $company)
        ->assertForbidden();
});
