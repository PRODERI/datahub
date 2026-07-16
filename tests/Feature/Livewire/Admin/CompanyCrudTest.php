<?php

use App\Enums\CompanyUserRole;
use App\Livewire\Admin\CompanyCrud;
use App\Models\BusinessLine;
use App\Models\Company;
use App\Models\LeadSource;
use App\Models\ProfileStatus;
use App\Models\User;
use Livewire\Livewire;

test('un superadmin puede ver y crear empresas', function () {
    $superadmin = User::factory()->create(['is_superadmin' => true]);

    Livewire::actingAs($superadmin)
        ->test(CompanyCrud::class)
        ->assertOk()
        ->callTableAction('crear', data: [
            'nombre' => 'Empresa Nueva',
            'slug' => 'empresa-nueva',
        ])
        ->assertOk();

    expect(Company::where('slug', 'empresa-nueva')->exists())->toBeTrue();
});

test('crear una empresa le siembra catalogos por defecto', function () {
    $superadmin = User::factory()->create(['is_superadmin' => true]);

    Livewire::actingAs($superadmin)
        ->test(CompanyCrud::class)
        ->callTableAction('crear', data: [
            'nombre' => 'Empresa Nueva',
            'slug' => 'empresa-nueva',
        ])
        ->assertOk();

    $company = Company::where('slug', 'empresa-nueva')->firstOrFail();

    expect(ProfileStatus::where('company_id', $company->id)->count())->toBe(3);
    expect(ProfileStatus::where('company_id', $company->id)->where('is_default', true)->count())->toBe(1);
    expect(LeadSource::where('company_id', $company->id)->count())->toBe(5);
    expect(BusinessLine::where('company_id', $company->id)->count())->toBe(3);
});

test('un superadmin puede entrar a una empresa a la que no pertenece explicitamente', function () {
    $superadmin = User::factory()->create(['is_superadmin' => true]);
    $company = Company::create(['nombre' => 'Ajena', 'slug' => 'ajena']);

    expect($superadmin->belongsToCompany($company))->toBeTrue();
    expect($superadmin->roleInCompany($company))->toBe(CompanyUserRole::Admin);

    $this->actingAs($superadmin)
        ->get(route('companies.users.index', $company))
        ->assertOk();
});

test('crear una empresa con un slug ya existente falla con un error de validacion, no un 500', function () {
    $superadmin = User::factory()->create(['is_superadmin' => true]);
    Company::create(['nombre' => 'Existente', 'slug' => 'existente']);

    Livewire::actingAs($superadmin)
        ->test(CompanyCrud::class)
        ->callTableAction('crear', data: [
            'nombre' => 'Otra',
            'slug' => 'existente',
        ])
        ->assertHasTableActionErrors(['slug' => 'unique']);

    expect(Company::where('slug', 'existente')->count())->toBe(1);
});

test('un usuario que no es superadmin recibe 403', function () {
    $user = User::factory()->create(['is_superadmin' => false]);

    Livewire::actingAs($user)
        ->test(CompanyCrud::class)
        ->assertForbidden();
});
