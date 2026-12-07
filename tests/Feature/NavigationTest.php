<?php

use App\Models\User;

test('chords library page can be rendered', function () {
    $respons = $this->get('/chords');

    $respons->assertStatus(200);
});

test('my songs requires authentication', function () {
    $respons = $this->get('/my/songs');

    $respons->assertRedirect('/login');
});

test('my songs can be rendered for authenticated user', function () {
    $pengguna = User::factory()->create();

    $respons = $this->actingAs($pengguna)->get('/my/songs');

    $respons->assertStatus(200);
});

test('regular users cannot access admin area', function () {
    $pengguna = User::factory()->create(['role' => 'user']);

    $respons = $this->actingAs($pengguna)->get('/admin/users');
    $respons->assertStatus(403);

    $respons = $this->actingAs($pengguna)->get('/admin/songs');
    $respons->assertStatus(403);
});

test('admin can access admin area', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);

    $respons = $this->actingAs($penggunaAdmin)->get('/admin/users');
    $respons->assertStatus(200);

    $respons = $this->actingAs($penggunaAdmin)->get('/admin/songs');
    $respons->assertStatus(200);
});

