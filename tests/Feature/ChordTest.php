<?php

use App\Jobs\GenerateChordAudio;
use App\Models\Chord;
use App\Models\ChordDiagram;
use App\Models\ChordPlacement;
use App\Models\LyricLine;
use App\Models\Song;
use App\Models\SongSection;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

test('guest can view pustaka chord without admin controls', function () {
    $itemChord = Chord::firstOrCreate(['name' => 'C'], ['pronunciation' => 'C']);

    $respons = $this->get('/chords');

    $respons->assertStatus(200);
    $respons->assertSee('Pustaka Chord');
    $respons->assertDontSee('CHORD TERPILIH');
    $respons->assertSee('C');
    $respons->assertSee('No_Image_Available.jpg');
    $respons->assertDontSee('Tambah Chord');
    $respons->assertDontSee('Buat Chord Baru');
    $respons->assertDontSee('Perbarui informasi chord atau perbarui diagram visual');
});

test('regular user can view pustaka chord without admin controls', function () {
    $pengguna = User::factory()->create(['role' => 'user']);
    $itemChord = Chord::firstOrCreate(['name' => 'C'], ['pronunciation' => 'C']);

    $respons = $this->actingAs($pengguna)->get('/chords');

    $respons->assertStatus(200);
    $respons->assertSee('Pustaka Chord');
    $respons->assertSee('C');
    $respons->assertDontSee('Tambah Chord');
    $respons->assertDontSee('Buat Chord Baru');
    $respons->assertDontSee('Perbarui informasi chord atau perbarui diagram visual');
});

test('admin can view pustaka chord with admin controls', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);
    $itemChord = Chord::firstOrCreate(['name' => 'C'], ['pronunciation' => 'C']);

    $respons = $this->actingAs($penggunaAdmin)->get('/chords');

    $respons->assertStatus(200);
    $respons->assertSee('Tambah Chord');
    $respons->assertSee('Buat Chord Baru');
    $respons->assertSee('Perbarui informasi chord atau perbarui diagram visual');
});

test('admin can search chord in pustaka chord', function () {
    Chord::firstOrCreate(
        ['name' => 'F#m7'],
        ['pronunciation' => 'F sharp minor seven']
    );

    // Pencarian berdasarkan nama chord berhasil menemukan chord terkait
    $responsCariNama = $this->get('/chords?q=F%23m7');
    $responsCariNama->assertStatus(200);
    $responsCariNama->assertSee('F#m7');

    // Pencarian berdasarkan pronunciation tidak memunculkan chord
    $responsCariPelafalan = $this->get('/chords?q=sharp%20minor');
    $responsCariPelafalan->assertStatus(200);
    $responsCariPelafalan->assertSee('Chord Tidak Ditemukan');
});

test('admin can create a new chord with optional diagram upload', function () {
    Storage::fake('public');
    Queue::fake();
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);

    $berkasUji = UploadedFile::fake()->image('chord_diagram.png');

    $respons = $this->actingAs($penggunaAdmin)->post('/chords', [
        'name' => 'Cmaj9',
        'pronunciation' => 'C Major Nine',
        'diagram' => $berkasUji,
    ]);

    $respons->assertRedirect();
    $this->assertDatabaseHas('chords', [
        'name' => 'Cmaj9',
        'pronunciation' => 'C Major Nine',
    ]);

    $chordTerbuat = Chord::where('name', 'Cmaj9')->first();
    $this->assertDatabaseHas('chord_diagrams', [
        'chord_id' => $chordTerbuat->id,
    ]);
    Queue::assertPushed(GenerateChordAudio::class, function (GenerateChordAudio $pekerjaanAudio) use ($chordTerbuat) {
        return $pekerjaanAudio->idChord === $chordTerbuat->id;
    });
});

