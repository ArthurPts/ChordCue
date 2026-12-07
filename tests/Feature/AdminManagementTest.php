<?php

use App\Models\Artist;
use App\Models\Song;
use App\Models\User;

test('admin can view user management table with statistics and user rows', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin', 'username' => 'superadmin']);
    $penggunaMember = User::factory()->create(['role' => 'user', 'username' => 'musician01']);

    $respons = $this->actingAs($penggunaAdmin)->get('/admin/users');

    $respons->assertStatus(200);
    $respons->assertSee('Total User');
    $respons->assertSee('Admin');
    $respons->assertSee('musician01');
    $respons->assertSee('Member');
});

test('admin can filter users by search query and role', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin', 'username' => 'adminboss']);
    $penggunaMember = User::factory()->create(['role' => 'user', 'username' => 'rockstar']);

    $responsPencarian = $this->actingAs($penggunaAdmin)->get('/admin/users?q=rockstar');
    $responsPencarian->assertStatus(200);
    $penggunaHasilCari = $responsPencarian->viewData('daftarPengguna');
    expect($penggunaHasilCari->pluck('username'))->toContain('rockstar')
        ->not->toContain('adminboss');

    $responsRole = $this->actingAs($penggunaAdmin)->get('/admin/users?role=member');
    $responsRole->assertStatus(200);
    $penggunaHasilRole = $responsRole->viewData('daftarPengguna');
    expect($penggunaHasilRole->pluck('username'))->toContain('rockstar')
        ->not->toContain('adminboss');
});

test('admin can delete a user and cannot delete self', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);
    $penggunaTarget = User::factory()->create(['role' => 'user']);

    // Admin cannot delete self
    $responsDiriSendiri = $this->actingAs($penggunaAdmin)->delete("/admin/users/{$penggunaAdmin->id}");
    $responsDiriSendiri->assertSessionHas('error');
    $this->assertDatabaseHas('users', ['id' => $penggunaAdmin->id]);

    // Admin can delete target user
    $responsHapusPengguna = $this->actingAs($penggunaAdmin)->delete("/admin/users/{$penggunaTarget->id}");
    $responsHapusPengguna->assertRedirect();
    $this->assertDatabaseMissing('users', ['id' => $penggunaTarget->id]);
});

test('admin can view song management table with stats and action buttons', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);
    $artis = Artist::firstOrCreate(['name' => 'Dewa 19']);

    $lagu = Song::create([
        'user_id' => $penggunaAdmin->id,
        'title' => 'Kangen',
        'artist_id' => $artis->id,
        'bpm' => 110,
        'time_signature_numerator' => 4,
        'time_signature_denominator' => 4,
        'visibility' => 'public',
    ]);

    $respons = $this->actingAs($penggunaAdmin)->get('/admin/songs');

    $respons->assertStatus(200);
    $respons->assertSee('Kelola Lagu');
    $respons->assertSee('Total Lagu');
    $respons->assertSee('Public');
    $respons->assertSee('Private');
    $respons->assertSee('Kangen');
    $respons->assertSee('Dewa 19');
    $respons->assertSee(route('songs.show', $lagu));
    $respons->assertSee(route('songs.editor.simple', $lagu));
    $respons->assertSee('Putar');
    $respons->assertSee('Edit');
    $respons->assertSee('Hapus');
});

test('admin can update another user role and song_limit via PATCH /admin/users/{user}', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);
    $penggunaMember = User::factory()->create(['role' => 'user', 'song_limit' => 5]);

    $respons = $this->actingAs($penggunaAdmin)->patch("/admin/users/{$penggunaMember->id}", [
        'role' => 'admin',
        'song_limit' => 25,
    ]);

    $respons->assertRedirect();
    $respons->assertSessionHas('status');

    $memberSegar = $penggunaMember->fresh();
    expect($memberSegar->role)->toBe('admin');
    expect((int) $memberSegar->song_limit)->toBe(25);
});

test('admin cannot downgrade their own role and regular user cannot update users', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin', 'song_limit' => 10]);
    $penggunaMember = User::factory()->create(['role' => 'user', 'song_limit' => 5]);

    $responsUbahSendiri = $this->actingAs($penggunaAdmin)->patch("/admin/users/{$penggunaAdmin->id}", [
        'role' => 'user',
        'song_limit' => 10,
    ]);
    $responsUbahSendiri->assertSessionHas('error');
    expect($penggunaAdmin->fresh()->role)->toBe('admin');

    $responsDitolak = $this->actingAs($penggunaMember)->patch("/admin/users/{$penggunaMember->id}", [
        'role' => 'admin',
        'song_limit' => 99,
    ]);
    $responsDitolak->assertStatus(403);
    expect($penggunaMember->fresh()->role)->toBe('user');
    expect((int) $penggunaMember->fresh()->song_limit)->toBe(5);

    // Validasi batas atas TINYINT UNSIGNED (maks 255)
    $responsMelebihiBatas = $this->actingAs($penggunaAdmin)->patch("/admin/users/{$penggunaMember->id}", [
        'role' => 'user',
        'song_limit' => 300,
    ]);
    $responsMelebihiBatas->assertSessionHasErrors(['song_limit']);
});
