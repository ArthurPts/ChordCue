<?php

use App\Models\Artist;
use App\Models\Chord;
use App\Models\ChordPlacement;
use App\Models\LyricLine;
use App\Models\Song;
use App\Models\SongSection;
use App\Models\User;
use Database\Seeders\DummyChordPlacementSeeder;
use Illuminate\Support\Facades\DB;

test('dummy chord placement seeder mengisi kedua lagu target sesuai aturan sistem dan bersifat idempoten', function () {
    // 1. Siapkan data user, artis, chord, dan struktur 2 lagu target + 1 lagu pembanding
    $pemilikLagu = User::create([
        'username'   => 'tester_seed',
        'email'      => 'tester_seed@chordcue.test',
        'password'   => bcrypt('password'),
        'role'       => 'user',
        'song_limit' => 5,
    ]);

    $artisSempurna = Artist::create(['name' => 'Andra and the Backbone']);
    $artisWaltz = Artist::create(['name' => 'Duo Dummy']);

    $daftarNamaChord = [
        'A', 'Am', 'Bb', 'Bdim', 'Bm7b5', 'Cadd9', 'Caug', 'Cdim7',
        'Csus2', 'Csus4', 'C7', 'Cmaj7', 'Cm7', 'Cmaj9', 'C7#5', 'C7b9',
        'D7sus4', 'E/G#', 'Fmaj7', 'G13',
    ];
    foreach ($daftarNamaChord as $namaChord) {
        Chord::create([
            'name'          => $namaChord,
            'pronunciation' => $namaChord,
            'file_path'     => null,
        ]);
    }

    // Buat lagu Sempurna (default_key NULL, 9 section, 32 baris sesuai seed)
    $laguSempurna = Song::create([
        'user_id'                    => $pemilikLagu->id,
        'title'                      => 'Sempurna',
        'artist_id'                  => $artisSempurna->id,
        'default_key'                => null,
        'bpm'                        => 80,
        'time_signature_numerator'   => 4,
        'time_signature_denominator' => 4,
        'visibility'                 => 'public',
    ]);

    $lirikSempurna = [
        1 => ['Kau begitu sempurna', 'Di mataku kau begitu indah', 'Kau membuat diriku', 'Akan selalu memujamu'],
        2 => ['Di setiap langkahku', "'Ku 'kan selalu memikirkan dirimu", 'Tak bisa ku bayangkan', 'Hidupku tanpa cintamu'],
        3 => ['Janganlah kau tinggalkan diriku', 'Takkan mampu menghadapi semua', "Hanya bersamamu 'ku akan bisa"],
        4 => ['Kau adalah darahku', 'Kau adalah jantungku', 'Kau adalah hidupku', 'Lengkapi diriku', 'Oh, sayangku kau begitu'],
        5 => ['Sempurna', 'Sempurna'],
        6 => ['Kau genggam tanganku', 'Saat diriku lemah dan terjatuh', 'Kau bisikkan kata', 'Dan hapus semua sesalku'],
        7 => ['Janganlah kau tinggalkan diriku', 'Takkan mampu menghadapi semua', "Hanya bersamamu 'ku akan bisa"],
        8 => ['Kau adalah darahku', 'Kau adalah jantungku', 'Kau adalah hidupku', 'Lengkapi diriku', 'Oh, sayangku kau begitu'],
        9 => ['Sempurna', 'Sempurna'],
    ];

    foreach ($lirikSempurna as $urutanSection => $daftarBaris) {
        $sectionDibuat = SongSection::create(['song_id' => $laguSempurna->id, 'name' => "Section {$urutanSection}", 'sequence' => $urutanSection]);
        foreach ($daftarBaris as $indeksBaris => $isiBaris) {
            LyricLine::create(['song_section_id' => $sectionDibuat->id, 'line_number' => $indeksBaris + 1, 'content' => $isiBaris]);
        }
    }

    // Buat lagu Dummy Waltz (3/4, key C, 7 section, 23 baris)
    $laguWaltz = Song::create([
        'user_id'                    => $pemilikLagu->id,
        'title'                      => 'Dummy Waltz',
        'artist_id'                  => $artisWaltz->id,
        'default_key'                => 'C',
        'bpm'                        => 90,
        'time_signature_numerator'   => 3,
        'time_signature_denominator' => 4,
        'visibility'                 => 'public',
    ]);

    $strukturWaltz = [
        1 => ['Intro', 2], 2 => ['Verse 1', 4], 3 => ['Chorus', 4],
        4 => ['Verse 2', 4], 5 => ['Chorus', 4], 6 => ['Bridge', 3], 7 => ['Outro', 2],
    ];
    foreach ($strukturWaltz as $urutanSection => [$namaSection, $jumlahBaris]) {
        $sectionDibuat = SongSection::create(['song_id' => $laguWaltz->id, 'name' => $namaSection, 'sequence' => $urutanSection]);
        for ($nomorBaris = 1; $nomorBaris <= $jumlahBaris; $nomorBaris++) {
            LyricLine::create(['song_section_id' => $sectionDibuat->id, 'line_number' => $nomorBaris, 'content' => "Contoh baris lirik {$nomorBaris} ({$namaSection})"]);
        }
    }

    // Lagu pembanding yang tidak boleh tersentuh
    $laguLain = Song::create([
        'user_id'                    => $pemilikLagu->id,
        'title'                      => 'Lagu Lain Tetap Bersih',
        'artist_id'                  => $artisWaltz->id,
        'default_key'                => null,
        'bpm'                        => 100,
        'time_signature_numerator'   => 4,
        'time_signature_denominator' => 4,
        'visibility'                 => 'public',
    ]);

    // 2. Jalankan seeder DUA KALI untuk membuktikan idempotensi
    (new DummyChordPlacementSeeder())->run();
    (new DummyChordPlacementSeeder())->run();

    // 3. Periksa hasil metadata & jumlah placement per status
    $laguSempurna->refresh();
    $laguLain->refresh();
    expect($laguSempurna->default_key)->toBe('C');
    expect($laguLain->default_key)->toBeNull();

    $jumlahPenempatanSempurna = ChordPlacement::whereHas('lyricLine.section', fn ($queryBaris) => $queryBaris->where('song_id', $laguSempurna->id))->count();
    $jumlahLengkapSempurna = ChordPlacement::whereHas('lyricLine.section', fn ($queryBaris) => $queryBaris->where('song_id', $laguSempurna->id))
        ->whereNotNull('position')
        ->whereNotNull('start_beat')
        ->count();
    expect($jumlahPenempatanSempurna)->toBe(60);
    expect($jumlahLengkapSempurna)->toBe(60);

    $daftarPenempatanWaltz = ChordPlacement::whereHas('lyricLine.section', fn ($queryBaris) => $queryBaris->where('song_id', $laguWaltz->id))->get();
    expect($daftarPenempatanWaltz)->toHaveCount(45);
    expect($daftarPenempatanWaltz->filter(fn ($itemPenempatan) => $itemPenempatan->position !== null && $itemPenempatan->start_beat !== null))->toHaveCount(40);
    expect($daftarPenempatanWaltz->filter(fn ($itemPenempatan) => $itemPenempatan->position !== null && $itemPenempatan->start_beat === null))->toHaveCount(2);
    expect($daftarPenempatanWaltz->filter(fn ($itemPenempatan) => $itemPenempatan->position === null && $itemPenempatan->start_beat !== null))->toHaveCount(2);
    expect($daftarPenempatanWaltz->filter(fn ($itemPenempatan) => $itemPenempatan->position === null && $itemPenempatan->start_beat === null))->toHaveCount(1);

    // 4. Pastikan tidak ada duplikasi start_beat per lagu & tidak ada position invalid
    foreach ([$laguSempurna, $laguWaltz] as $laguTarget) {
        $daftarBeat = DB::table('chord_placements')
            ->join('lyric_lines', 'chord_placements.lyric_line_id', '=', 'lyric_lines.id')
            ->join('song_sections', 'lyric_lines.song_section_id', '=', 'song_sections.id')
            ->where('song_sections.song_id', $laguTarget->id)
            ->whereNotNull('chord_placements.start_beat')
            ->pluck('chord_placements.start_beat');

        expect($daftarBeat->count())->toBe($daftarBeat->unique()->count());
        expect($daftarBeat->min())->toBeGreaterThanOrEqual(1);
    }
});

