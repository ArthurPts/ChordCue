<?php

use App\Models\Artist;
use App\Models\Song;
use App\Models\User;

test('user with no songs sees empty placeholder on my songs page', function () {
    $pengguna = User::factory()->create();

    $respons = $this->actingAs($pengguna)->get('/my/songs');

    $respons->assertStatus(200);
    $respons->assertSee('Anda Belum Memiliki Lagu Pribadi.');
    $respons->assertSee('Ayo buat lagu pertamamu.');
    $respons->assertSee('Buat Lagu');
    $respons->assertDontSee('Judul Lagu Contoh');
});

test('user only sees their own songs on my songs page', function () {
    $penggunaA = User::factory()->create();
    $penggunaB = User::factory()->create();
    $artis = Artist::firstOrCreate(['name' => 'Artist Test']);

    $laguA = Song::create([
        'user_id' => $penggunaA->id,
        'title' => 'Lagu Milik User A',
        'artist_id' => $artis->id,
        'bpm' => 120,
        'time_signature_numerator' => 4,
        'time_signature_denominator' => 4,
        'visibility' => 'public',
    ]);

    $laguB = Song::create([
        'user_id' => $penggunaB->id,
        'title' => 'Lagu Milik User B',
        'artist_id' => $artis->id,
        'bpm' => 120,
        'time_signature_numerator' => 4,
        'time_signature_denominator' => 4,
        'visibility' => 'public',
    ]);

    $respons = $this->actingAs($penggunaA)->get('/my/songs');

    $respons->assertStatus(200);
    $respons->assertSee('Lagu Milik User A');
    $respons->assertDontSee('Lagu Milik User B');
});

test('admin on my songs page only sees their own songs', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);
    $pengguna = User::factory()->create(['role' => 'user']);
    $artis = Artist::firstOrCreate(['name' => 'Artist Test']);

    $laguAdmin = Song::create([
        'user_id' => $penggunaAdmin->id,
        'title' => 'Lagu Khusus Admin Sendiri',
        'artist_id' => $artis->id,
        'bpm' => 120,
        'time_signature_numerator' => 4,
        'time_signature_denominator' => 4,
        'visibility' => 'public',
    ]);

    $laguPengguna = Song::create([
        'user_id' => $pengguna->id,
        'title' => 'Lagu Milik User Lain',
        'artist_id' => $artis->id,
        'bpm' => 120,
        'time_signature_numerator' => 4,
        'time_signature_denominator' => 4,
        'visibility' => 'public',
    ]);

    $respons = $this->actingAs($penggunaAdmin)->get('/my/songs');

    $respons->assertStatus(200);
    $respons->assertSee('Lagu Khusus Admin Sendiri');
    $respons->assertDontSee('Lagu Milik User Lain');
});

test('regular user cannot access admin kelola lagu', function () {
    $pengguna = User::factory()->create(['role' => 'user']);

    $respons = $this->actingAs($pengguna)->get('/admin/songs');

    $respons->assertStatus(403);
});

test('admin can access kelola lagu and view both public and private songs from any user', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);
    $pengguna = User::factory()->create(['role' => 'user']);
    $artis = Artist::firstOrCreate(['name' => 'Artist Test']);

    $laguPublik = Song::create([
        'user_id' => $pengguna->id,
        'title' => 'Lagu Publik User',
        'artist_id' => $artis->id,
        'bpm' => 120,
        'time_signature_numerator' => 4,
        'time_signature_denominator' => 4,
        'visibility' => 'public',
    ]);

    $laguPrivat = Song::create([
        'user_id' => $pengguna->id,
        'title' => 'Lagu Privat User',
        'artist_id' => $artis->id,
        'bpm' => 120,
        'time_signature_numerator' => 4,
        'time_signature_denominator' => 4,
        'visibility' => 'private',
    ]);

    $respons = $this->actingAs($penggunaAdmin)->get('/admin/songs');

    $respons->assertStatus(200);
    $respons->assertSee('Kelola Lagu');
    $respons->assertSee('Lagu Publik User');
    $respons->assertSee('Lagu Privat User');
});

