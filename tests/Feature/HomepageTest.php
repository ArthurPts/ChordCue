<?php

use App\Models\Artist;
use App\Models\Category;
use App\Models\Song;
use App\Models\User;

beforeEach(function () {
    $this->pengguna = User::factory()->create();
    $this->artisUji = Artist::firstOrCreate(['name' => 'Sheila on 7']);
    $this->kategoriGenre = Category::firstOrCreate(['name' => 'Pop', 'type' => 'genre']);

    $this->laguUji = Song::create([
        'user_id' => $this->pengguna->id,
        'title' => 'Dan',
        'artist_id' => $this->artisUji->id,
        'bpm' => 110,
        'time_signature_numerator' => 4,
        'time_signature_denominator' => 4,
        'visibility' => 'public',
    ]);
    $this->laguUji->categories()->sync([$this->kategoriGenre->id]);
});

test('homepage can be rendered with song search and filters', function () {
    $respons = $this->get('/');

    $respons->assertStatus(200);
    $respons->assertSee('Temukan Lagu');
    $respons->assertSee('Cari judul lagu atau artis...');
    $respons->assertSee('Dan');
    $respons->assertSee('Sheila on 7');
});

test('homepage filter by artist works', function () {
    $respons = $this->get('/?q=Sheila');

    $respons->assertStatus(200);
    $respons->assertSee('Sheila on 7');
    $respons->assertSee('Dan');
});

test('homepage song card displays default key between bpm and time signature and uses "-" fallback when null or empty', function () {
    // Lagu $this->song pada beforeEach memiliki default_key = null -> harus menampilkan "-"
    $responsKunciNull = $this->get('/');
    $responsKunciNull->assertStatus(200);
    $responsKunciNull->assertSeeInOrder(['110', 'BPM', 'Nada:', '-', 'Birama:', '4/4']);

    // Tambah lagu dengan default_key terisi -> harus menampilkan nilai aslinya di antara BPM dan Birama
    Song::create([
        'user_id' => $this->pengguna->id,
        'title' => 'Lagu Bernada Dasar',
        'artist_id' => $this->artisUji->id,
        'default_key' => 'F#m',
        'bpm' => 92,
        'time_signature_numerator' => 3,
        'time_signature_denominator' => 4,
        'visibility' => 'public',
    ]);

    $responsDenganKunci = $this->get('/?q=Bernada');
    $responsDenganKunci->assertStatus(200);
    $responsDenganKunci->assertSeeInOrder(['92', 'BPM', 'Nada:', 'F#m', 'Birama:', '3/4']);
});
