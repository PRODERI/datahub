<?php

use App\Livewire\Settings\DeleteUserForm;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

test('elimina la cuenta con la contraseña correcta y cierra la sesión', function () {
    $user = User::factory()->create(['password' => Hash::make('password')]);

    Livewire::actingAs($user)
        ->test(DeleteUserForm::class)
        ->set('password', 'password')
        ->call('deleteUser')
        ->assertRedirect('/');

    expect(User::find($user->id))->toBeNull();
    expect(auth()->check())->toBeFalse();
});

test('no elimina la cuenta si la contraseña es incorrecta', function () {
    $user = User::factory()->create(['password' => Hash::make('password')]);

    Livewire::actingAs($user)
        ->test(DeleteUserForm::class)
        ->set('password', 'contraseña-incorrecta')
        ->call('deleteUser')
        ->assertHasErrors(['password']);

    expect(User::find($user->id))->not->toBeNull();
});