test('admin can create a new chord without diagram and uses default placeholder', function () {
    Queue::fake();
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);

    $respons = $this->actingAs($penggunaAdmin)->post('/chords', [
        'name' => 'Cdim7',
        'pronunciation' => 'C Diminished Seven',
    ]);

    $respons->assertRedirect();
    $this->assertDatabaseHas('chords', [
        'name' => 'Cdim7',
    ]);

    $chordTerbuat = Chord::where('name', 'Cdim7')->first();
    expect($chordTerbuat->diagram_url)->toContain('No_Image_Available.jpg');
    Queue::assertPushed(GenerateChordAudio::class, function (GenerateChordAudio $pekerjaanAudio) use ($chordTerbuat) {
        return $pekerjaanAudio->idChord === $chordTerbuat->id;
    });
});

test('creating a chord rejects symbols in pronunciation and only allows plain text', function () {
    Queue::fake();
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);

    $respons = $this->actingAs($penggunaAdmin)->post('/chords', [
        'name' => 'G#m9',
        'pronunciation' => 'G# minor 9!',
    ]);

    $respons->assertSessionHasErrors(['pronunciation']);
    $this->assertDatabaseMissing('chords', ['name' => 'G#m9']);

    // Plain text huruf, angka, dan spasi diterima
    $responsValid = $this->actingAs($penggunaAdmin)->post('/chords', [
        'name' => 'G#m9',
        'pronunciation' => 'G sharp minor 9',
    ]);

    $responsValid->assertSessionHasNoErrors();
    $this->assertDatabaseHas('chords', [
        'name' => 'G#m9',
        'pronunciation' => 'G sharp minor 9',
    ]);
});

test('regular user cannot create a chord', function () {
    $pengguna = User::factory()->create(['role' => 'user']);

    $respons = $this->actingAs($pengguna)->post('/chords', [
        'name' => 'Xchord',
        'pronunciation' => 'X Chord',
    ]);

    $respons->assertStatus(403);
    $this->assertDatabaseMissing('chords', [
        'name' => 'Xchord',
    ]);
});

test('admin can update an existing chord', function () {
    Queue::fake();
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);
    $itemChord = Chord::create([
        'name' => 'OldChord',
        'pronunciation' => 'Old Pronunciation',
    ]);

    $respons = $this->actingAs($penggunaAdmin)->put("/chords/{$itemChord->id}", [
        'name' => 'UpdatedChord',
        'pronunciation' => 'Updated Pronunciation',
    ]);

    $respons->assertRedirect();
    $this->assertDatabaseHas('chords', [
        'id' => $itemChord->id,
        'name' => 'UpdatedChord',
        'pronunciation' => 'Updated Pronunciation',
    ]);
    Queue::assertPushed(GenerateChordAudio::class, function (GenerateChordAudio $pekerjaanAudio) use ($itemChord) {
        return $pekerjaanAudio->idChord === $itemChord->id && $pekerjaanAudio->paksaBuatUlang === true;
    });
});

test('updating chord name or pronunciation removes old audio file and queues tts regeneration', function () {
    Storage::fake('public');
    Queue::fake();
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);

    $pathAudioLama = 'chords/audio/oldaudio.mp3';
    Storage::disk('public')->put($pathAudioLama, 'old-audio-bytes');

    $itemChord = Chord::create([
        'name' => 'F#mTest',
        'pronunciation' => 'Fis minor lama',
        'file_path' => $pathAudioLama,
    ]);

    $respons = $this->actingAs($penggunaAdmin)->put("/chords/{$itemChord->id}", [
        'name' => 'F#mTest',
        'pronunciation' => 'Fis minor baru',
    ]);

    $respons->assertRedirect();
    Storage::disk('public')->assertMissing($pathAudioLama);
    expect($itemChord->fresh()->file_path)->toBeNull();
    Queue::assertPushed(GenerateChordAudio::class, function (GenerateChordAudio $pekerjaanAudio) use ($itemChord) {
        return $pekerjaanAudio->idChord === $itemChord->id && $pekerjaanAudio->paksaBuatUlang === true;
    });
});

