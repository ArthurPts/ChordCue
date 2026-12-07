<?php

use App\Models\Artist;
use App\Models\Song;
use App\Models\User;

test('tamu (guest) diarahkan ke login saat mengakses endpoint kelola artis', function () {
    $artis = Artist::create(['name' => 'Artis Tamu']);

    $this->get('/admin/artists')->assertRedirect('/login');
    $this->post('/admin/artists', ['name' => 'Artis Baru'])->assertRedirect('/login');
    $this->put("/admin/artists/{$artis->id}", ['name' => 'Artis Ubah'])->assertRedirect('/login');
    $this->delete("/admin/artists/{$artis->id}")->assertRedirect('/login');
});

test('pengguna non-admin ditolak (403) pada seluruh endpoint kelola artis', function () {
    $pengguna = User::factory()->create(['role' => 'user']);
    $artis = Artist::create(['name' => 'Artis Member']);

    $this->actingAs($pengguna)->get('/admin/artists')->assertForbidden();
    $this->actingAs($pengguna)->post('/admin/artists', ['name' => 'Artis Baru'])->assertForbidden();
    $this->actingAs($pengguna)->put("/admin/artists/{$artis->id}", ['name' => 'Artis Ubah'])->assertForbidden();
    $this->actingAs($pengguna)->delete("/admin/artists/{$artis->id}")->assertForbidden();

    $this->assertDatabaseHas('artists', ['id' => $artis->id, 'name' => 'Artis Member']);
});

test('admin dapat melihat daftar artis, menambah, mengubah, dan menghapus artis yang belum dipakai', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);

    // Create
    $this->actingAs($penggunaAdmin)->post('/admin/artists', ['name' => '  Efek Rumah Kaca  '])
        ->assertRedirect(route('admin.artists.index'))
        ->assertSessionHas('status');

    $artis = Artist::where('name', 'Efek Rumah Kaca')->first();
    expect($artis)->not->toBeNull();

    // Index menampilkan artis dan statistik
    $this->actingAs($penggunaAdmin)->get('/admin/artists')
        ->assertOk()
        ->assertSee('Kelola Artis')
        ->assertSee('Total Artis')
        ->assertSee('Efek Rumah Kaca')
        ->assertSee('Belum Dipakai');

    // Update
    $this->actingAs($penggunaAdmin)->put("/admin/artists/{$artis->id}", ['name' => 'ERK Band'])
        ->assertRedirect(route('admin.artists.index'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('artists', ['id' => $artis->id, 'name' => 'ERK Band']);

    // Delete artis yang tidak dipakai lagu
    $this->actingAs($penggunaAdmin)->delete("/admin/artists/{$artis->id}")
        ->assertRedirect(route('admin.artists.index'))
        ->assertSessionHas('status');

    $this->assertDatabaseMissing('artists', ['id' => $artis->id]);
});

test('artis yang masih digunakan pada lagu tidak dapat dihapus dan pembaruan namanya tercermin di lagu', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);
    $artis = Artist::create(['name' => 'Band Lama']);

    $lagu = Song::create([
        'user_id'                    => $penggunaAdmin->id,
        'title'                      => 'Lagu Relasi Artis',
        'artist_id'                  => $artis->id,
        'bpm'                        => 100,
        'time_signature_numerator'   => 4,
        'time_signature_denominator' => 4,
        'visibility'                 => 'public',
    ]);

    // Coba hapus artis yang masih terpakai => ditolak dengan flash error
    $this->actingAs($penggunaAdmin)->delete("/admin/artists/{$artis->id}")
        ->assertRedirect(route('admin.artists.index'))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('artists', ['id' => $artis->id]);
    $this->assertDatabaseHas('songs', ['id' => $lagu->id, 'artist_id' => $artis->id]);

    // Ubah nama artis => langsung tercermin di halaman katalog & player
    $this->actingAs($penggunaAdmin)->put("/admin/artists/{$artis->id}", ['name' => 'Band Baru Terbarui'])
        ->assertRedirect(route('admin.artists.index'))
        ->assertSessionHas('status');

    $this->get('/')->assertOk()->assertSee('Band Baru Terbarui');
    $this->get(route('songs.show', $lagu))->assertOk()->assertSee('Band Baru Terbarui');
});

test('validasi menolak nama artis kosong, terlalu panjang, atau duplikat', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);
    Artist::create(['name' => 'Artis Unik']);

    $this->actingAs($penggunaAdmin)->post('/admin/artists', ['name' => '   '])
        ->assertSessionHasErrors(['name']);

    $this->actingAs($penggunaAdmin)->post('/admin/artists', ['name' => str_repeat('a', 121)])
        ->assertSessionHasErrors(['name']);

    $this->actingAs($penggunaAdmin)->post('/admin/artists', ['name' => 'Artis Unik'])
        ->assertSessionHasErrors(['name']);
});

test('pencarian, paginasi, dan empty state pada halaman kelola artis bekerja dengan benar', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);

    // Empty state saat belum ada artis sama sekali
    $this->actingAs($penggunaAdmin)->get('/admin/artists')
        ->assertOk()
        ->assertSee('Belum ada Artis');

    // Buat 12 artis untuk uji paginasi (10 per halaman) & pencarian
    for ($indeks = 1; $indeks <= 12; $indeks++) {
        Artist::create(['name' => sprintf('Artis Uji %02d', $indeks)]);
    }

    $halaman1 = $this->actingAs($penggunaAdmin)->get('/admin/artists');
    $halaman1->assertOk();
    expect($halaman1->viewData('daftarArtis')->count())->toBe(10);

    $halaman2 = $this->actingAs($penggunaAdmin)->get('/admin/artists?page=2');
    $halaman2->assertOk();
    expect($halaman2->viewData('daftarArtis')->count())->toBe(2);

    // Pencarian cocok
    $this->actingAs($penggunaAdmin)->get('/admin/artists?q=Uji%2011')
        ->assertOk()
        ->assertSee('Artis Uji 11')
        ->assertDontSee('Artis Uji 01');

    // Pencarian kosong
    $this->actingAs($penggunaAdmin)->get('/admin/artists?q=TidakAdaArtisIni')
        ->assertOk()
        ->assertSee('Artis tidak ditemukan');
});
