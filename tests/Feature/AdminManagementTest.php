<?php

use App\Models\Artist;
use App\Models\Song;
use App\Models\User;

test('admin can view user management table with statistics and user rows', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'superadmin']);
    $member = User::factory()->create(['role' => 'user', 'username' => 'musician01']);

    $response = $this->actingAs($admin)->get('/admin/users');

    $response->assertStatus(200);
    $response->assertSee('Total User');
    $response->assertSee('Admin');
    $response->assertSee('musician01');
    $response->assertSee('Member');
});

test('admin can filter users by search query and role', function () {
    $admin = User::factory()->create(['role' => 'admin', 'username' => 'adminboss']);
    $member = User::factory()->create(['role' => 'user', 'username' => 'rockstar']);

    $responseSearch = $this->actingAs($admin)->get('/admin/users?q=rockstar');
    $responseSearch->assertStatus(200);
    $usersInSearch = $responseSearch->viewData('daftarPengguna');
    expect($usersInSearch->pluck('username'))->toContain('rockstar')
        ->not->toContain('adminboss');

    $responseRole = $this->actingAs($admin)->get('/admin/users?role=member');
    $responseRole->assertStatus(200);
    $usersInRole = $responseRole->viewData('daftarPengguna');
    expect($usersInRole->pluck('username'))->toContain('rockstar')
        ->not->toContain('adminboss');
});

test('admin can delete a user and cannot delete self', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $targetUser = User::factory()->create(['role' => 'user']);

    // Admin cannot delete self
    $responseSelf = $this->actingAs($admin)->delete("/admin/users/{$admin->id}");
    $responseSelf->assertSessionHas('error');
    $this->assertDatabaseHas('users', ['id' => $admin->id]);

    // Admin can delete target user
    $responseDelete = $this->actingAs($admin)->delete("/admin/users/{$targetUser->id}");
    $responseDelete->assertRedirect();
    $this->assertDatabaseMissing('users', ['id' => $targetUser->id]);
});

test('admin can view song management table with stats and action buttons', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $artist = Artist::firstOrCreate(['name' => 'Dewa 19']);

    $song = Song::create([
        'user_id' => $admin->id,
        'title' => 'Kangen',
        'artist_id' => $artist->id,
        'bpm' => 110,
        'time_signature_numerator' => 4,
        'time_signature_denominator' => 4,
        'visibility' => 'public',
    ]);

    $response = $this->actingAs($admin)->get('/admin/songs');

    $response->assertStatus(200);
    $response->assertSee('Kelola Lagu');
    $response->assertSee('Total Lagu');
    $response->assertSee('Public');
    $response->assertSee('Private');
    $response->assertSee('Kangen');
    $response->assertSee('Dewa 19');
    $response->assertSee(route('songs.show', $song));
    $response->assertSee(route('songs.editor.simple', $song));
    $response->assertSee('Putar');
    $response->assertSee('Edit');
    $response->assertSee('Hapus');
});

test('admin can update another user role and song_limit via PATCH /admin/users/{user}', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $member = User::factory()->create(['role' => 'user', 'song_limit' => 5]);

    $response = $this->actingAs($admin)->patch("/admin/users/{$member->id}", [
        'role' => 'admin',
        'song_limit' => 25,
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('status');

    $freshMember = $member->fresh();
    expect($freshMember->role)->toBe('admin');
    expect((int) $freshMember->song_limit)->toBe(25);
});

test('admin cannot downgrade their own role and regular user cannot update users', function () {
    $admin = User::factory()->create(['role' => 'admin', 'song_limit' => 10]);
    $member = User::factory()->create(['role' => 'user', 'song_limit' => 5]);

    $selfResponse = $this->actingAs($admin)->patch("/admin/users/{$admin->id}", [
        'role' => 'user',
        'song_limit' => 10,
    ]);
    $selfResponse->assertSessionHas('error');
    expect($admin->fresh()->role)->toBe('admin');

    $forbiddenResponse = $this->actingAs($member)->patch("/admin/users/{$member->id}", [
        'role' => 'admin',
        'song_limit' => 99,
    ]);
    $forbiddenResponse->assertStatus(403);
    expect($member->fresh()->role)->toBe('user');
    expect((int) $member->fresh()->song_limit)->toBe(5);

    // Validasi batas atas TINYINT UNSIGNED (maks 255)
    $overLimitResponse = $this->actingAs($admin)->patch("/admin/users/{$member->id}", [
        'role' => 'user',
        'song_limit' => 300,
    ]);
    $overLimitResponse->assertSessionHasErrors(['song_limit']);
});
