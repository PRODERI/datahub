<?php

use App\Livewire\Settings\TwoFactor\RecoveryCodes;
use App\Models\User;
use Laravel\Fortify\Features;
use Livewire\Livewire;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());
});

test('carga los codigos de recuperacion cuando 2FA esta habilitado y confirmado', function () {
    $user = User::factory()->create();
    $user->forceFill([
        'two_factor_secret' => encrypt('test-secret'),
        'two_factor_recovery_codes' => encrypt(json_encode(['code-1', 'code-2'])),
        'two_factor_confirmed_at' => now(),
    ])->save();

    Livewire::actingAs($user)
        ->test(RecoveryCodes::class)
        ->assertSet('recoveryCodes', ['code-1', 'code-2']);
});

test('no carga codigos si 2FA no esta confirmado', function () {
    $user = User::factory()->create();
    $user->forceFill([
        'two_factor_secret' => encrypt('test-secret'),
        'two_factor_recovery_codes' => encrypt(json_encode(['code-1', 'code-2'])),
        'two_factor_confirmed_at' => null,
    ])->save();

    Livewire::actingAs($user)
        ->test(RecoveryCodes::class)
        ->assertSet('recoveryCodes', []);
});

test('regenerar codigos de recuperacion reemplaza los existentes', function () {
    $user = User::factory()->create();
    $user->forceFill([
        'two_factor_secret' => encrypt('test-secret'),
        'two_factor_recovery_codes' => encrypt(json_encode(['code-1', 'code-2'])),
        'two_factor_confirmed_at' => now(),
    ])->save();

    Livewire::actingAs($user)
        ->test(RecoveryCodes::class)
        ->call('regenerateRecoveryCodes')
        ->assertSet('recoveryCodes', fn (array $codes) => $codes !== ['code-1', 'code-2'] && count($codes) > 0);
});
