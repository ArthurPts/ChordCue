<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

test('reset password link screen can be rendered', function () {
    $respons = $this->get('/forgot-password');

    $respons->assertStatus(200);
});

test('reset password link can be requested', function () {
    Notification::fake();

    $pengguna = User::factory()->create();

    $this->post('/forgot-password', ['email' => $pengguna->email]);

    Notification::assertSentTo($pengguna, ResetPassword::class);
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $pengguna = User::factory()->create();

    $this->post('/forgot-password', ['email' => $pengguna->email]);

    Notification::assertSentTo($pengguna, ResetPassword::class, function ($notifikasi) {
        $respons = $this->get('/reset-password/'.$notifikasi->token);

        $respons->assertStatus(200);

        return true;
    });
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $pengguna = User::factory()->create();

    $this->post('/forgot-password', ['email' => $pengguna->email]);

    Notification::assertSentTo($pengguna, ResetPassword::class, function ($notifikasi) use ($pengguna) {
        $respons = $this->post('/reset-password', [
            'token' => $notifikasi->token,
            'email' => $pengguna->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $respons
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });
});
