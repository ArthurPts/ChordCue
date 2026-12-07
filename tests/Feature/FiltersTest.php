<?php

use App\Models\Artist;
use App\Models\Category;
use App\Models\Song;
use App\Models\User;

test('test all filters across homepage, my-songs, admin users, admin songs', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin', 'username' => 'superboss']);
    $pengguna = User::factory()->create(['role' => 'user', 'username' => 'ordinaryuser']);
    $artis = Artist::firstOrCreate(['name' => 'Kahitna']);
    $kategoriGenre = Category::firstOrCreate(['name' => 'Jazz', 'type' => 'genre']);
    $kategoriMood = Category::firstOrCreate(['name' => 'Santai', 'type' => 'mood']);
    $kategoriLokasi = Category::firstOrCreate(['name' => 'Bandung', 'type' => 'location']);

    $lagu = Song::create([
        'user_id' => $pengguna->id,
        'title' => 'Cantik',
        'artist_id' => $artis->id,
        'bpm' => 95,
        'time_signature_numerator' => 4,
        'time_signature_denominator' => 4,
        'visibility' => 'public',
    ]);
    $lagu->categories()->sync([$kategoriGenre->id, $kategoriMood->id, $kategoriLokasi->id]);

    // 1. Homepage filters
    $responsBerandaCari = $this->get('/?q=Cantik');
    $responsBerandaCari->assertStatus(200)->assertSee('Cantik');

    $responsBerandaArtis = $this->get('/?artist_id=' . $artis->id);
    $responsBerandaArtis->assertStatus(200)->assertSee('Cantik');

    $responsBerandaGenre = $this->get('/?genre=' . $kategoriGenre->id);
    $responsBerandaGenre->assertStatus(200)->assertSee('Cantik');

    $responsBerandaMood = $this->get('/?mood=' . $kategoriMood->id);
    $responsBerandaMood->assertStatus(200)->assertSee('Cantik');

    $responsBerandaLokasi = $this->get('/?location=' . $kategoriLokasi->id);
    $responsBerandaLokasi->assertStatus(200)->assertSee('Cantik');

    // 2. My Songs filters
    $responsLaguSayaCari = $this->actingAs($pengguna)->get('/my/songs?q=Cantik');
    $responsLaguSayaCari->assertStatus(200)->assertSee('Cantik');

    $responsLaguSayaPublik = $this->actingAs($pengguna)->get('/my/songs?visibility=public');
    $responsLaguSayaPublik->assertStatus(200)->assertSee('Cantik');

    // 3. Admin Users filters
    $responsPenggunaCari = $this->actingAs($penggunaAdmin)->get('/admin/users?q=ordinaryuser');
    $responsPenggunaCari->assertStatus(200);
    expect($responsPenggunaCari->viewData('daftarPengguna')->pluck('username'))->toContain('ordinaryuser');

    $responsPenggunaRole = $this->actingAs($penggunaAdmin)->get('/admin/users?role=member');
    $responsPenggunaRole->assertStatus(200);
    expect($responsPenggunaRole->viewData('daftarPengguna')->pluck('username'))->toContain('ordinaryuser');

    // 4. Admin Songs filters
    $responsKelolaLaguCari = $this->actingAs($penggunaAdmin)->get('/admin/songs?q=Cantik');
    $responsKelolaLaguCari->assertStatus(200)->assertSee('Cantik');

    $responsKelolaLaguPemilik = $this->actingAs($penggunaAdmin)->get('/admin/songs?owner=ordinaryuser');
    $responsKelolaLaguPemilik->assertStatus(200)->assertSee('Cantik');

    $responsKelolaLaguVisibilitas = $this->actingAs($penggunaAdmin)->get('/admin/songs?visibility=public');
    $responsKelolaLaguVisibilitas->assertStatus(200)->assertSee('Cantik');
});

