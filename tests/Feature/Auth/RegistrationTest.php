<?php

test('registration screen can be rendered', function () {
    $respons = $this->get('/register');

    $respons->assertStatus(200);
});

test('new users can register', function () {
    $respons = $this->post('/register', [
        'username' => 'testuser',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $respons->assertRedirect(route('home', absolute: false));
});
