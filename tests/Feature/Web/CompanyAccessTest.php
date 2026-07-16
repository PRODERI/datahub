<?php

use App\Models\Company;
use App\Models\User;

test('un usuario sin sesion es redirigido al login', function () {
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    $this->get(route('companies.profiles.index', $company))
        ->assertRedirect(route('login'));
});

test('un usuario de otra empresa recibe 403', function () {
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);
    $outsider = User::factory()->create();

    $this->actingAs($outsider)
        ->get(route('companies.profiles.index', $company))
        ->assertForbidden();
});

test('una empresa desactivada bloquea el acceso incluso a sus propios miembros', function () {
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme', 'is_active' => false]);
    $user = User::factory()->create();
    $company->users()->syncWithoutDetaching([$user->id]);

    $this->actingAs($user)
        ->get(route('companies.profiles.index', $company))
        ->assertForbidden();
});

test('una empresa desactivada bloquea el acceso incluso al superadmin', function () {
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme', 'is_active' => false]);
    $superadmin = User::factory()->create(['is_superadmin' => true]);

    $this->actingAs($superadmin)
        ->get(route('companies.profiles.index', $company))
        ->assertForbidden();
});
