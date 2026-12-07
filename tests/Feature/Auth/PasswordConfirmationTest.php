<?php

use App\Models\User;

test('confirm password screen can be rendered', function () {
    $pengguna = User::factory()->create();

    $respons = $this->actingAs($pengguna)->get('/confirm-password');

    $respons->assertStatus(200);
});

test('password can be confirmed', function () {
    $pengguna = User::factory()->create();

    $respons = $this->actingAs($pengguna)->post('/confirm-password', [
        'password' => 'password',
    ]);

    $respons->assertRedirect();
    $respons->assertSessionHasNoErrors();
});

test('password is not confirmed with invalid password', function () {
    $pengguna = User::factory()->create();

    $respons = $this->actingAs($pengguna)->post('/confirm-password', [
        'password' => 'wrong-password',
    ]);

    $respons->assertSessionHasErrors();
});