test('regular user cannot update a chord', function () {
    $pengguna = User::factory()->create(['role' => 'user']);
    $itemChord = Chord::create([
        'name' => 'ChordProtected',
        'pronunciation' => 'Protected',
    ]);

    $respons = $this->actingAs($pengguna)->put("/chords/{$itemChord->id}", [
        'name' => 'HackedChord',
        'pronunciation' => 'Hacked',
    ]);

    $respons->assertStatus(403);
});

test('admin can delete a chord', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);
    $itemChord = Chord::create([
        'name' => 'DeleteMeChord',
        'pronunciation' => 'Delete Me',
    ]);

    $respons = $this->actingAs($penggunaAdmin)->delete("/chords/{$itemChord->id}");

    $respons->assertRedirect();
    $this->assertDatabaseMissing('chords', [
        'id' => $itemChord->id,
    ]);
});

test('deleting a chord removes its diagram image and tts audio files from storage', function () {
    Storage::fake('public');
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);

    $pathDiagram = 'chords/diagrams/custom-delete-test.png';
    $pathAudio = 'chords/audio/customdeletetest.mp3';
    Storage::disk('public')->put($pathDiagram, 'fake-image');
    Storage::disk('public')->put($pathAudio, 'fake-audio');

    $itemChord = Chord::create([
        'name' => 'CustomDeleteTest',
        'pronunciation' => 'Custom Delete Test',
        'file_path' => $pathAudio,
    ]);
    ChordDiagram::create([
        'chord_id' => $itemChord->id,
        'file_path' => $pathDiagram,
    ]);

    $respons = $this->actingAs($penggunaAdmin)->delete("/chords/{$itemChord->id}");

    $respons->assertRedirect(route('chords.index'));
    $this->assertDatabaseMissing('chords', ['id' => $itemChord->id]);
    $this->assertDatabaseMissing('chord_diagrams', ['chord_id' => $itemChord->id]);
    Storage::disk('public')->assertMissing($pathDiagram);
    Storage::disk('public')->assertMissing($pathAudio);
});

test('deleting a chord using default placeholder preserves No_Image_Available.jpg in storage', function () {
    Storage::fake('public');
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);

    $pathPlaceholder = ChordDiagram::DEFAULT_PLACEHOLDER_PATH;
    Storage::disk('public')->put($pathPlaceholder, 'placeholder-image');

    $itemChord = Chord::create([
        'name' => 'PlaceholderDeleteTest',
        'pronunciation' => 'Placeholder Delete Test',
    ]);
    ChordDiagram::create([
        'chord_id' => $itemChord->id,
        'file_path' => $pathPlaceholder,
    ]);

    $respons = $this->actingAs($penggunaAdmin)->delete("/chords/{$itemChord->id}");

    $respons->assertRedirect(route('chords.index'));
    $this->assertDatabaseMissing('chords', ['id' => $itemChord->id]);
    Storage::disk('public')->assertExists($pathPlaceholder);
});

test('updating a chord diagram removes the old diagram file from storage', function () {
    Storage::fake('public');
    Queue::fake();
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);

    $pathLama = 'chords/diagrams/old-diagram.png';
    $pathAudio = 'chords/audio/replacediagramchord.mp3';
    Storage::disk('public')->put($pathLama, 'old-image');
    Storage::disk('public')->put($pathAudio, 'existing-audio');

    $itemChord = Chord::create([
        'name' => 'ReplaceDiagramChord',
        'pronunciation' => 'Replace Diagram Chord',
        'file_path' => $pathAudio,
    ]);
    ChordDiagram::create([
        'chord_id' => $itemChord->id,
        'file_path' => $pathLama,
    ]);

    $berkasBaru = UploadedFile::fake()->image('new-diagram.png');
    $respons = $this->actingAs($penggunaAdmin)->put("/chords/{$itemChord->id}", [
        'name' => 'ReplaceDiagramChord',
        'pronunciation' => 'Replace Diagram Chord',
        'diagram' => $berkasBaru,
    ]);

    $respons->assertRedirect();
    Storage::disk('public')->assertMissing($pathLama);
    Storage::disk('public')->assertExists($pathAudio);
    Queue::assertNotPushed(GenerateChordAudio::class);
    $diagramBaru = $itemChord->fresh()->diagrams()->first();
    expect($diagramBaru)->not->toBeNull();
    Storage::disk('public')->assertExists($diagramBaru->file_path);
});

