<?php

test('la raiz redirige al login', function () {
    $response = $this->get(route('home'));

    $response->assertRedirect('/login');
});
