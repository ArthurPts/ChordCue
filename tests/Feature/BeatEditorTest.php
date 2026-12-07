<?php

use App\Models\Artist;
use App\Models\Chord;
use App\Models\ChordPlacement;
use App\Models\LyricLine;
use App\Models\Song;
use App\Models\SongSection;
use App\Models\User;
use App\Services\BeatGridBuilder;

beforeEach(function () {
    $this->artisUji = Artist::create(['name' => 'Artis Uji Beat']);

    $this->pemilikLagu = User::create([
        'username'   => 'beatowner',
        'email'      => 'beatowner@example.com',
        'password'   => bcrypt('password'),
        'role'       => 'user',
        'song_limit' => 10,
    ]);

    $this->penggunaLain = User::create([
        'username'   => 'beatother',
        'email'      => 'beatother@example.com',
        'password'   => bcrypt('password'),
        'role'       => 'user',
        'song_limit' => 10,
    ]);

    $this->penggunaAdmin = User::create([
        'username'   => 'beatadmin',
        'email'      => 'beatadmin@example.com',
        'password'   => bcrypt('password'),
        'role'       => 'admin',
        'song_limit' => 50,
    ]);

    $this->chordC = Chord::create([
        'name'          => 'C',
        'pronunciation' => 'C',
        'file_path'     => 'chords/audio/c.mp3',
    ]);

    $this->chordG = Chord::create([
        'name'          => 'G',
        'pronunciation' => 'G',
        'file_path'     => 'chords/audio/g.mp3',
    ]);

    $this->chordAm = Chord::create([
        'name'          => 'Am',
        'pronunciation' => 'A minor',
        'file_path'     => 'chords/audio/am.mp3',
    ]);

    $this->laguUji = Song::create([
        'user_id'                    => $this->pemilikLagu->id,
        'title'                      => 'Lagu Uji Beat Editor',
        'artist_id'                  => $this->artisUji->id,
        'default_key'                => 'C',
        'bpm'                        => 100,
        'time_signature_numerator'   => 4,
        'time_signature_denominator' => 4,
        'visibility'                 => 'public',
        'backing_track_offset'       => 2.500,
    ]);

    $this->sectionUji = SongSection::create([
        'song_id'  => $this->laguUji->id,
        'name'     => 'Verse 1',
        'sequence' => 1,
    ]);

    $this->barisPertama = LyricLine::create([
        'song_section_id' => $this->sectionUji->id,
        'line_number'     => 1,
        'content'         => 'Baris pertama lagu uji',
    ]);

    $this->barisKedua = LyricLine::create([
        'song_section_id' => $this->sectionUji->id,
        'line_number'     => 2,
        'content'         => 'Baris kedua lagu uji',
    ]);
});

test('otorisasi melindungi akses halaman beat editor', function () {
    $this->get(route('songs.editor.beat', $this->laguUji))
        ->assertRedirect(route('login'));

    $this->actingAs($this->penggunaLain)
        ->get(route('songs.editor.beat', $this->laguUji))
        ->assertForbidden();

    $this->actingAs($this->pemilikLagu)
        ->get(route('songs.editor.beat', $this->laguUji))
        ->assertOk()
        ->assertSee('Editor Beat');

    $this->actingAs($this->penggunaAdmin)
        ->get(route('songs.editor.beat', $this->laguUji))
        ->assertOk();
});

test('halaman beat editor merender switcher mode, kontrol offset, pustaka chord, dan komponen grid sesuai design rules', function () {
    $respons = $this->actingAs($this->pemilikLagu)
        ->get(route('songs.editor.beat', $this->laguUji));

    $respons->assertOk();
    $respons->assertSee(route('songs.editor.simple', $this->laguUji));
    $respons->assertSee(route('songs.show', $this->laguUji));
    $respons->assertSee('Simple Editor');
    $respons->assertSee('Beat Editor');
    $respons->assertSee('-1s');
    $respons->assertSee('-100ms');
    $respons->assertSee('-10ms');
    $respons->assertSee('+10ms');
    $respons->assertSee('+100ms');
    $respons->assertSee('+1s');
    $respons->assertSee('Reset');
    $respons->assertSee('Pustaka Chord');
    $respons->assertSee('Chord yang belum digunakan');
    $respons->assertSee('Bar Kosong');
    $respons->assertSee('Lepas');

    $kontenBlade = file_get_contents(resource_path('views/songs/editor-beat.blade.php'))
        . file_get_contents(resource_path('views/songs/partials/editor-top-panel.blade.php'))
        . file_get_contents(resource_path('views/songs/partials/editor-chord-sidebar.blade.php'));
    $kontenJs = file_get_contents(resource_path('js/alpine/beat-editor.js'));

    expect($kontenBlade)->toContain('border-l-accent');
    expect($kontenBlade)->toContain('mulaiSeretPenempatanTanpaBeat');
    expect($kontenBlade)->not->toContain('Belum di-beat:');
    expect($kontenBlade)->not->toContain('toggleSectionCollapse');
    expect($kontenJs)->not->toContain('toggleSectionCollapse');
    expect($kontenBlade)->not->toContain('style=');
    expect($kontenBlade)->not->toContain('rounded-xl');
    expect($kontenBlade)->not->toContain('rounded-2xl');
    expect($kontenBlade)->not->toContain('__(');
    expect($kontenBlade)->toContain('font-mono');
});