test('deleting a chord still used in chord_placements is rejected and preserves its files', function () {
    Storage::fake('public');
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);

    $pathDiagram = 'chords/diagrams/in-use-chord.png';
    $pathAudio = 'chords/audio/inusechord.mp3';
    Storage::disk('public')->put($pathDiagram, 'fake-image');
    Storage::disk('public')->put($pathAudio, 'fake-audio');

    $itemChord = Chord::create([
        'name' => 'InUseChord',
        'pronunciation' => 'In Use Chord',
        'file_path' => $pathAudio,
    ]);
    ChordDiagram::create([
        'chord_id' => $itemChord->id,
        'file_path' => $pathDiagram,
    ]);

    $lagu = Song::create([
        'user_id' => $penggunaAdmin->id,
        'title' => 'Lagu Pemakai Chord',
        'bpm' => 100,
        'time_signature_numerator' => 4,
        'time_signature_denominator' => 4,
        'visibility' => 'public',
    ]);
    $itemSection = SongSection::create(['song_id' => $lagu->id, 'name' => 'Verse', 'sequence' => 1]);
    $itemBaris = LyricLine::create(['song_section_id' => $itemSection->id, 'line_number' => 1, 'content' => 'Baris uji']);
    ChordPlacement::create([
        'lyric_line_id' => $itemBaris->id,
        'chord_id' => $itemChord->id,
        'position' => 0,
        'start_beat' => 1,
    ]);

    $respons = $this->actingAs($penggunaAdmin)->delete("/chords/{$itemChord->id}");

    $respons->assertRedirect(route('chords.index'));
    $respons->assertSessionHas('error');
    $this->assertDatabaseHas('chords', ['id' => $itemChord->id]);
    Storage::disk('public')->assertExists($pathDiagram);
    Storage::disk('public')->assertExists($pathAudio);
});

test('regular user cannot delete a chord', function () {
    $pengguna = User::factory()->create(['role' => 'user']);
    $itemChord = Chord::create([
        'name' => 'SafeChord',
        'pronunciation' => 'Safe',
    ]);

    $respons = $this->actingAs($pengguna)->delete("/chords/{$itemChord->id}");

    $respons->assertStatus(403);
    $this->assertDatabaseHas('chords', [
        'id' => $itemChord->id,
    ]);
});

test('chord diagram upload enforces chord_diagram_max_mb config on create and update', function () {
    Storage::fake('public');
    Queue::fake();
    config()->set('chordcue.chord_diagram_max_mb', 1);

    $penggunaAdmin = User::factory()->create(['role' => 'admin']);
    $berkasTerlaluBesar = UploadedFile::fake()->image('oversized.png')->size(1500);

    $responsBuat = $this->actingAs($penggunaAdmin)->post('/chords', [
        'name' => 'OversizedCreate',
        'pronunciation' => 'Oversized Create',
        'diagram' => $berkasTerlaluBesar,
    ]);

    $responsBuat->assertSessionHasErrors(['diagram']);
    $this->assertDatabaseMissing('chords', ['name' => 'OversizedCreate']);

    $itemChord = Chord::create([
        'name' => 'ValidChordForDiagramLimit',
        'pronunciation' => 'Valid Chord',
    ]);

    $responsUbah = $this->actingAs($penggunaAdmin)->put("/chords/{$itemChord->id}", [
        'name' => 'ValidChordForDiagramLimit',
        'pronunciation' => 'Valid Chord',
        'diagram' => $berkasTerlaluBesar,
    ]);

    $responsUbah->assertSessionHasErrors(['diagram']);
});

