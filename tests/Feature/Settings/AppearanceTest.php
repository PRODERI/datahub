<?php

use App\Models\User;

test('la pagina de apariencia se renderiza para un usuario autenticado', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('appearance.edit'))
        ->assertOk();
});

test('un usuario no autenticado es redirigido al login', function () {
    $this->get(route('appearance.edit'))->assertRedirect(route('login'));
});