test('user can delete their own song', function () {
    $pengguna = User::factory()->create();
    $artis = Artist::firstOrCreate(['name' => 'Artist Test']);

    $lagu = Song::create([
        'user_id' => $pengguna->id,
        'title' => 'Lagu Yang Akan Dihapus',
        'artist_id' => $artis->id,
        'bpm' => 120,
        'time_signature_numerator' => 4,
        'time_signature_denominator' => 4,
        'visibility' => 'public',
    ]);

    $respons = $this->actingAs($pengguna)->delete("/songs/{$lagu->id}");

    $respons->assertRedirect();
    $this->assertDatabaseMissing('songs', ['id' => $lagu->id]);
});

test('user cannot delete someone elses song', function () {
    $penggunaA = User::factory()->create();
    $penggunaB = User::factory()->create();
    $artis = Artist::firstOrCreate(['name' => 'Artist Test']);

    $laguB = Song::create([
        'user_id' => $penggunaB->id,
        'title' => 'Lagu User B Aman',
        'artist_id' => $artis->id,
        'bpm' => 120,
        'time_signature_numerator' => 4,
        'time_signature_denominator' => 4,
        'visibility' => 'public',
    ]);

    $respons = $this->actingAs($penggunaA)->delete("/songs/{$laguB->id}");

    $respons->assertStatus(403);
    $this->assertDatabaseHas('songs', ['id' => $laguB->id]);
});

test('admin can delete any song', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);
    $pengguna = User::factory()->create(['role' => 'user']);
    $artis = Artist::firstOrCreate(['name' => 'Artist Test']);

    $lagu = Song::create([
        'user_id' => $pengguna->id,
        'title' => 'Lagu User Dihapus Admin',
        'artist_id' => $artis->id,
        'bpm' => 120,
        'time_signature_numerator' => 4,
        'time_signature_denominator' => 4,
        'visibility' => 'public',
    ]);

    $respons = $this->actingAs($penggunaAdmin)->delete("/songs/{$lagu->id}");

    $respons->assertRedirect();
    $this->assertDatabaseMissing('songs', ['id' => $lagu->id]);
});

test('user can create a new song through modal submission', function () {
    $pengguna = User::factory()->create(['role' => 'user']);

    $respons = $this->actingAs($pengguna)->post('/songs', [
        'title' => 'Lagu Baru Ciptaan User',
        'artist' => 'Artis Baru',
        'bpm' => 128,
        'time_signature' => '4/4',
        'visibility' => 'public',
    ]);

    $respons->assertRedirect('/my/songs');
    $this->assertDatabaseHas('songs', [
        'user_id' => $pengguna->id,
        'title' => 'Lagu Baru Ciptaan User',
        'bpm' => 128,
        'time_signature_numerator' => 4,
        'time_signature_denominator' => 4,
        'visibility' => 'public',
    ]);
    $this->assertDatabaseHas('artists', [
        'name' => 'Artis Baru',
    ]);
});

test('song creation fails if required fields are missing while artist and default key remain optional', function () {
    $pengguna = User::factory()->create(['role' => 'user']);

    $respons = $this->actingAs($pengguna)->post('/songs', [
        'title' => '',
        'artist' => '',
        'default_key' => '',
    ]);

    $respons->assertSessionHasErrors(['title', 'bpm', 'time_signature', 'visibility']);
    $respons->assertSessionDoesntHaveErrors(['artist', 'default_key']);
});

