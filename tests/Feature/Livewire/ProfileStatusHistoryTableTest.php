<?php

use App\Enums\TriggerType;
use App\Livewire\Profiles\ProfileStatusHistoryTable;
use App\Models\Company;
use App\Models\Profile;
use App\Models\ProfileStatus;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

function profileStatusHistoryFixtures(): array
{
    $company = Company::create(['nombre' => 'ACME', 'slug' => 'acme']);

    $statusInicial = ProfileStatus::create([
        'company_id' => $company->id, 'nombre' => 'No Afiliado', 'slug' => 'no-afiliado', 'is_default' => true,
    ]);
    $statusAfiliado = ProfileStatus::create(['company_id' => $company->id, 'nombre' => 'Afiliado', 'slug' => 'afiliado']);

    RoleSeeder::seedForCompany($company);

    $comercial = User::factory()->create();
    $company->users()->syncWithoutDetaching([$comercial->id]);
    setPermissionsTeamId($company->id);
    $comercial->assignRole('comercial');

    $profile = Profile::create(['company_id' => $company->id, 'nombres' => 'Juan Pérez', 'profile_status_id' => $statusInicial->id]);

    return [$company, $comercial, $profile, $statusAfiliado];
}

test('un comercial puede cambiar el estado del perfil y queda en el historial con auditoria', function () {
    [, $comercial, $profile, $statusAfiliado] = profileStatusHistoryFixtures();

    Livewire::actingAs($comercial)
        ->test(ProfileStatusHistoryTable::class, ['profile' => $profile])
        ->callTableAction('cambiarEstado', data: ['to_status_id' => $statusAfiliado->id, 'note' => 'Confirmó pago manual'])
        ->assertOk();

    $profile->refresh();
    expect($profile->profile_status_id)->toBe($statusAfiliado->id);

    $history = $profile->statusHistory()->firstOrFail();
    expect($history->to_status_id)->toBe($statusAfiliado->id);
    expect($history->trigger_type)->toBe(TriggerType::Manual);
    expect($history->changed_by_user_id)->toBe($comercial->id);
    expect($history->note)->toBe('Confirmó pago manual');
});

test('un usuario que no pertenece a la empresa no puede cambiar el estado', function () {
    [, , $profile, $statusAfiliado] = profileStatusHistoryFixtures();
    $outsider = User::factory()->create();

    Livewire::actingAs($outsider)
        ->test(ProfileStatusHistoryTable::class, ['profile' => $profile])
        ->callTableAction('cambiarEstado', data: ['to_status_id' => $statusAfiliado->id])
        ->assertForbidden();

    expect($profile->fresh()->profile_status_id)->not->toBe($statusAfiliado->id);
});
