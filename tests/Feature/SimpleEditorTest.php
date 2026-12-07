<?php

use App\Models\Artist;
use App\Models\Category;
use App\Models\Chord;
use App\Models\ChordPlacement;
use App\Models\LyricLine;
use App\Models\Song;
use App\Models\SongSection;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->artisUji = Artist::create(['name' => 'Artis Uji Editor']);

    $this->pemilikLagu = User::create([
        'username'   => 'editorowner',
        'email'      => 'editorowner@example.com',
        'password'   => bcrypt('password'),
        'role'       => 'user',
        'song_limit' => 10,
    ]);

    $this->penggunaLain = User::create([
        'username'   => 'editorother',
        'email'      => 'editorother@example.com',
        'password'   => bcrypt('password'),
        'role'       => 'user',
        'song_limit' => 10,
    ]);

    $this->penggunaAdmin = User::create([
        'username'   => 'editoradmin',
        'email'      => 'editoradmin@example.com',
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
        'pronunciation' => 'Ae minor',
        'file_path'     => 'chords/audio/am.mp3',
    ]);

    $this->laguUji = Song::create([
        'user_id'                    => $this->pemilikLagu->id,
        'title'                      => 'Lagu Simple Editor',
        'artist_id'                  => $this->artisUji->id,
        'default_key'                => 'C',
        'bpm'                        => 100,
        'time_signature_numerator'   => 4,
        'time_signature_denominator' => 4,
        'visibility'                 => 'public',
        'backing_track_offset'       => 2.350,
    ]);

    $this->sectionUji = SongSection::create([
        'song_id'  => $this->laguUji->id,
        'name'     => 'Verse 1',
        'sequence' => 1,
    ]);

    $this->barisUji = LyricLine::create([
        'song_section_id' => $this->sectionUji->id,
        'line_number'     => 1,
        'content'         => 'Ku berjalan di jalan sunyi',
    ]);
});

test('otorisasi melindungi akses halaman simple editor untuk tamu, non-pemilik, pemilik, dan admin', function () {
    $this->get(route('songs.editor.simple', $this->laguUji))
        ->assertRedirect(route('login'));

    $this->actingAs($this->penggunaLain)
        ->get(route('songs.editor.simple', $this->laguUji))
        ->assertForbidden();

    $this->actingAs($this->pemilikLagu)
        ->get(route('songs.editor.simple', $this->laguUji))
        ->assertOk()
        ->assertSee('Editor Simple')
        ->assertSee('Pustaka Chord');

    $this->actingAs($this->penggunaAdmin)
        ->get(route('songs.edit', $this->laguUji))
        ->assertOk()
        ->assertSee('Editor Simple');
});

test('tautan editor di lagu saya, player, dan admin kelola lagu mengarah ke songs.editor.simple', function () {
    $urlHarapan = route('songs.editor.simple', $this->laguUji);

    $this->actingAs($this->pemilikLagu)
        ->get(route('my.songs'))
        ->assertOk()
        ->assertSee($urlHarapan);

    $this->actingAs($this->pemilikLagu)
        ->get(route('songs.show', $this->laguUji))
        ->assertOk()
        ->assertSee($urlHarapan);

    $this->actingAs($this->penggunaAdmin)
        ->get(route('admin.songs.index'))
        ->assertOk()
        ->assertSee($urlHarapan);
});