test('updating a chord rejects symbols in pronunciation and only allows plain text', function () {
    Queue::fake();
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);
    $itemChord = Chord::create([
        'name' => 'UpdatePlainCheck',
        'pronunciation' => 'Update Plain Check',
    ]);

    $responsTidakValid = $this->actingAs($penggunaAdmin)->put("/chords/{$itemChord->id}", [
        'name' => 'UpdatePlainCheck',
        'pronunciation' => 'C# minor!',
    ]);

    $responsTidakValid->assertSessionHasErrors(['pronunciation']);
    expect($itemChord->fresh()->pronunciation)->toBe('Update Plain Check');

    $responsValid = $this->actingAs($penggunaAdmin)->put("/chords/{$itemChord->id}", [
        'name' => 'UpdatePlainCheck',
        'pronunciation' => 'C sharp minor',
    ]);

    $responsValid->assertSessionHasNoErrors();
    expect($itemChord->fresh()->pronunciation)->toBe('C sharp minor');
});

test('chord diagram upload rejects SVG files on create and update', function () {
    Storage::fake('public');
    Queue::fake();
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);

    $berkasSvg = UploadedFile::fake()->createWithContent(
        'malicious.svg',
        '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'
    );

    $responsBuat = $this->actingAs($penggunaAdmin)->post('/chords', [
        'name' => 'SvgBlockedCreate',
        'pronunciation' => 'Svg Blocked Create',
        'diagram' => $berkasSvg,
    ]);

    $responsBuat->assertSessionHasErrors(['diagram']);
    $this->assertDatabaseMissing('chords', ['name' => 'SvgBlockedCreate']);

    $itemChord = Chord::create([
        'name' => 'SvgBlockedUpdate',
        'pronunciation' => 'Svg Blocked Update',
    ]);

    $responsUbah = $this->actingAs($penggunaAdmin)->put("/chords/{$itemChord->id}", [
        'name' => 'SvgBlockedUpdate',
        'pronunciation' => 'Svg Blocked Update',
        'diagram' => $berkasSvg,
    ]);

    $responsUbah->assertSessionHasErrors(['diagram']);
    expect($itemChord->fresh()->diagrams()->count())->toBe(0);
});

test('creating a chord without diagram does not insert a dummy placeholder row in chord_diagrams', function () {
    Queue::fake();
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($penggunaAdmin)->post('/chords', [
        'name' => 'NoDummyRowChord',
        'pronunciation' => 'No Dummy Row Chord',
    ])->assertRedirect();

    $itemChord = Chord::where('name', 'NoDummyRowChord')->firstOrFail();
    expect($itemChord->diagrams()->count())->toBe(0);
    expect($itemChord->diagram_url)->toContain('No_Image_Available.jpg');
});

test('database foreign key restricts direct deletion of a chord still referenced by chord_placements', function () {
    $penggunaAdmin = User::factory()->create(['role' => 'admin']);
    $itemChord = Chord::create([
        'name' => 'FkRestrictedChord',
        'pronunciation' => 'Fk Restricted Chord',
    ]);
    $lagu = Song::create([
        'user_id' => $penggunaAdmin->id,
        'title' => 'Lagu Uji FK',
        'bpm' => 100,
        'time_signature_numerator' => 4,
        'time_signature_denominator' => 4,
        'visibility' => 'public',
    ]);
    $itemSection = SongSection::create(['song_id' => $lagu->id, 'name' => 'Verse', 'sequence' => 1]);
    $itemBaris = LyricLine::create(['song_section_id' => $itemSection->id, 'line_number' => 1, 'content' => 'Baris uji FK']);
    ChordPlacement::create([
        'lyric_line_id' => $itemBaris->id,
        'chord_id' => $itemChord->id,
        'position' => 0,
        'start_beat' => 1,
    ]);

    expect(fn () => $itemChord->delete())->toThrow(\Illuminate\Database\QueryException::class);
    $this->assertDatabaseHas('chords', ['id' => $itemChord->id]);
});