test('song creation validates bpm boundary values (40 - 240)', function () {
    $pengguna = User::factory()->create(['role' => 'user']);

    // BPM 39 gagal (di bawah batas minimum 40)
    $responsBpmRendah = $this->actingAs($pengguna)->post('/songs', [
        'title' => 'Lagu BPM 39',
        'artist' => 'Artis',
        'bpm' => 39,
        'time_signature' => '4/4',
        'visibility' => 'public',
    ]);
    $responsBpmRendah->assertSessionHasErrors(['bpm']);

    // BPM 241 gagal (di atas batas maksimum 240)
    $responsBpmTinggi = $this->actingAs($pengguna)->post('/songs', [
        'title' => 'Lagu BPM 241',
        'artist' => 'Artis',
        'bpm' => 241,
        'time_signature' => '4/4',
        'visibility' => 'public',
    ]);
    $responsBpmTinggi->assertSessionHasErrors(['bpm']);

    // BPM 40 berhasil (batas minimum)
    $responsBpmMin = $this->actingAs($pengguna)->post('/songs', [
        'title' => 'Lagu BPM 40',
        'artist' => 'Artis',
        'bpm' => 40,
        'time_signature' => '4/4',
        'visibility' => 'public',
    ]);
    $responsBpmMin->assertSessionHasNoErrors();
    $this->assertDatabaseHas('songs', ['title' => 'Lagu BPM 40', 'bpm' => 40]);

    // BPM 240 berhasil (batas maksimum)
    $responsBpmMaks = $this->actingAs($pengguna)->post('/songs', [
        'title' => 'Lagu BPM 240',
        'artist' => 'Artis',
        'bpm' => 240,
        'time_signature' => '4/4',
        'visibility' => 'public',
    ]);
    $responsBpmMaks->assertSessionHasNoErrors();
    $this->assertDatabaseHas('songs', ['title' => 'Lagu BPM 240', 'bpm' => 240]);
});

test('song creation validates allowed time signatures (4/4, 3/4, 2/4, 6/8) and rejects removed 12/8', function () {
    $pengguna = User::factory()->create(['role' => 'user']);

    // 12/8 ditolak
    $responsBirama128 = $this->actingAs($pengguna)->post('/songs', [
        'title' => 'Lagu 12/8',
        'artist' => 'Artis',
        'bpm' => 120,
        'time_signature' => '12/8',
        'visibility' => 'public',
    ]);
    $responsBirama128->assertSessionHasErrors(['time_signature']);

    // Nilai valid diterima
    foreach (['4/4', '3/4', '2/4', '6/8'] as $tandaBirama) {
        $respons = $this->actingAs($pengguna)->post('/songs', [
            'title' => "Lagu Birama {$tandaBirama}",
            'artist' => 'Artis',
            'bpm' => 120,
            'time_signature' => $tandaBirama,
            'visibility' => 'public',
        ]);
        $respons->assertSessionHasNoErrors();
        [$pembilang, $penyebut] = explode('/', $tandaBirama);
        $this->assertDatabaseHas('songs', [
            'title' => "Lagu Birama {$tandaBirama}",
            'time_signature_numerator' => (int) $pembilang,
            'time_signature_denominator' => (int) $penyebut,
        ]);
    }
});

test('user cannot exceed song quota limit', function () {
    $pengguna = User::factory()->create(['role' => 'user', 'song_limit' => 1]);
    $artis = Artist::firstOrCreate(['name' => 'Artis Kuota']);

    // Buat 1 lagu sehingga kuota (1) penuh
    Song::create([
        'user_id' => $pengguna->id,
        'title' => 'Lagu Pertama',
        'artist_id' => $artis->id,
        'bpm' => 120,
        'time_signature_numerator' => 4,
        'time_signature_denominator' => 4,
        'visibility' => 'public',
    ]);

    // Coba buat lagu kedua
    $respons = $this->actingAs($pengguna)->post('/songs', [
        'title' => 'Lagu Kedua Melebihi Kuota',
        'artist' => 'Artis Kuota',
        'bpm' => 120,
        'time_signature' => '4/4',
        'visibility' => 'public',
    ]);

    $respons->assertSessionHas('error');
    $this->assertDatabaseMissing('songs', [
        'title' => 'Lagu Kedua Melebihi Kuota',
    ]);
});

