<?php

use App\Jobs\GenerateChordAudio;
use App\Models\Artist;
use App\Models\Chord;
use App\Models\ChordPlacement;
use App\Models\LyricLine;
use App\Models\Song;
use App\Models\SongSection;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');

    $this->artisUji = Artist::create(['name' => 'Sheila on 7']);

    $this->pemilikLagu = User::create([
        'username'   => 'musisi',
        'email'      => 'musisi@example.com',
        'password'   => bcrypt('password'),
        'role'       => 'user',
        'song_limit' => 5,
    ]);

    $this->penggunaAsing = User::create([
        'username'   => 'oranglain',
        'email'      => 'oranglain@example.com',
        'password'   => bcrypt('password'),
        'role'       => 'user',
        'song_limit' => 5,
    ]);

    $this->penggunaAdmin = User::create([
        'username'   => 'admincc',
        'email'      => 'admincc@example.com',
        'password'   => bcrypt('password'),
        'role'       => 'admin',
        'song_limit' => 99,
    ]);

    // Buat chord dasar
    $this->chordC = Chord::create([
        'name'          => 'C',
        'pronunciation' => 'C',
        'file_path'     => 'chords/audio/c.mp3',
    ]);
    Storage::disk('public')->put('chords/audio/c.mp3', 'dummy audio');

    $this->chordAm = Chord::create([
        'name'          => 'Am',
        'pronunciation' => 'A minor',
        'file_path'     => 'chords/audio/am.mp3',
    ]);
    Storage::disk('public')->put('chords/audio/am.mp3', 'dummy audio');

    // Buat lagu publik lengkap dengan section, line, dan placement
    $this->laguPublik = Song::create([
        'user_id'                    => $this->pemilikLagu->id,
        'title'                      => 'Dan',
        'artist_id'                  => $this->artisUji->id,
        'default_key'                => 'C',
        'bpm'                        => 85,
        'time_signature_numerator'   => 4,
        'time_signature_denominator' => 4,
        'visibility'                 => 'public',
        'backing_track_path'         => 'backing-tracks/dan.mp3',
        'backing_track_offset'       => 3.250,
    ]);
    Storage::disk('public')->put('backing-tracks/dan.mp3', 'dummy backing track');

    $this->sectionUji = SongSection::create([
        'song_id'  => $this->laguPublik->id,
        'name'     => 'Verse 1',
        'sequence' => 1,
    ]);

    $this->barisUji = LyricLine::create([
        'song_section_id' => $this->sectionUji->id,
        'line_number'     => 1,
        'content'         => 'Dan bila esok datang kembali',
    ]);

    // Placement 1: Lengkap (position=0, start_beat=1, chord=C)
    $this->penempatanLengkap1 = ChordPlacement::create([
        'lyric_line_id' => $this->barisUji->id,
        'chord_id'      => $this->chordC->id,
        'position'      => 0,
        'start_beat'    => 1,
    ]);

    // Placement 2: Lengkap (position=9, start_beat=5, chord=Am)
    $this->penempatanLengkap2 = ChordPlacement::create([
        'lyric_line_id' => $this->barisUji->id,
        'chord_id'      => $this->chordAm->id,
        'position'      => 9,
        'start_beat'    => 5,
    ]);

    // Placement 3: Tidak lengkap (hanya position, tanpa start_beat)
    $this->penempatanTanpaBeat = ChordPlacement::create([
        'lyric_line_id' => $this->barisUji->id,
        'chord_id'      => $this->chordC->id,
        'position'      => 15,
        'start_beat'    => null,
    ]);

    // Placement 4: Tidak lengkap (hanya start_beat, tanpa position)
    $this->penempatanTanpaPosisi = ChordPlacement::create([
        'lyric_line_id' => $this->barisUji->id,
        'chord_id'      => $this->chordAm->id,
        'position'      => null,
        'start_beat'    => 9,
    ]);
});

afterEach(function () {
    // Bersihkan file MP3 uji yang mungkin dibuat saat pengujian timeline/transpose
    Storage::disk('public')->deleteDirectory('chords/audio');
});