test('algoritma grid birama §7.2 menghitung barAwal, barAkhirTerpakai, ruler Bar 1, dan Bar Kosong secara tepat', function () {
    $penyusunGrid = new BeatGridBuilder();

    // Contoh §7.2 (4/4, B = 4): Baris 1 punya chord pada beat 1, 3, 5; Baris 2 kosong
    $daftarSection = [
        [
            'id'    => $this->sectionUji->id,
            'name'  => 'Verse 1',
            'lines' => [
                [
                    'id'         => $this->barisPertama->id,
                    'content'    => $this->barisPertama->content,
                    'placements' => [
                        ['id' => 1, 'chord_name' => 'C', 'position' => 0, 'start_beat' => 1],
                        ['id' => 2, 'chord_name' => 'G', 'position' => 6, 'start_beat' => 3],
                        ['id' => 3, 'chord_name' => 'Am', 'position' => 12, 'start_beat' => 5],
                    ],
                ],
                [
                    'id'         => $this->barisKedua->id,
                    'content'    => $this->barisKedua->content,
                    'placements' => [],
                ],
            ],
        ],
    ];

    $petaGrid = $penyusunGrid->buildForSections($daftarSection, 4);

    // Baris 1: bar_awal = 1, bar_akhir_terpakai = 2, tampil Bar 1..3 (Bar 3 = Bar Kosong, beat 9..12)
    expect($petaGrid[$this->barisPertama->id]['bar_awal'])->toBe(1);
    expect($petaGrid[$this->barisPertama->id]['bar_akhir_terpakai'])->toBe(2);
    expect($petaGrid[$this->barisPertama->id]['bars'])->toHaveCount(3);
    expect($petaGrid[$this->barisPertama->id]['bars'][0]['bar_lokal'])->toBe(1);
    expect($petaGrid[$this->barisPertama->id]['bars'][0]['is_empty_trailing'])->toBeFalse();
    expect($petaGrid[$this->barisPertama->id]['bars'][0]['beats'][0]['is_downbeat'])->toBeTrue();
    expect($petaGrid[$this->barisPertama->id]['bars'][0]['beats'][0]['placement']['chord_name'])->toBe('C');
    expect($petaGrid[$this->barisPertama->id]['bars'][2]['is_empty_trailing'])->toBeTrue();
    expect($petaGrid[$this->barisPertama->id]['bars'][2]['beats'][0]['beat_global'])->toBe(9);
    expect($petaGrid[$this->barisPertama->id]['bars'][2]['beats'][3]['beat_global'])->toBe(12);

    // Baris 2 kosong: bar_awal = 3, tampil Bar 1 lokal (bar global 3, beat 9..12)
    expect($petaGrid[$this->barisKedua->id]['bar_awal'])->toBe(3);
    expect($petaGrid[$this->barisKedua->id]['bars'])->toHaveCount(1);
    expect($petaGrid[$this->barisKedua->id]['bars'][0]['bar_global'])->toBe(3);
    expect($petaGrid[$this->barisKedua->id]['bars'][0]['bar_lokal'])->toBe(1);
    expect($petaGrid[$this->barisKedua->id]['bars'][0]['is_empty_trailing'])->toBeTrue();
    expect($petaGrid[$this->barisKedua->id]['bars'][0]['beats'][0]['beat_global'])->toBe(9);

    // Tambah chord beat 9 pada Baris 1 -> Baris 1 tampil Bar 1..4; Baris 2 bergeser mulai bar global 4 (beat 13..16)
    $daftarSection[0]['lines'][0]['placements'][] = [
        'id'         => 4,
        'chord_name' => 'C',
        'position'   => null,
        'start_beat' => 9,
    ];
    $petaGridSetelahBeat9 = $penyusunGrid->buildForSections($daftarSection, 4);
    expect($petaGridSetelahBeat9[$this->barisPertama->id]['bars'])->toHaveCount(4);
    expect($petaGridSetelahBeat9[$this->barisKedua->id]['bar_awal'])->toBe(4);
    expect($petaGridSetelahBeat9[$this->barisKedua->id]['bars'][0]['beats'][0]['beat_global'])->toBe(13);

    // Pengelompokan berubah untuk time signature 3/4 tanpa mengubah start_beat tersimpan (beat 5 masuk Bar 2 pada 3/4, beat 9 masuk Bar 3)
    $petaGrid34 = $penyusunGrid->buildForSections($daftarSection, 3);
    expect($petaGrid34[$this->barisPertama->id]['bars'])->toHaveCount(4);
    expect($petaGrid34[$this->barisPertama->id]['bars'][0]['beats'])->toHaveCount(3);
    expect($petaGrid34[$this->barisKedua->id]['bar_awal'])->toBe(4);
});