test('admin can create songs without quota limit', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin', 'song_limit' => 1]);
    $artis = Artist::firstOrCreate(['name' => 'Artis Admin']);

    Song::create([
        'user_id' => $penggunaAdmin->id,
        'title' => 'Lagu Pertama Admin',
        'artist_id' => $artis->id,
        'bpm' => 120,
        'time_signature_numerator' => 4,
        'time_signature_denominator' => 4,
        'visibility' => 'public',
    ]);

    $respons = $this->actingAs($penggunaAdmin)->post('/songs', [
        'title' => 'Lagu Kedua Admin Tetap Bisa',
        'artist' => 'Artis Admin',
        'bpm' => 130,
        'time_signature' => '4/4',
        'visibility' => 'private',
    ]);

    $respons->assertRedirect('/my/songs');
    $this->assertDatabaseHas('songs', [
        'title' => 'Lagu Kedua Admin Tetap Bisa',
    ]);
});

test('create song modal renders default key textbox beside optional artist on the same two-column row', function () {
    $pengguna = User::factory()->create(['role' => 'user']);

    $respons = $this->actingAs($pengguna)->get('/my/songs');

    $respons->assertStatus(200);
    $respons->assertSee('id="modal_song_artist"', false);
    $respons->assertSee('id="modal_song_default_key"', false);
    $respons->assertSee('name="default_key"', false);
    $respons->assertSee('Nada Dasar');

    $kontenModal = file_get_contents(resource_path('views/components/songs/create-song-modal.blade.php'));
    $posisiArtis = strpos($kontenModal, 'id="modal_song_artist"');
    $posisiKunci = strpos($kontenModal, 'id="modal_song_default_key"');
    $posisiBpm = strpos($kontenModal, 'id="modal_song_bpm"');
    expect($posisiArtis)->not->toBeFalse();
    expect($posisiKunci)->not->toBeFalse();
    expect($posisiBpm)->not->toBeFalse();
    expect($posisiArtis)->toBeLessThan($posisiKunci);
    expect($posisiKunci)->toBeLessThan($posisiBpm);

    // Default Key adalah textbox (<input type="text">), bukan dropdown (<select>), dan Artist/Default Key tidak required
    expect($kontenModal)->toContain('id="modal_song_default_key"');
    expect($kontenModal)->not->toContain('<select' . "\n" . '                                id="modal_song_default_key"');
    expect($kontenModal)->toMatch('/<input[^>]*id="modal_song_default_key"[^>]*type="text"/s');
    expect($kontenModal)->not->toMatch('/<input[^>]*id="modal_song_artist"[^>]*\brequired\b/s');
    expect($kontenModal)->not->toMatch('/<input[^>]*id="modal_song_default_key"[^>]*\brequired\b/s');
});

test('user can create a new song with free-text default key and it initializes player, editor, and transpose', function () {
    $pengguna = User::factory()->create(['role' => 'user']);

    $respons = $this->actingAs($pengguna)->post('/songs', [
        'title' => 'Lagu Nada Dasar F#',
        'artist' => 'Artis Nada',
        'default_key' => 'F#',
        'bpm' => 112,
        'time_signature' => '4/4',
        'visibility' => 'public',
    ]);

    $respons->assertRedirect('/my/songs');
    $respons->assertSessionHasNoErrors();

    $lagu = Song::where('title', 'Lagu Nada Dasar F#')->first();
    expect($lagu)->not->toBeNull();
    expect($lagu->default_key)->toBe('F#');

    // Player initializes with selected default_key
    $responsPlayer = $this->actingAs($pengguna)->get(route('songs.show', $lagu));
    $responsPlayer->assertStatus(200);
    $responsPlayer->assertSee('F#');
    $responsPlayer->assertSee('Artis Nada');

    // Editor initializes with selected default_key
    $responsEditor = $this->actingAs($pengguna)->get(route('songs.editor.simple', $lagu));
    $responsEditor->assertStatus(200);
    $responsEditor->assertSee('F#');

    // Timeline & transposition use default_key cleanly
    $timelineDasar = $this->actingAs($pengguna)->getJson(route('songs.timeline', $lagu));
    $timelineDasar->assertOk()
        ->assertJsonPath('song.key', 'F#')
        ->assertJsonPath('song.artist', 'Artis Nada');

    $timelineTranspose = $this->actingAs($pengguna)->getJson(route('songs.timeline', ['lagu' => $lagu, 'transpose' => 2]));
    $timelineTranspose->assertOk()->assertJsonPath('song.key', 'G#');
});

