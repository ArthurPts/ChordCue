<?php

use App\Models\Artist;
use App\Models\Category;
use App\Models\Song;
use App\Models\User;

test('tamu (guest) diarahkan ke login saat mengakses endpoint kelola kategori', function () {
    $kategori = Category::create(['name' => 'Pop Uji', 'type' => 'genre']);

    $this->get('/admin/categories')->assertRedirect('/login');
    $this->post('/admin/categories', ['name' => 'Jazz Uji', 'type' => 'genre'])->assertRedirect('/login');
    $this->put("/admin/categories/{$kategori->id}", ['name' => 'Pop Baru', 'type' => 'genre'])->assertRedirect('/login');
    $this->delete("/admin/categories/{$kategori->id}")->assertRedirect('/login');
});

test('pengguna non-admin ditolak (403) pada seluruh endpoint kelola kategori', function () {
    $pengguna = User::factory()->create(['role' => 'user']);
    $kategori = Category::create(['name' => 'Rock Uji', 'type' => 'genre']);

    $this->actingAs($pengguna)->get('/admin/categories')->assertForbidden();
    $this->actingAs($pengguna)->post('/admin/categories', ['name' => 'Jazz Uji', 'type' => 'genre'])->assertForbidden();
    $this->actingAs($pengguna)->put("/admin/categories/{$kategori->id}", ['name' => 'Rock Baru', 'type' => 'genre'])->assertForbidden();
    $this->actingAs($pengguna)->delete("/admin/categories/{$kategori->id}")->assertForbidden();

    $this->assertDatabaseHas('categories', ['id' => $kategori->id, 'name' => 'Rock Uji']);
});

test('halaman kelola kategori mengganti data dan label sesuai tipe aktif tanpa mencampur tipe lain', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);

    Category::create(['name' => 'Synthpop', 'type' => 'genre']);
    Category::create(['name' => 'Nostalgia', 'type' => 'mood']);
    Category::create(['name' => 'Nusantara', 'type' => 'location']);

    // Default (Genre)
    $responsGenre = $this->actingAs($penggunaAdmin)->get('/admin/categories');
    $responsGenre->assertOk()
        ->assertSee('Kelola Kategori')
        ->assertSee('Tambah Genre')
        ->assertSee('Nama Genre')
        ->assertSee('Cari nama genre...')
        ->assertSee('Synthpop')
        ->assertDontSee('Nostalgia')
        ->assertDontSee('Nusantara');

    // Mood
    $responsMood = $this->actingAs($penggunaAdmin)->get('/admin/categories?type=mood');
    $responsMood->assertOk()
        ->assertSee('Tambah Mood')
        ->assertSee('Nama Mood')
        ->assertSee('Cari nama mood...')
        ->assertSee('Nostalgia')
        ->assertDontSee('Synthpop')
        ->assertDontSee('Nusantara');

    // Lokasi
    $responsLokasi = $this->actingAs($penggunaAdmin)->get('/admin/categories?type=location');
    $responsLokasi->assertOk()
        ->assertSee('Tambah Lokasi')
        ->assertSee('Nama Lokasi')
        ->assertSee('Cari nama lokasi...')
        ->assertSee('Nusantara')
        ->assertDontSee('Synthpop')
        ->assertDontSee('Nostalgia');

    // Tipe tidak valid fallback aman ke genre
    $responsTakValid = $this->actingAs($penggunaAdmin)->get('/admin/categories?type=tidak-ada');
    $responsTakValid->assertOk()
        ->assertSee('Tambah Genre')
        ->assertSee('Synthpop')
        ->assertDontSee('Nostalgia');
});

test('admin dapat melakukan CRUD lengkap untuk tipe genre, mood, dan lokasi', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);

    foreach ([
        ['type' => 'genre', 'name' => 'Bossa Nova', 'updated' => 'Bossa Jazz'],
        ['type' => 'mood', 'name' => 'Melankolis', 'updated' => 'Syahdu'],
        ['type' => 'location', 'name' => 'Skandinavia', 'updated' => 'Nordik'],
    ] as $kasusUji) {
        // Create
        $responsTambah = $this->actingAs($penggunaAdmin)->post('/admin/categories', [
            'name' => '  ' . $kasusUji['name'] . '  ',
            'type' => $kasusUji['type'],
        ]);
        $responsTambah->assertRedirect(route('admin.categories.index', ['type' => $kasusUji['type']]))
            ->assertSessionHas('status');

        $kategori = Category::where('name', $kasusUji['name'])->first();
        expect($kategori)->not->toBeNull();
        expect($kategori->type)->toBe($kasusUji['type']);

        // Update
        $responsPerbarui = $this->actingAs($penggunaAdmin)->put("/admin/categories/{$kategori->id}", [
            'name' => $kasusUji['updated'],
            'type' => $kasusUji['type'],
        ]);
        $responsPerbarui->assertRedirect(route('admin.categories.index', ['type' => $kasusUji['type']]))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('categories', [
            'id'   => $kategori->id,
            'name' => $kasusUji['updated'],
            'type' => $kasusUji['type'],
        ]);

        // Delete
        $responsHapus = $this->actingAs($penggunaAdmin)->delete("/admin/categories/{$kategori->id}");
        $responsHapus->assertRedirect(route('admin.categories.index', ['type' => $kasusUji['type']]))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('categories', ['id' => $kategori->id]);
    }
});

