<?php

use App\Livewire\Actions\Logout;
use App\Models\User;

test('la acción invocable cierra la sesión del usuario autenticado', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    expect(auth()->check())->toBeTrue();

    app(Logout::class)();

    expect(auth()->check())->toBeFalse();
});