test('penempatan, pemindahan independen, tabrakan global 409 lintas baris, timpa atomik, dan lepas beat berjalan sesuai §7.3', function () {
    // Placement dari Simple Editor: punya position=4, start_beat=null
    $penempatanDariSimple = ChordPlacement::create([
        'lyric_line_id' => $this->barisPertama->id,
        'chord_id'      => $this->chordC->id,
        'position'      => 4,
        'start_beat'    => null,
    ]);

    // 1. Mengisi start_beat pada placement Simple Editor TIDAK mengubah position
    $this->actingAs($this->pemilikLagu)
        ->patchJson(route('placements.update', $penempatanDariSimple), [
            'start_beat' => 5,
        ])
        ->assertOk()
        ->assertJson([
            'placement' => [
                'id'         => $penempatanDariSimple->id,
                'position'   => 4,
                'start_beat' => 5,
            ],
        ]);
    expect($penempatanDariSimple->fresh()->position)->toBe(4);
    expect($penempatanDariSimple->fresh()->start_beat)->toBe(5);

    // 2. Mengubah offset backing track TIDAK mengubah start_beat pada placement manapun
    $this->actingAs($this->pemilikLagu)
        ->patchJson(route('songs.backing-track.offset', $this->laguUji), [
            'offset' => 6.750,
        ])
        ->assertOk();
    expect($penempatanDariSimple->fresh()->start_beat)->toBe(5);

    // 3. Menempatkan chord baru dari Pustaka Chord di Beat Editor pada Baris 2 di beat 5 memicu 409 Conflict lintas baris
    $this->actingAs($this->pemilikLagu)
        ->postJson(route('lines.placements.store', $this->barisKedua), [
            'chord_id'   => $this->chordG->id,
            'start_beat' => 5,
        ])
        ->assertStatus(409)
        ->assertJson([
            'conflict' => [
                'id'         => $penempatanDariSimple->id,
                'chord_name' => 'C',
                'start_beat' => 5,
            ],
        ]);

    // 4. Konfirmasi timpa (force: true) menghapus placement lama secara atomik dan menaruh placement baru di Baris 2 beat 5
    $responsTimpa = $this->actingAs($this->pemilikLagu)
        ->postJson(route('lines.placements.store', $this->barisKedua), [
            'chord_id'   => $this->chordG->id,
            'start_beat' => 5,
            'force'      => true,
        ]);
    $responsTimpa->assertCreated();
    expect(ChordPlacement::find($penempatanDariSimple->id))->toBeNull();
    $idPenempatanBaru = $responsTimpa->json('placement.id');
    expect($responsTimpa->json('placement.position'))->toBeNull();
    expect($responsTimpa->json('placement.start_beat'))->toBe(5);

    // 5. Placement lain punya kedua koordinat, lalu aksi "Lepas" start_beat mengosongkan start_beat tanpa mengubah position
    $penempatanLengkap = ChordPlacement::create([
        'lyric_line_id' => $this->barisPertama->id,
        'chord_id'      => $this->chordAm->id,
        'position'      => 2,
        'start_beat'    => 1,
    ]);

    $this->actingAs($this->pemilikLagu)
        ->postJson(route('placements.release', $penempatanLengkap), [
            'coordinate' => 'start_beat',
        ])
        ->assertOk()
        ->assertJson([
            'placement' => [
                'id'         => $penempatanLengkap->id,
                'position'   => 2,
                'start_beat' => null,
            ],
        ]);
    expect($penempatanLengkap->fresh()->position)->toBe(2);
    expect($penempatanLengkap->fresh()->start_beat)->toBeNull();

    // 6. Hapus placement di Beat Editor menghapusnya seutuhnya
    $this->actingAs($this->pemilikLagu)
        ->deleteJson(route('placements.destroy', $idPenempatanBaru))
        ->assertOk();
    expect(ChordPlacement::find($idPenempatanBaru))->toBeNull();
});