test('validasi menolak kategori kosong, duplikat lintas tipe, dan tipe tidak valid', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);
    Category::create(['name' => 'Akustik Unik', 'type' => 'genre']);

    // Kosong
    $this->actingAs($penggunaAdmin)->post('/admin/categories', [
        'name' => '   ',
        'type' => 'genre',
    ])->assertSessionHasErrors(['name']);

    // Duplikat lintas tipe (karena categories.name unique di schema)
    $this->actingAs($penggunaAdmin)->post('/admin/categories', [
        'name' => 'Akustik Unik',
        'type' => 'mood',
    ])->assertSessionHasErrors(['name']);

    // Tipe tidak valid
    $this->actingAs($penggunaAdmin)->post('/admin/categories', [
        'name' => 'Kategori Baru',
        'type' => 'invalid_type',
    ])->assertSessionHasErrors(['type']);
});

test('menghapus kategori melepasnya dari lagu terkait tanpa menghapus lagu dan tetap menjaga filter katalog', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);
    $artis = Artist::create(['name' => 'Artis Tes Kategori']);
    $kategori = Category::create(['name' => 'Folk Uji', 'type' => 'genre']);

    $lagu = Song::create([
        'user_id'                    => $penggunaAdmin->id,
        'title'                      => 'Lagu Ber-Kategori',
        'artist_id'                  => $artis->id,
        'bpm'                        => 90,
        'time_signature_numerator'   => 4,
        'time_signature_denominator' => 4,
        'visibility'                 => 'public',
    ]);
    $lagu->categories()->attach($kategori->id);

    // Filter homepage mengenali kategori sebelum dihapus
    $this->get('/?genre=' . $kategori->id)->assertOk()->assertSee('Lagu Ber-Kategori');

    // Hapus kategori
    $this->actingAs($penggunaAdmin)->delete("/admin/categories/{$kategori->id}")
        ->assertRedirect(route('admin.categories.index', ['type' => 'genre']))
        ->assertSessionHas('status');

    // Kategori hilang, pivot hilang, lagu tetap utuh
    $this->assertDatabaseMissing('categories', ['id' => $kategori->id]);
    $this->assertDatabaseMissing('category_song', ['category_id' => $kategori->id, 'song_id' => $lagu->id]);
    $this->assertDatabaseHas('songs', ['id' => $lagu->id, 'title' => 'Lagu Ber-Kategori']);
});

test('pencarian, paginasi, dan empty state pada halaman kelola kategori bekerja dengan benar', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);

    // Empty state saat belum ada data pada tipe location
    $this->actingAs($penggunaAdmin)->get('/admin/categories?type=location')
        ->assertOk()
        ->assertSee('Belum ada Lokasi');

    // Buat 12 genre untuk uji paginasi (10 per halaman) & pencarian
    for ($indeks = 1; $indeks <= 12; $indeks++) {
        Category::create(['name' => sprintf('Genre Uji %02d', $indeks), 'type' => 'genre']);
    }

    $halaman1 = $this->actingAs($penggunaAdmin)->get('/admin/categories?type=genre');
    $halaman1->assertOk();
    expect($halaman1->viewData('daftarKategori')->count())->toBe(10);

    $halaman2 = $this->actingAs($penggunaAdmin)->get('/admin/categories?type=genre&page=2');
    $halaman2->assertOk();
    expect($halaman2->viewData('daftarKategori')->count())->toBe(2);

    // Pencarian yang cocok
    $responsCariCocok = $this->actingAs($penggunaAdmin)->get('/admin/categories?type=genre&q=Uji%2012');
    $responsCariCocok->assertOk()->assertSee('Genre Uji 12')->assertDontSee('Genre Uji 01');

    // Pencarian kosong
    $responsCariKosong = $this->actingAs($penggunaAdmin)->get('/admin/categories?type=genre&q=TidakAdaSamaSekali');
    $responsCariKosong->assertOk()->assertSee('Genre tidak ditemukan');
});

test('navigasi admin menampilkan tautan kelola kategori dan kelola artis hanya untuk admin', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);
    $penggunaMember = User::factory()->create(['role' => 'user']);

    $this->get('/')->assertOk()->assertDontSee('Kelola Kategori')->assertDontSee('Kelola Artis');

    $this->actingAs($penggunaMember)->get('/')->assertOk()
        ->assertDontSee('Kelola Kategori')
        ->assertDontSee('Kelola Artis');

    $this->actingAs($penggunaAdmin)->get('/admin/categories')->assertOk()
        ->assertSee('Kelola Kategori')
        ->assertSee('Kelola Artis');
});