test('halaman simple editor merender tombol nudge inline, dropdown birama valid, panel chord belum digunakan, dan patuh design rules', function () {
    $respons = $this->actingAs($this->pemilikLagu)->get(route('songs.editor.simple', $this->laguUji));
    $respons->assertOk();

    // Navbar asli, header editor, dan tombol nudge inline sebaris
    $respons->assertSee('Pustaka Chord');
    $respons->assertSee('Chord yang belum digunakan');
    $respons->assertSee('-1s');
    $respons->assertSee('-100ms');
    $respons->assertSee('-10ms');
    $respons->assertSee('+10ms');
    $respons->assertSee('+100ms');
    $respons->assertSee('+1s');
    $respons->assertSee('Reset');
    $respons->assertSee('step="0.001"', false);
    $respons->assertSee('min="0"', false);

    // Dropdown time signature hanya 4 opsi & tanpa 12/8
    $respons->assertSee('<option value="4/4">4/4</option>', false);
    $respons->assertSee('<option value="3/4">3/4</option>', false);
    $respons->assertSee('<option value="2/4">2/4</option>', false);
    $respons->assertSee('<option value="6/8">6/8</option>', false);
    $respons->assertDontSee('<option value="12/8">', false);

    // Tautan switch ke Beat Editor aktif
    $respons->assertSee(route('songs.editor.beat', $this->laguUji));

    // Tidak ada tombol "Lepas" pada placement di Simple Editor (hanya Hapus)
    $kontenBlade = file_get_contents(resource_path('views/songs/editor-simple.blade.php'))
        . file_get_contents(resource_path('views/songs/partials/editor-top-panel.blade.php'))
        . file_get_contents(resource_path('views/songs/partials/editor-chord-sidebar.blade.php'));
    $kontenJs = file_get_contents(resource_path('js/alpine/simple-editor.js'))
        . file_get_contents(resource_path('js/alpine/editor-shared.js'));

    expect($kontenBlade)->not->toContain('Lepas');
    expect($kontenBlade)->not->toContain('Unggah Audio');
    expect($kontenBlade)->not->toContain(' controls ');
    expect($kontenBlade)->toContain('ubahPratinjauAudio()');
    expect($kontenBlade)->toContain('elemenAudioBacking');
    expect($kontenBlade)->toContain('Atur Kategori');
    expect($kontenBlade)->toContain('ubahKategori(');
    expect($kontenBlade)->toContain('accept=".mp3,audio/mpeg"');
    expect($kontenBlade)->toContain('x-show="daftarPenempatanBelumDipakai.length > 0"');
    expect($kontenBlade)->not->toContain('style=');
    expect($kontenBlade)->not->toContain('rounded-xl');
    expect($kontenBlade)->not->toContain('rounded-2xl');
    expect($kontenBlade)->not->toContain('__(');
    expect($kontenBlade)->toContain('font-mono');
    expect($kontenJs)->toContain('Math.max(0');
});