test('tamu (guest) dapat mengakses timeline lagu publik dengan struktur §9.3 lengkap', function () {
    $respons = $this->getJson(route('songs.timeline', $this->laguPublik));

    $respons->assertOk()
        ->assertJsonStructure([
            'song' => [
                'id',
                'title',
                'artist',
                'key',
                'bpm',
                'time_signature' => ['numerator', 'denominator'],
                'backing_track'  => ['url', 'offset'],
                'backing_track_offset',
            ],
            'transpose',
            'audio_ready',
            'pending_chords',
            'sections' => [
                '*' => [
                    'name',
                    'lines' => [
                        '*' => [
                            'id',
                            'content',
                            'placements' => [
                                '*' => [
                                    'id',
                                    'chord' => ['name', 'audio_url'],
                                    'position',
                                    'start_beat',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

    $dataRespons = $respons->json();
    expect($dataRespons['song']['backing_track_offset'])->toBe(3.25);
    expect($dataRespons['song']['backing_track']['offset'])->toBe(3.25);
    expect($dataRespons['transpose'])->toBe(0);
    expect($dataRespons['audio_ready'])->toBeTrue();
    expect($dataRespons['pending_chords'])->toBe(0);

    // Pastikan seluruh placement yang memiliki position (walau start_beat masih null) dikembalikan urut position
    // dan placement tanpa position (hanya start_beat) tetap dikecualikan
    $daftarPenempatan = $dataRespons['sections'][0]['lines'][0]['placements'];
    expect($daftarPenempatan)->toHaveCount(3);
    expect($daftarPenempatan[0]['chord']['name'])->toBe('C');
    expect($daftarPenempatan[0]['position'])->toBe(0);
    expect($daftarPenempatan[0]['start_beat'])->toBe(1);
    expect($daftarPenempatan[1]['chord']['name'])->toBe('Am');
    expect($daftarPenempatan[1]['position'])->toBe(9);
    expect($daftarPenempatan[1]['start_beat'])->toBe(5);
    expect($daftarPenempatan[2]['chord']['name'])->toBe('C');
    expect($daftarPenempatan[2]['position'])->toBe(15);
    expect($daftarPenempatan[2]['start_beat'])->toBeNull();
});

test('otorisasi melindungi timeline lagu privat', function () {
    $laguPrivat = Song::create([
        'user_id'                    => $this->pemilikLagu->id,
        'title'                      => 'Lagu Rahasia',
        'artist_id'                  => $this->artisUji->id,
        'bpm'                        => 100,
        'time_signature_numerator'   => 4,
        'time_signature_denominator' => 4,
        'visibility'                 => 'private',
    ]);

    // Guest ditolak
    $this->getJson(route('songs.timeline', $laguPrivat))
        ->assertForbidden();

    // User lain ditolak
    $this->actingAs($this->penggunaAsing)
        ->getJson(route('songs.timeline', $laguPrivat))
        ->assertForbidden();

    // Pemilik diizinkan
    $this->actingAs($this->pemilikLagu)
        ->getJson(route('songs.timeline', $laguPrivat))
        ->assertOk();

    // Admin diizinkan
    $this->actingAs($this->penggunaAdmin)
        ->getJson(route('songs.timeline', $laguPrivat))
        ->assertOk();
});

test('parameter transpose menggeser nada dasar dan chord secara tepat', function () {
    Queue::fake();

    // Transpose +2 semitone: Key C => D; Chord C => D; Chord Am => Bm
    $respons = $this->getJson(route('songs.timeline', [
        'lagu'      => $this->laguPublik,
        'transpose' => 2,
    ]));

    $respons->assertOk();
    $dataRespons = $respons->json();

    expect($dataRespons['song']['key'])->toBe('D');
    expect($dataRespons['transpose'])->toBe(2);

    $daftarPenempatan = $dataRespons['sections'][0]['lines'][0]['placements'];
    expect($daftarPenempatan[0]['chord']['name'])->toBe('D');
    expect($daftarPenempatan[1]['chord']['name'])->toBe('Bm');
});

test('transpose ke chord yang belum ada otomatis membuatnya di DB dan mendispatch TTS job', function () {
    Queue::fake();

    // Pastikan chord D dan Bm belum ada di database
    Chord::whereIn('name', ['D', 'Bm'])->delete();

    $respons = $this->getJson(route('songs.timeline', [
        'lagu'      => $this->laguPublik,
        'transpose' => 2,
    ]));

    $respons->assertOk();

    // Verifikasi chord D dan Bm telah dibuat di database dengan pengucapan fonetik
    $chordD = Chord::where('name', 'D')->first();
    expect($chordD)->not->toBeNull();
    expect($chordD->pronunciation)->toBe('D');
    expect($chordD->file_path)->toBeNull();

    $chordBm = Chord::where('name', 'Bm')->first();
    expect($chordBm)->not->toBeNull();
    expect($chordBm->pronunciation)->toBe('B minor');
    expect($chordBm->file_path)->toBeNull();

    // Verifikasi Job GenerateChordAudio di-dispatch untuk chord-chord baru tersebut
    Queue::assertPushed(GenerateChordAudio::class, 2);

    // Karena audio chord baru belum siap di disk, audio_ready harus bernilai false
    $dataRespons = $respons->json();
    expect($dataRespons['audio_ready'])->toBeFalse();
    expect($dataRespons['pending_chords'])->toBe(2);
});

test('transpose ke chord yang sudah ada di DB tetapi belum memiliki audio otomatis mendispatch TTS job', function () {
    Queue::fake();

    // Chord D dan Bm sudah ada di database tetapi belum memiliki file audio (file_path = null)
    $chordDSudahAda = Chord::updateOrCreate(
        ['name' => 'D'],
        ['pronunciation' => 'D', 'file_path' => null]
    );
    $chordBmSudahAda = Chord::updateOrCreate(
        ['name' => 'Bm'],
        ['pronunciation' => 'B minor', 'file_path' => null]
    );

    $respons = $this->getJson(route('songs.timeline', [
        'lagu'      => $this->laguPublik,
        'transpose' => 2,
    ]));

    $respons->assertOk();

    // Verifikasi GenerateChordAudio tetap di-dispatch untuk chord eksisting yang belum punya audio
    Queue::assertPushed(GenerateChordAudio::class, function (GenerateChordAudio $pekerjaanAudio) use ($chordDSudahAda) {
        return $pekerjaanAudio->idChord === $chordDSudahAda->id;
    });
    Queue::assertPushed(GenerateChordAudio::class, function (GenerateChordAudio $pekerjaanAudio) use ($chordBmSudahAda) {
        return $pekerjaanAudio->idChord === $chordBmSudahAda->id;
    });
});

test('validasi menolak parameter transpose di luar rentang -11 sampai +11', function () {
    $this->getJson(route('songs.timeline', ['lagu' => $this->laguPublik, 'transpose' => 12]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['transpose']);

    $this->getJson(route('songs.timeline', ['lagu' => $this->laguPublik, 'transpose' => -12]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['transpose']);

    $this->getJson(route('songs.timeline', ['lagu' => $this->laguPublik, 'transpose' => 'bukan-angka']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['transpose']);
});

