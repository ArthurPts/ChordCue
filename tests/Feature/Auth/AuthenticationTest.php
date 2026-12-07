<?php

use App\Models\User;

test('login screen can be rendered', function () {
    $respons = $this->get('/login');

    $respons->assertStatus(200);
});

test('users can authenticate using the login screen', function () {
    $pengguna = User::factory()->create();

    $respons = $this->post('/login', [
        'email' => $pengguna->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $respons->assertRedirect(route('home', absolute: false));
});

test('users can not authenticate with invalid password', function () {
    $pengguna = User::factory()->create();

    $this->post('/login', [
        'email' => $pengguna->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $pengguna = User::factory()->create();

    $respons = $this->actingAs($pengguna)->post('/logout');

    $this->assertGuest();
    $respons->assertRedirect('/');
});
