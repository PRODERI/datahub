<?php

use App\Livewire\CompanySettings;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Livewire\Livewire;

function companySettingsFixtures(): array
{
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'comercial', 'guard_name' => 'web']);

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

test('un admin puede ver y guardar la configuracion de notificaciones', function () {
    [$company, $admin] = companySettingsFixtures();

    Livewire::actingAs($admin)
        ->test(CompanySettings::class, ['company' => $company])
        ->assertOk()
        ->set('data.notify_new_leads', false)
        ->set('data.slack_webhook_url', 'https://hooks.slack.com/services/test')
        ->call('save')
        ->assertOk();

    $company->refresh();
    expect($company->notify_new_leads)->toBeFalse();
    expect($company->slack_webhook_url)->toBe('https://hooks.slack.com/services/test');
});

test('un comercial no puede ver la configuracion de la empresa', function () {
    [$company, , $comercial] = companySettingsFixtures();

    Livewire::actingAs($comercial)
        ->test(CompanySettings::class, ['company' => $company])
        ->assertForbidden();
});