test('GenerateChordAudio job with default php driver synthesizes via afaya/edge-tts and writes to configured disk', function () {
    Storage::fake('public');
    config([
        'tts.driver' => 'php',
        'tts.voice' => 'id-ID-ArdiNeural',
        'tts.rate' => '+5%',
        'tts.timeout' => 30,
        'tts.disk' => 'public',
        'tts.directory' => 'chords/audio',
    ]);

    $itemChord = Chord::create([
        'name' => 'F#m7',
        'pronunciation' => 'Fis minor tujuh',
        'file_path' => null,
    ]);

    $dataTertangkap = [];

    $pekerjaanAudio = new class($itemChord->id, true, $dataTertangkap) extends GenerateChordAudio {
        /** @var array<string, mixed> */
        public array $referensiTertangkap;

        public function __construct(int $idChord, bool $paksaBuatUlang, array &$dataTertangkap)
        {
            parent::__construct($idChord, $paksaBuatUlang);
            $this->referensiTertangkap = &$dataTertangkap;
        }

        protected function createEdgeTtsClient(array $opsiTts): \Afaya\EdgeTTS\Service\EdgeTTS
        {
            $dataTertangkap = &$this->referensiTertangkap;
            $dataTertangkap['client_options'] = $opsiTts;

            return new class($opsiTts, $dataTertangkap) extends \Afaya\EdgeTTS\Service\EdgeTTS {
                /** @var array<string, mixed> */
                private array $referensiTertangkap;

                public function __construct(array $opsiTts, array &$dataTertangkap)
                {
                    parent::__construct($opsiTts);
                    $this->referensiTertangkap = &$dataTertangkap;
                }

                public function synthesize(string $teksTts, string $suaraTts = \Afaya\EdgeTTS\Config\Constants::DEFAULT_VOICE, array $opsiTts = []): void
                {
                    $this->referensiTertangkap['text'] = $teksTts;
                    $this->referensiTertangkap['voice'] = $suaraTts;
                    $this->referensiTertangkap['options'] = $opsiTts;
                }

                public function toRaw(): string
                {
                    return "ID3-FAKE-MP3-BYTES-FOR-TEST";
                }
            };
        }
    };

    $pekerjaanAudio->handle();

    expect($dataTertangkap['text'])->toBe('Fis minor tujuh');
    expect($dataTertangkap['voice'])->toBe('id-ID-ArdiNeural');
    expect($dataTertangkap['options']['rate'])->toBe('+5%');
    expect($dataTertangkap['client_options']['timeout'])->toBe(30);

    $pathHarapan = 'chords/audio/fkresm7.mp3';
    expect($itemChord->fresh()->file_path)->toBe($pathHarapan);
    Storage::disk('public')->assertExists($pathHarapan);
    expect(Storage::disk('public')->get($pathHarapan))->toBe('ID3-FAKE-MP3-BYTES-FOR-TEST');
});

test('GenerateChordAudio job with php driver throws RuntimeException on EdgeTTS failure and keeps file_path null', function () {
    Storage::fake('public');
    config([
        'tts.driver' => 'php',
        'tts.tries' => 1,
        'tts.disk' => 'public',
        'tts.directory' => 'chords/audio',
    ]);

    $itemChord = Chord::create([
        'name' => 'FailTtsChord',
        'pronunciation' => 'Fail Tts Chord',
        'file_path' => null,
    ]);

    $pekerjaanAudio = new class($itemChord->id, true) extends GenerateChordAudio {
        protected function createEdgeTtsClient(array $opsiTts): \Afaya\EdgeTTS\Service\EdgeTTS
        {
            return new class($opsiTts) extends \Afaya\EdgeTTS\Service\EdgeTTS {
                public function synthesize(string $teksTts, string $suaraTts = \Afaya\EdgeTTS\Config\Constants::DEFAULT_VOICE, array $opsiTts = []): void
                {
                    throw new \Afaya\EdgeTTS\Exception\EdgeTTSException('Simulasi gagal koneksi Edge TTS');
                }
            };
        }
    };

    expect(fn () => $pekerjaanAudio->handle())
        ->toThrow(\RuntimeException::class, 'edge-tts (php) gagal untuk chord FailTtsChord: Simulasi gagal koneksi Edge TTS');

    expect($itemChord->fresh()->file_path)->toBeNull();
});