test('pemilik lagu dapat memperbarui metadata lagu sekaligus backing track MP3 melalui PATCH /songs/{song}', function () {
    Storage::fake('public');

    // Non-pemilik ditolak
    $this->actingAs($this->penggunaLain)
        ->patchJson(route('songs.update', $this->laguUji), [
            'title'          => 'Dibajak',
            'artist'         => 'Artis Lain',
            'default_key'    => 'G',
            'bpm'            => 120,
            'time_signature' => '4/4',
            'visibility'     => 'private',
        ])
        ->assertForbidden();

    // Validasi BPM di luar 40-240, birama 12/8, dan audio non-MP3 ditolak
    $berkasWav = UploadedFile::fake()->create('ditolak.wav', 500, 'audio/wav');
    $this->actingAs($this->pemilikLagu)
        ->patchJson(route('songs.update', $this->laguUji), [
            'title'          => 'Judul Valid',
            'artist'         => 'Artis Baru',
            'default_key'    => 'Am',
            'bpm'            => 39,
            'time_signature' => '12/8',
            'visibility'     => 'public',
            'backing_track'  => $berkasWav,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['bpm', 'time_signature', 'backing_track']);

    // Update metadata + upload MP3 dalam satu panggilan Simpan (PATCH) berhasil
    $berkasMp3 = UploadedFile::fake()->create('combined-save.mp3', 500, 'audio/mpeg');
    $respons = $this->actingAs($this->pemilikLagu)
        ->patchJson(route('songs.update', $this->laguUji), [
            'title'          => 'Lagu Setelah Diedit',
            'artist'         => 'Artis Baru Editor',
            'default_key'    => 'F#m',
            'bpm'            => 128,
            'time_signature' => '6/8',
            'visibility'     => 'private',
            'backing_track'  => $berkasMp3,
        ]);

    $respons->assertOk()->assertJson([
        'success' => true,
        'song'    => [
            'title'          => 'Lagu Setelah Diedit',
            'artist'         => 'Artis Baru Editor',
            'default_key'    => 'F#m',
            'bpm'            => 128,
            'time_signature' => '6/8',
            'visibility'     => 'private',
        ],
    ]);

    $dataSegar = $this->laguUji->fresh();
    expect($dataSegar->title)->toBe('Lagu Setelah Diedit');
    expect($dataSegar->default_key)->toBe('F#m');
    expect($dataSegar->bpm)->toBe(128);
    expect($dataSegar->time_signature_numerator)->toBe(6);
    expect($dataSegar->time_signature_denominator)->toBe(8);
    expect($dataSegar->visibility)->toBe('private');
    expect($dataSegar->backing_track_path)->not->toBeNull();
    Storage::disk('public')->assertExists($dataSegar->backing_track_path);
});

test('pemilik lagu dapat mengunggah MP3, mengganti MP3, dan menghapus file backing track beserta validasi MP3 saja', function () {
    Storage::fake('public');

    // File non-audio & WAV non-MP3 ditolak
    $berkasTakValid = UploadedFile::fake()->create('dokumen.txt', 50, 'text/plain');
    $this->actingAs($this->pemilikLagu)
        ->postJson(route('songs.backing-track.store', $this->laguUji), [
            'backing_track' => $berkasTakValid,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['backing_track']);

    $berkasWav = UploadedFile::fake()->create('bukan-mp3.wav', 600, 'audio/wav');
    $this->actingAs($this->pemilikLagu)
        ->postJson(route('songs.backing-track.store', $this->laguUji), [
            'backing_track' => $berkasWav,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['backing_track']);

    // Upload MP3 valid berhasil
    $berkasMp3 = UploadedFile::fake()->create('backing-1.mp3', 500, 'audio/mpeg');
    $responsUnggah = $this->actingAs($this->pemilikLagu)
        ->postJson(route('songs.backing-track.store', $this->laguUji), [
            'backing_track' => $berkasMp3,
            'offset'        => 4.250,
        ]);

    $responsUnggah->assertOk()->assertJson([
        'success'              => true,
        'backing_track_offset' => 4.25,
    ]);

    $pathPertama = $this->laguUji->fresh()->backing_track_path;
    expect($pathPertama)->not->toBeNull();
    Storage::disk('public')->assertExists($pathPertama);

    // Ganti dengan MP3 baru melalui PATCH gabungan menghapus file lama
    $berkasMp3Kedua = UploadedFile::fake()->create('backing-2.mp3', 600, 'audio/mpeg');
    $this->actingAs($this->pemilikLagu)
        ->patchJson(route('songs.update', $this->laguUji), [
            'title'          => $this->laguUji->title,
            'artist'         => $this->laguUji->artist->name,
            'default_key'    => $this->laguUji->default_key,
            'bpm'            => $this->laguUji->bpm,
            'time_signature' => '4/4',
            'visibility'     => 'public',
            'backing_track'  => $berkasMp3Kedua,
        ])
        ->assertOk();

    $pathKedua = $this->laguUji->fresh()->backing_track_path;
    Storage::disk('public')->assertMissing($pathPertama);
    Storage::disk('public')->assertExists($pathKedua);

    // Hapus backing track membersihkan file & offset
    $this->actingAs($this->pemilikLagu)
        ->deleteJson(route('songs.backing-track.destroy', $this->laguUji))
        ->assertOk()
        ->assertJson([
            'success'            => true,
            'backing_track_path' => null,
        ]);

    Storage::disk('public')->assertMissing($pathKedua);
    expect($this->laguUji->fresh()->backing_track_path)->toBeNull();
    expect($this->laguUji->fresh()->backing_track_offset)->toBeNull();
});

test('crud section dan baris lirik berjalan serta pemendekan lirik menerapkan aturan null atau hapus placement', function () {
    // Tambah section
    $responsSection = $this->actingAs($this->pemilikLagu)
        ->postJson(route('songs.sections.store', $this->laguUji), [
            'name' => 'Chorus',
        ]);
    $responsSection->assertCreated();
    $idSectionBaru = $responsSection->json('section.id');

    // Ubah nama section
    $this->actingAs($this->pemilikLagu)
        ->patchJson(route('sections.update', $idSectionBaru), [
            'name' => 'Reff',
        ])
        ->assertOk();
    expect(SongSection::find($idSectionBaru)->name)->toBe('Reff');

    // Tambah baris lirik
    $responsBaris = $this->actingAs($this->pemilikLagu)
        ->postJson(route('sections.lines.store', $idSectionBaru), [
            'content' => 'Aku cinta musik',
        ]);
    $responsBaris->assertCreated();
    $idBarisBaru = $responsBaris->json('line.id');

    // Buat 3 placement pada baris baru:
    // 1) di dalam panjang baru (pos 1, beat null) -> tetap bertahan
    $penempatanTetap = ChordPlacement::create([
        'lyric_line_id' => $idBarisBaru,
        'chord_id'      => $this->chordC->id,
        'position'      => 1,
        'start_beat'    => null,
    ]);
    // 2) di luar panjang baru DENGAN start_beat (pos 10, beat 5) -> position menjadi null, tetap bertahan untuk Beat Editor
    $penempatanTetapBeat = ChordPlacement::create([
        'lyric_line_id' => $idBarisBaru,
        'chord_id'      => $this->chordG->id,
        'position'      => 10,
        'start_beat'    => 5,
    ]);
    // 3) di luar panjang baru TANPA start_beat (pos 12, beat null) -> dihapus total!
    $penempatanDihapus = ChordPlacement::create([
        'lyric_line_id' => $idBarisBaru,
        'chord_id'      => $this->chordAm->id,
        'position'      => 12,
        'start_beat'    => null,
    ]);

    // Pendekkan lirik menjadi panjang 4 ("Aku!")
    $this->actingAs($this->pemilikLagu)
        ->patchJson(route('lines.update', $idBarisBaru), [
            'content' => 'Aku!',
        ])
        ->assertOk();

    expect($penempatanTetap->fresh()->position)->toBe(1);
    expect($penempatanTetapBeat->fresh()->position)->toBeNull();
    expect($penempatanTetapBeat->fresh()->start_beat)->toBe(5);
    expect(ChordPlacement::find($penempatanDihapus->id))->toBeNull();

    // Hapus baris & section
    $this->actingAs($this->pemilikLagu)->deleteJson(route('lines.update', $idBarisBaru))->assertOk();
    expect(LyricLine::find($idBarisBaru))->toBeNull();

    $this->actingAs($this->pemilikLagu)->deleteJson(route('sections.destroy', $idSectionBaru))->assertOk();
    expect(SongSection::find($idSectionBaru))->toBeNull();
});

test('penempatan, pemindahan independen, deteksi tabrakan 409, timpa paksa, lepas, dan hapus chord placement bekerja atomik', function () {
    // Buat placement awal (position 0, start_beat null)
    $responsTambah = $this->actingAs($this->pemilikLagu)
        ->postJson(route('lines.placements.store', $this->barisUji), [
            'chord_id' => $this->chordC->id,
            'position' => 0,
        ]);
    $responsTambah->assertCreated();
    $idPenempatanA = $responsTambah->json('placement.id');

    // Simulasikan placement A sudah memiliki start_beat = 1 dari Beat Editor
    ChordPlacement::where('id', $idPenempatanA)->update(['start_beat' => 1]);

    // Memindahkan position TIDAK BOLEH menghapus start_beat (§5.4)
    $this->actingAs($this->pemilikLagu)
        ->patchJson(route('placements.update', $idPenempatanA), [
            'position' => 3,
        ])
        ->assertOk()
        ->assertJson([
            'placement' => [
                'position'   => 3,
                'start_beat' => 1,
            ],
        ]);

    // Taruh chord G di position 3 tanpa force -> 409 Conflict
    $responsKonflik = $this->actingAs($this->pemilikLagu)
        ->postJson(route('lines.placements.store', $this->barisUji), [
            'chord_id' => $this->chordG->id,
            'position' => 3,
        ]);
    $responsKonflik->assertStatus(409)
        ->assertJsonPath('conflict.id', $idPenempatanA);

    // Dengan force: true -> placement lama terhapus, placement baru tersimpan di position 3
    $responsTimpa = $this->actingAs($this->pemilikLagu)
        ->postJson(route('lines.placements.store', $this->barisUji), [
            'chord_id' => $this->chordG->id,
            'position' => 3,
            'force'    => true,
        ]);
    $responsTimpa->assertCreated();
    $idPenempatanB = $responsTimpa->json('placement.id');

    expect(ChordPlacement::find($idPenempatanA))->toBeNull();
    expect(ChordPlacement::find($idPenempatanB)->position)->toBe(3);

    // Endpoint release mengosongkan position tanpa menyentuh start_beat
    ChordPlacement::where('id', $idPenempatanB)->update(['start_beat' => 9]);
    $this->actingAs($this->pemilikLagu)
        ->postJson(route('placements.release', $idPenempatanB), [
            'coordinate' => 'position',
        ])
        ->assertOk()
        ->assertJson([
            'placement' => [
                'position'   => null,
                'start_beat' => 9,
            ],
        ]);

    // Hapus placement seutuhnya
    $this->actingAs($this->pemilikLagu)
        ->deleteJson(route('placements.destroy', $idPenempatanB))
        ->assertOk();
    expect(ChordPlacement::find($idPenempatanB))->toBeNull();
});

test('chord yang baru ditempatkan di simple editor (punya position, start_beat null) langsung tampil di timeline player', function () {
    $chordTanpaBeat = Chord::firstOrCreate(
        ['name' => 'F#m7'],
        ['pronunciation' => 'F sharp minor seven', 'file_path' => null]
    );

    ChordPlacement::create([
        'lyric_line_id' => $this->barisUji->id,
        'chord_id'      => $chordTanpaBeat->id,
        'position'      => 2,
        'start_beat'    => null,
    ]);

    $respons = $this->actingAs($this->pemilikLagu)
        ->getJson(route('songs.timeline', $this->laguUji));

    $respons->assertOk();
    $dataRespons = $respons->json();

    expect($dataRespons['audio_ready'])->toBeTrue();
    expect($dataRespons['pending_chords'])->toBe(0);
    $daftarPenempatan = $dataRespons['sections'][0]['lines'][0]['placements'];
    expect($daftarPenempatan)->toHaveCount(1);
    expect($daftarPenempatan[0]['chord']['name'])->toBe('F#m7');
    expect($daftarPenempatan[0]['position'])->toBe(2);
    expect($daftarPenempatan[0]['start_beat'])->toBeNull();
});

test('pemilik lagu dapat melihat, menetapkan, mengubah, dan mengosongkan kategori lagu di simple editor', function () {
    $kategoriGenre = Category::create(['name' => 'Indie Folk', 'type' => 'genre']);
    $kategoriMood = Category::create(['name' => 'Sendu', 'type' => 'mood']);
    $kategoriLokasi = Category::create(['name' => 'Indonesia', 'type' => 'location']);

    $this->laguUji->categories()->sync([$kategoriGenre->id]);

    // Halaman simple editor merender seluruh grup kategori beserta opsi yang ada
    $responsHalaman = $this->actingAs($this->pemilikLagu)
        ->get(route('songs.editor.simple', $this->laguUji));
    $responsHalaman->assertOk();
    $responsHalaman->assertSee('Genre');
    $responsHalaman->assertSee('Mood');
    $responsHalaman->assertSee('Wilayah');
    $responsHalaman->assertSee('Indie Folk');
    $responsHalaman->assertSee('Sendu');
    $responsHalaman->assertSee('Indonesia');

    // Validasi menolak ID kategori yang tidak ada
    $this->actingAs($this->pemilikLagu)
        ->patchJson(route('songs.update', $this->laguUji), [
            'title'           => $this->laguUji->title,
            'artist'          => $this->artisUji->name,
            'default_key'     => $this->laguUji->default_key,
            'bpm'             => $this->laguUji->bpm,
            'time_signature'  => '4/4',
            'visibility'      => 'public',
            'sync_categories' => true,
            'category_ids'    => [999999],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['category_ids.0']);

    // Sinkronisasi kategori baru lewat tombol Simpan gabungan
    $responsPerbarui = $this->actingAs($this->pemilikLagu)
        ->patchJson(route('songs.update', $this->laguUji), [
            'title'           => $this->laguUji->title,
            'artist'          => $this->artisUji->name,
            'default_key'     => $this->laguUji->default_key,
            'bpm'             => $this->laguUji->bpm,
            'time_signature'  => '4/4',
            'visibility'      => 'public',
            'sync_categories' => true,
            'category_ids'    => [$kategoriMood->id, $kategoriLokasi->id],
        ]);

    $responsPerbarui->assertOk();
    $daftarIdKembali = $responsPerbarui->json('song.category_ids');
    sort($daftarIdKembali);
    expect($daftarIdKembali)->toBe([$kategoriMood->id, $kategoriLokasi->id]);

    $daftarIdDb = $this->laguUji->fresh()->categories()->pluck('categories.id')->all();
    sort($daftarIdDb);
    expect($daftarIdDb)->toBe([$kategoriMood->id, $kategoriLokasi->id]);

    // Mengosongkan semua kategori lagu berhasil
    $responsKosongkan = $this->actingAs($this->pemilikLagu)
        ->patchJson(route('songs.update', $this->laguUji), [
            'title'           => $this->laguUji->title,
            'artist'          => $this->artisUji->name,
            'default_key'     => $this->laguUji->default_key,
            'bpm'             => $this->laguUji->bpm,
            'time_signature'  => '4/4',
            'visibility'      => 'public',
            'sync_categories' => true,
            'category_ids'    => [],
        ]);

    $responsKosongkan->assertOk();
    expect($responsKosongkan->json('song.category_ids'))->toBe([]);
    expect($this->laguUji->fresh()->categories()->count())->toBe(0);
});

test('simple editor dan beat editor mengizinkan artist dan default_key dikosongkan, menyimpannya sebagai NULL, dan memuat ulang sebagai input kosong', function () {
    // Kosongkan artist & default_key via PATCH /songs/{song} (digunakan oleh Simple Editor & Beat Editor)
    $respons = $this->actingAs($this->pemilikLagu)
        ->patchJson(route('songs.update', $this->laguUji), [
            'title'          => $this->laguUji->title,
            'artist'         => '   ',
            'default_key'    => '',
            'bpm'            => $this->laguUji->bpm,
            'time_signature' => '4/4',
            'visibility'     => 'public',
        ]);

    $respons->assertOk()->assertJson([
        'success' => true,
        'song'    => [
            'artist'      => '',
            'default_key' => '',
        ],
    ]);

    $dataSegar = $this->laguUji->fresh();
    expect($dataSegar->artist_id)->toBeNull();
    expect($dataSegar->default_key)->toBeNull();

    // Muat ulang Simple Editor & Beat Editor: editorData harus membawa '' (bukan '-')
    $kontenSimpleView = $this->actingAs($this->pemilikLagu)->get(route('songs.editor.simple', $dataSegar));
    $kontenSimpleView->assertOk();
    expect($kontenSimpleView->viewData('dataEditor')['song']['artist'])->toBe('');
    expect($kontenSimpleView->viewData('dataEditor')['song']['default_key'])->toBe('');

    $kontenBeatView = $this->actingAs($this->pemilikLagu)->get(route('songs.editor.beat', $dataSegar));
    $kontenBeatView->assertOk();
    expect($kontenBeatView->viewData('dataEditor')['song']['artist'])->toBe('');
    expect($kontenBeatView->viewData('dataEditor')['song']['default_key'])->toBe('');

    // Pastikan input artist di editor-top-panel tidak memiliki atribut required
    $kontenPanelAtas = file_get_contents(resource_path('views/songs/partials/editor-top-panel.blade.php'));
    expect($kontenPanelAtas)->not->toMatch('/<input[^>]*id="editor_song_artist"[^>]*\brequired\b/s');
});

test('tabrakan dua koordinat sekaligus (position dan start_beat berbeda placement) terdeteksi dan terhapus atomik saat force', function () {
    // Placement A menempati position=2 (beat null)
    $penempatanA = ChordPlacement::create([
        'lyric_line_id' => $this->barisUji->id,
        'chord_id'      => $this->chordC->id,
        'position'      => 2,
        'start_beat'    => null,
    ]);

    // Placement B menempati start_beat=5 (position null)
    $penempatanB = ChordPlacement::create([
        'lyric_line_id' => $this->barisUji->id,
        'chord_id'      => $this->chordG->id,
        'position'      => null,
        'start_beat'    => 5,
    ]);

    // Tanpa force -> 409 dan memuat kedua konflik sekaligus
    $responsKonflik = $this->actingAs($this->pemilikLagu)
        ->postJson(route('lines.placements.store', $this->barisUji), [
            'chord_id'   => $this->chordAm->id,
            'position'   => 2,
            'start_beat' => 5,
        ]);

    $responsKonflik->assertStatus(409);
    expect($responsKonflik->json('conflicts'))->toHaveCount(2);
    expect(collect($responsKonflik->json('conflicts'))->pluck('id')->all())
        ->toContain($penempatanA->id, $penempatanB->id);

    // Dengan force=true -> keduanya terhapus atomik dan placement baru menempati (position=2, start_beat=5)
    $responsPaksa = $this->actingAs($this->pemilikLagu)
        ->postJson(route('lines.placements.store', $this->barisUji), [
            'chord_id'   => $this->chordAm->id,
            'position'   => 2,
            'start_beat' => 5,
            'force'      => true,
        ]);

    $responsPaksa->assertCreated();
    expect(ChordPlacement::find($penempatanA->id))->toBeNull();
    expect(ChordPlacement::find($penempatanB->id))->toBeNull();
    expect(ChordPlacement::where('start_beat', 5)->count())->toBe(1);
    expect(ChordPlacement::where('lyric_line_id', $this->barisUji->id)->where('position', 2)->count())->toBe(1);
});

test('penambahan dan pemindahan section serta baris lirik menormalkan urutan tanpa duplikat', function () {
    // Awal sudah ada 1 section ($this->section, sequence=1) dengan 1 line ($this->line, line_number=1)
    $responsSection2 = $this->actingAs($this->pemilikLagu)
        ->postJson(route('songs.sections.store', $this->laguUji), [
            'name' => 'Chorus',
        ])
        ->assertCreated();
    $idSection2 = $responsSection2->json('section.id');

    // Sisipkan section baru di sequence=1 -> harus bergeser rapi menjadi 1, 2, 3 tanpa duplikat
    $responsSectionIntro = $this->actingAs($this->pemilikLagu)
        ->postJson(route('songs.sections.store', $this->laguUji), [
            'name'     => 'Intro',
            'sequence' => 1,
        ])
        ->assertCreated();
    $idSectionIntro = $responsSectionIntro->json('section.id');

    $urutanSetelahSisip = SongSection::where('song_id', $this->laguUji->id)
        ->orderBy('sequence')
        ->pluck('sequence', 'id')
        ->all();

    expect($urutanSetelahSisip)->toBe([
        $idSectionIntro        => 1,
        $this->sectionUji->id => 2,
        $idSection2            => 3,
    ]);

    // Pindahkan Chorus (seq 3) ke sequence=1 -> urutan baru: Chorus(1), Intro(2), Verse 1(3)
    $this->actingAs($this->pemilikLagu)
        ->patchJson(route('sections.update', $idSection2), [
            'sequence' => 1,
        ])
        ->assertOk();

    $urutanSetelahPindah = SongSection::where('song_id', $this->laguUji->id)
        ->orderBy('sequence')
        ->pluck('sequence', 'id')
        ->all();

    expect($urutanSetelahPindah)->toBe([
        $idSection2            => 1,
        $idSectionIntro        => 2,
        $this->sectionUji->id => 3,
    ]);

    // Uji normalisasi line_number dalam satu section
    $responsBaris2 = $this->actingAs($this->pemilikLagu)
        ->postJson(route('sections.lines.store', $this->sectionUji), [
            'content'     => 'Baris sisipan di awal',
            'line_number' => 1,
        ])
        ->assertCreated();
    $idBaris2 = $responsBaris2->json('line.id');

    $nomorBarisSetelahSisip = LyricLine::where('song_section_id', $this->sectionUji->id)
        ->orderBy('line_number')
        ->pluck('line_number', 'id')
        ->all();

    expect($nomorBarisSetelahSisip)->toBe([
        $idBaris2        => 1,
        $this->barisUji->id => 2,
    ]);

    // Pindahkan baris lama ($this->line, no 2) ke line_number=1
    $this->actingAs($this->pemilikLagu)
        ->patchJson(route('lines.update', $this->barisUji->id), [
            'line_number' => 1,
        ])
        ->assertOk();

    $nomorBarisSetelahPindah = LyricLine::where('song_section_id', $this->sectionUji->id)
        ->orderBy('line_number')
        ->pluck('line_number', 'id')
        ->all();

    expect($nomorBarisSetelahPindah)->toBe([
        $this->barisUji->id => 1,
        $idBaris2        => 2,
    ]);
});