test('user can create songs without artist, without default key, or without both and empty/whitespace values persist as NULL', function () {
    $pengguna = User::factory()->create(['role' => 'user']);

    // 1. Tanpa Artist (dengan Default Key)
    $responsTanpaArtis = $this->actingAs($pengguna)->post('/songs', [
        'title' => 'Lagu Tanpa Artist',
        'artist' => '   ',
        'default_key' => 'Bb',
        'bpm' => 100,
        'time_signature' => '4/4',
        'visibility' => 'public',
    ]);
    $responsTanpaArtis->assertSessionHasNoErrors();
    $laguTanpaArtis = Song::where('title', 'Lagu Tanpa Artist')->first();
    expect($laguTanpaArtis)->not->toBeNull();
    expect($laguTanpaArtis->artist_id)->toBeNull();
    expect($laguTanpaArtis->default_key)->toBe('Bb');

    // 2. Tanpa Default Key (dengan Artist)
    $responsTanpaKunci = $this->actingAs($pengguna)->post('/songs', [
        'title' => 'Lagu Tanpa Key',
        'artist' => 'Solois Bebas',
        'default_key' => '   ',
        'bpm' => 96,
        'time_signature' => '3/4',
        'visibility' => 'public',
    ]);
    $responsTanpaKunci->assertSessionHasNoErrors();
    $laguTanpaKunci = Song::where('title', 'Lagu Tanpa Key')->first();
    expect($laguTanpaKunci)->not->toBeNull();
    expect($laguTanpaKunci->artist->name)->toBe('Solois Bebas');
    expect($laguTanpaKunci->default_key)->toBeNull();

    // 3. Tanpa Artist maupun Default Key
    $responsTanpaKeduanya = $this->actingAs($pengguna)->post('/songs', [
        'title' => 'Lagu Tanpa Artist Dan Key',
        'artist' => '',
        'default_key' => '',
        'bpm' => 110,
        'time_signature' => '6/8',
        'visibility' => 'public',
    ]);
    $responsTanpaKeduanya->assertSessionHasNoErrors();
    $laguTanpaKeduanya = Song::where('title', 'Lagu Tanpa Artist Dan Key')->first();
    expect($laguTanpaKeduanya)->not->toBeNull();
    expect($laguTanpaKeduanya->artist_id)->toBeNull();
    expect($laguTanpaKeduanya->default_key)->toBeNull();

    // Pastikan tidak ada tanda "-" yang tersimpan di DB
    expect(Artist::where('name', '-')->exists())->toBeFalse();
    expect(Artist::where('name', '')->exists())->toBeFalse();
});

test('song creation rejects titles longer than the 120-character database limit', function () {
    $pengguna = User::factory()->create(['role' => 'user']);

    $respons = $this->actingAs($pengguna)->post('/songs', [
        'title' => str_repeat('A', 121),
        'bpm' => 80,
        'time_signature' => '4/4',
        'visibility' => 'public',
    ]);

    $respons->assertSessionHasErrors(['title']);
});

