<?php

use App\Models\User;

test('profile page is displayed', function () {
    $pengguna = User::factory()->create();

    $respons = $this
        ->actingAs($pengguna)
        ->get('/profile');

    $respons->assertOk();
});

test('profile information can be updated', function () {
    $pengguna = User::factory()->create();

    $respons = $this
        ->actingAs($pengguna)
        ->patch('/profile', [
            'username' => 'newusername',
            'email' => 'test@example.com',
        ]);

    $respons
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $pengguna->refresh();

    $this->assertSame('newusername', $pengguna->username);
    $this->assertSame('test@example.com', $pengguna->email);
});

test('user can delete their account', function () {
    $pengguna = User::factory()->create();

    $respons = $this
        ->actingAs($pengguna)
        ->delete('/profile', [
            'password' => 'password',
        ]);

    $respons
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertNull($pengguna->fresh());
});

test('correct password must be provided to delete account', function () {
    $pengguna = User::factory()->create();

    $respons = $this
        ->actingAs($pengguna)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'wrong-password',
        ]);

    $respons
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect('/profile');

    $this->assertNotNull($pengguna->fresh());
});
