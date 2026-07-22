<?php

use App\Enums\CompanyPermission;
use App\Models\Company;
use App\Models\Permission;
use App\Models\Role;

test('crea el permiso faltante y se lo asigna al rol admin de cada empresa', function () {
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    setPermissionsTeamId($company->id);
    Role::create(['name' => 'admin', 'guard_name' => 'web', 'company_id' => $company->id]);

    expect(Permission::where('name', CompanyPermission::ManageEmailCampaigns->value)->exists())->toBeFalse();

    $this->artisan('app:sync-company-role-permissions')->assertExitCode(0);

    expect(Permission::where('name', CompanyPermission::ManageEmailCampaigns->value)->exists())->toBeTrue();

    setPermissionsTeamId($company->id);
    $admin = Role::where('name', 'admin')->where('company_id', $company->id)->firstOrFail();
    expect($admin->hasPermissionTo(CompanyPermission::ManageEmailCampaigns->value))->toBeTrue();
});
