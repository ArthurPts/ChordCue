<?php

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

    $this->artisUji = Artist::create(['name' => 'Payung Teduh']);

    $this->pemilikLagu = User::create([
        'username'   => 'pemilik_lagu',
        'email'      => 'pemilik@example.com',
        'password'   => bcrypt('password'),
        'role'       => 'user',
        'song_limit' => 5,
    ]);

    $this->penggunaLain = User::create([
        'username'   => 'user_lain',
        'email'      => 'userlain@example.com',
        'password'   => bcrypt('password'),
        'role'       => 'user',
        'song_limit' => 5,
    ]);

    $this->penggunaAdmin = User::create([
        'username'   => 'admin_player',
        'email'      => 'adminplayer@example.com',
        'password'   => bcrypt('password'),
        'role'       => 'admin',
        'song_limit' => 99,
    ]);

    $this->chordC = Chord::create([
        'name'          => 'C',
        'pronunciation' => 'C',
        'file_path'     => 'chords/audio/c.mp3',
    ]);
    Storage::disk('public')->put('chords/audio/c.mp3', 'dummy-c-audio');

    $this->chordG = Chord::create([
        'name'          => 'G',
        'pronunciation' => 'G',
        'file_path'     => 'chords/audio/g.mp3',
    ]);
    Storage::disk('public')->put('chords/audio/g.mp3', 'dummy-g-audio');

    // Lagu publik lengkap dengan backing track dan chord
    Storage::disk('public')->put('songs/audio/resah.mp3', 'dummy backing track');
    $this->laguPublik = Song::create([
        'user_id'                    => $this->pemilikLagu->id,
        'artist_id'                  => $this->artisUji->id,
        'title'                      => 'Resah',
        'default_key'                => 'C',
        'bpm'                        => 85,
        'time_signature_numerator'   => 4,
        'time_signature_denominator' => 4,
        'visibility'                 => 'public',
        'backing_track_path'         => 'songs/audio/resah.mp3',
        'backing_track_offset'       => 2.500,
    ]);

    // Section, lyric line, dan placement lengkap untuk publicSong
    $itemSection = SongSection::create([
        'song_id'  => $this->laguPublik->id,
        'name'     => 'Bait 1',
        'sequence' => 1,
    ]);

    $itemBaris = LyricLine::create([
        'song_section_id' => $itemSection->id,
        'line_number'     => 1,
        'content'         => 'Aku berjalan menyusuri malam',
    ]);

    ChordPlacement::create([
        'lyric_line_id' => $itemBaris->id,
        'chord_id'      => $this->chordC->id,
        'position'      => 0,
        'start_beat'    => 1,
    ]);

    ChordPlacement::create([
        'lyric_line_id' => $itemBaris->id,
        'chord_id'      => $this->chordG->id,
        'position'      => 12,
        'start_beat'    => 5,
    ]);

    // Lagu privat milik owner tanpa section/lirik sama sekali
    $this->laguKosong = Song::create([
        'user_id'                    => $this->pemilikLagu->id,
        'artist_id'                  => $this->artisUji->id,
        'title'                      => 'Lagu Kosong',
        'default_key'                => 'G',
        'bpm'                        => 110,
        'time_signature_numerator'   => 3,
        'time_signature_denominator' => 4,
        'visibility'                 => 'private',
        'backing_track_path'         => null,
        'backing_track_offset'       => null,
    ]);

    // Lagu dengan lirik tapi TANPA penempatan chord sama sekali
    $this->laguLirikSaja = Song::create([
        'user_id'                    => $this->pemilikLagu->id,
        'artist_id'                  => $this->artisUji->id,
        'title'                      => 'Menuju Senja',
        'default_key'                => 'D',
        'bpm'                        => 95,
        'time_signature_numerator'   => 4,
        'time_signature_denominator' => 4,
        'visibility'                 => 'public',
        'backing_track_path'         => null,
        'backing_track_offset'       => null,
    ]);

    $sectionSenja = SongSection::create([
        'song_id'  => $this->laguLirikSaja->id,
        'name'     => 'Intro Lirik',
        'sequence' => 1,
    ]);

    LyricLine::create([
        'song_section_id' => $sectionSenja->id,
        'line_number'     => 1,
        'content'         => 'Bersama angin malam kutuliskan kata',
    ]);
    LyricLine::create([
        'song_section_id' => $sectionSenja->id,
        'line_number'     => 2,
        'content'         => 'Menanti senja yang tak kunjung tiba',
    ]);
});

test('tamu (guest) dapat mengakses halaman player lagu publik', function () {
    $respons = $this->get(route('songs.show', $this->laguPublik));

    $respons->assertStatus(200);
    $respons->assertSee('Resah');
    $respons->assertSee('Payung Teduh');
    $respons->assertSee('Putar');
    $respons->assertSee('Berhenti');
    $respons->assertSee('Tempo Sesi (BPM)');
    $respons->assertSee('Transpose Sesi');
});

test('tamu (guest) ditolak (403) saat mengakses halaman player lagu privat', function () {
    $respons = $this->get(route('songs.show', $this->laguKosong));

    $respons->assertStatus(403);
});

test('pengguna bukan pemilik ditolak (403) saat mengakses halaman player lagu privat orang lain', function () {
    $respons = $this->actingAs($this->penggunaLain)->get(route('songs.show', $this->laguKosong));

    $respons->assertStatus(403);
});

test('pemilik lagu dapat mengakses halaman player lagu privat miliknya', function () {
    $respons = $this->actingAs($this->pemilikLagu)->get(route('songs.show', $this->laguKosong));

    $respons->assertStatus(200);
    $respons->assertSee('Lagu Kosong');
    $respons->assertSee('Privat');
    $respons->assertSee('Edit Lagu');
});

test('administrator dapat mengakses halaman player lagu privat milik pengguna lain', function () {
    $respons = $this->actingAs($this->penggunaAdmin)->get(route('songs.show', $this->laguKosong));

    $respons->assertStatus(200);
    $respons->assertSee('Lagu Kosong');
    $respons->assertSee('Edit Lagu');
});

test('halaman player merender metrik musik, informasi offset dengan satuan ms, dan kontrol tape deck dengan benar', function () {
    $respons = $this->get(route('songs.show', $this->laguPublik));

    $respons->assertStatus(200);

    // Verifikasi metrik musik dan offset aktif
    $respons->assertSee('85');
    $respons->assertSee('4/4');
    $respons->assertSee('Offset Backing Track:');
    $respons->assertSee('+2500 ms (+2.500s)');
    $respons->assertSee('Offset Aba-aba:');
    $respons->assertSee('1000 ms');

    // Verifikasi kontrol tape deck
    $respons->assertSee('Putar');
    $respons->assertSee('Berhenti');
    $respons->assertSee('Metronom');
    $respons->assertSee('Suara Chord');
    $respons->assertSee('Musik Pengiring');
    $respons->assertSee('playerChordSheet');
});

test('informasi offset tetap ditampilkan dengan jelas pada lagu tanpa file backing track', function () {
    $respons = $this->get(route('songs.show', $this->laguLirikSaja));

    $respons->assertStatus(200);
    $respons->assertSee('Offset Backing Track:');
    $respons->assertSee('0 ms (0.000s)');
    $respons->assertSee('Offset Aba-aba:');
    $respons->assertSee('1000 ms');
});

test('lirik tampil kontras putih terang pada tema gelap tanpa benturan class text-base', function () {
    $kontenView = file_get_contents(resource_path('views/songs/player.blade.php'));

    // Pastikan tidak ada token invalid text-base yang berubah menjadi warna gelap #0A0F1A
    expect($kontenView)->not->toContain('text-base');
    expect($kontenView)->not->toContain('sm:text-base');

    // Pastikan lirik memakai warna kontras putih dan ukuran font token resmi
    $respons = $this->get(route('songs.show', $this->laguLirikSaja));
    $respons->assertStatus(200);
    $respons->assertSee('text-title text-white', false);
});

test('lagu dengan lirik tetapi tanpa chord placements tetap menampilkan lirik utuh dan menonaktifkan fitur chord tanpa pesan ganda', function () {
    $respons = $this->get(route('songs.show', $this->laguLirikSaja));

    $respons->assertStatus(200);

    // 1. Lirik TETAP tampil dan tidak disembunyikan
    $respons->assertSee('Intro Lirik');
    $respons->assertSee('Bersama angin malam kutuliskan kata');
    $respons->assertSee('Menanti senja yang tak kunjung tiba');

    // 2. Pesan panjang tidak digandakan dalam kartu lirik; ditempatkan di status utama (player.js) menggantikan "Chord belum lengkap"
    $kontenPlayerJs = file_get_contents(resource_path('js/alpine/player.js'));
    expect($kontenPlayerJs)->toContain('Lagu ini belum memiliki penempatan chord yang lengkap. Pemutaran aba-aba chord dinonaktifkan.');
    expect($kontenPlayerJs)->not->toContain("'Chord belum lengkap'");

    $kontenBladePlayer = file_get_contents(resource_path('views/songs/player.blade.php'));
    expect($kontenBladePlayer)->not->toContain('Chord belum lengkap');

    // 3. Kontrol Suara Chord dinonaktifkan dan Putar dimulai dalam keadaan disabled
    $respons->assertSee(':disabled="!punyaPenempatanLengkap || apakahAudioChordTakTersedia"', false);
    $respons->assertSee(':disabled="tombolPutarNonaktif"', false);
});

test('slider bpm menyelaraskan progress fill (0..200) secara presisi dengan range thumb (40..240)', function () {
    $respons = $this->get(route('songs.show', $this->laguLirikSaja));

    $respons->assertStatus(200);
    // Pastikan <progress> memakai rentang 0..200 dan offset nilai bpmSesi - 40 agar tidak meleset dari bullet range
    $respons->assertSee('max="200"', false);
    $respons->assertSee(':value="Math.max(0, bpmSesi - 40)"', false);
    $respons->assertSee('value="55"', false); // 95 - 40 = 55 untuk BPM 95

    $kontenBladePlayer = file_get_contents(resource_path('views/songs/player.blade.php'));
    expect($kontenBladePlayer)->not->toContain('<progress class="ui-progress" min="40"');
});

test('metronom tetap dapat diputar meski lagu belum memiliki penempatan chord, sementara chorded song tetap mewajibkan audio chord siap', function () {
    $kontenMesinAudioJs = file_get_contents(resource_path('js/audio/audio-engine.js'));
    $kontenPlayerJs = file_get_contents(resource_path('js/alpine/player.js'));

    // Pastikan MesinAudio memiliki penjagaan bisaDiputar() sebelum memulai playback/metronom
    expect($kontenMesinAudioJs)->toContain('bisaDiputar()');
    expect($kontenMesinAudioJs)->toContain('if (!this.bisaDiputar())');
    expect($kontenMesinAudioJs)->toContain('if (!this.konteksAudio || !this.sedangMemutar) return;');
    expect($kontenMesinAudioJs)->toContain('this.gainMetronom.gain.setValueAtTime(this.apakahMetronomBisu ? 0 : 1, waktuSekarang)');

    // Pastikan mode metronom kontinyu tersedia saat tidak ada chord maupun backing track
    expect($kontenMesinAudioJs)->toContain('apakahMetronomKontinyu');
    expect($kontenMesinAudioJs)->toContain('jumlahPenempatanLengkap');

    // Pastikan kebijakan degradasi anggun: gagal audio chord / backing track menonaktifkan jalurnya tanpa memblokir tombol Putar
    expect($kontenMesinAudioJs)->toContain('apakahBackingTrackGagal');
    expect($kontenMesinAudioJs)->toContain('apakahAudioChordTakTersedia');
    expect($kontenMesinAudioJs)->toContain('daftarUrlGagal');

    // Pastikan player.js mengelola kesiapan audio, polling timeout, dan degradasi anggun tanpa memblokir metronom/auto-scroll
    expect($kontenPlayerJs)->toContain('!this.siapDiputar');
    expect($kontenPlayerJs)->toContain('this.apakahBackingTrackGagal');
    expect($kontenPlayerJs)->toContain('this.apakahAudioChordTakTersedia');

    // Pastikan metronom menggunakan sintesis Web Audio OscillatorNode secara offline tanpa ketergantungan file eksternal
    expect($kontenMesinAudioJs)->toContain('createOscillator()');
});

test('lagu tanpa lirik sama sekali menampilkan empty state lirik yang tepat', function () {
    $respons = $this->actingAs($this->pemilikLagu)->get(route('songs.show', $this->laguKosong));

    $respons->assertStatus(200);
    $respons->assertSee('Belum Ada Lirik');
    $respons->assertSee('Buka Editor Lagu');
});

test('kartu lagu di katalog publik dan lagu saya mengarah ke route player songs.show', function () {
    // Di homepage / katalog
    $responsBeranda = $this->get(route('home'));
    $responsBeranda->assertStatus(200);
    $responsBeranda->assertSee(route('songs.show', $this->laguPublik));

    // Di my songs
    $responsLaguSaya = $this->actingAs($this->pemilikLagu)->get(route('my.songs'));
    $responsLaguSaya->assertStatus(200);
    $responsLaguSaya->assertSee(route('songs.show', $this->laguPublik));
});

test('timeline yang dikonsumsi player menampilkan chord berposisi meski start_beat null dan menjaga hasCompletePlacements untuk audio', function () {
    // Tambahkan placement dari Simple Editor (sudah punya position, start_beat masih null)
    $itemSection = $this->laguPublik->sections()->first();
    $itemBaris = $itemSection->lines()->first();

    ChordPlacement::create([
        'lyric_line_id' => $itemBaris->id,
        'chord_id'      => $this->chordC->id,
        'position'      => 5,
        'start_beat'    => null,
    ]);

    // Placement tanpa position sama sekali tetap tidak tampil di lirik player
    ChordPlacement::create([
        'lyric_line_id' => $itemBaris->id,
        'chord_id'      => $this->chordC->id,
        'position'      => null,
        'start_beat'    => 9,
    ]);

    $respons = $this->get(route('songs.timeline', $this->laguPublik));
    $respons->assertStatus(200);

    $dataRespons = $respons->json();
    expect($dataRespons['song']['backing_track_offset'])->toEqual(2.500);
    expect($dataRespons['song']['backing_track']['offset'])->toEqual(2.500);

    // Seluruh 3 placement yang memiliki position (0, 5, 12) tampil urut position
    $daftarPenempatan = $dataRespons['sections'][0]['lines'][0]['placements'];
    expect($daftarPenempatan)->toHaveCount(3);
    expect($daftarPenempatan[0]['position'])->toEqual(0);
    expect($daftarPenempatan[0]['start_beat'])->toEqual(1);
    expect($daftarPenempatan[1]['position'])->toEqual(5);
    expect($daftarPenempatan[1]['start_beat'])->toBeNull();
    expect($daftarPenempatan[2]['position'])->toEqual(12);
    expect($daftarPenempatan[2]['start_beat'])->toEqual(5);

    // punyaPenempatanLengkap tetap mengecek start_beat !== null agar chord tanpa beat tidak dianggap siap bersuara
    $kontenPlayerJs = file_get_contents(resource_path('js/alpine/player.js'));
    expect($kontenPlayerJs)->toContain('itemPenempatan.position !== null && itemPenempatan.start_beat !== null');
});

test('transpose sesi di timeline player tidak mengubah data default_key lagu di database', function () {
    Queue::fake();

    expect($this->laguPublik->default_key)->toEqual('C');

    $respons = $this->get(route('songs.timeline', ['lagu' => $this->laguPublik, 'transpose' => 2]));
    $respons->assertStatus(200);

    $dataRespons = $respons->json();
    expect($dataRespons['song']['key'])->toEqual('D');
    expect($dataRespons['transpose'])->toEqual(2);

    // Verifikasi database tidak tersentuh
    $this->laguPublik->refresh();
    expect($this->laguPublik->default_key)->toEqual('C');

    // Pastikan tidak ada file MP3 chord hasil transpose yang tersisa di disk uji
    Storage::disk('public')->deleteDirectory('chords/audio');
});

test('seluruh teks antarmuka player menggunakan Bahasa Indonesia murni tanpa fungsi translasi', function () {
    $kontenView = file_get_contents(resource_path('views/songs/player.blade.php'));

    // Pastikan tidak ada fungsi lokalisasi __() atau {{ __('...') }}
    expect($kontenView)->not->toContain('__(');
    expect($kontenView)->not->toContain('@lang(');

    // Pastikan copy Bahasa Indonesia hadir
    expect($kontenView)->toContain('Kembali ke Katalog Lagu');
    expect($kontenView)->toContain('Putar');
    expect($kontenView)->toContain('Berhenti');
    expect($kontenView)->toContain('Tempo Sesi (BPM)');
    expect($kontenView)->toContain('Transpose Sesi');
    expect($kontenView)->toContain('Suara Chord');
    expect($kontenView)->toContain('Musik Pengiring');
});

test('konfigurasi disk public memakai path relatif /storage agar bebas error CORS lintas port localhost', function () {
    expect(config('filesystems.disks.public.url'))->toBe('/storage');

    $respons = $this->getJson(route('songs.timeline', $this->laguPublik));
    $respons->assertOk();

    $dataRespons = $respons->json();
    expect($dataRespons['song']['backing_track']['url'])->toStartWith('/storage/');
    expect($dataRespons['sections'][0]['lines'][0]['placements'][0]['chord']['audio_url'])->toStartWith('/storage/');
});

test('player memasangkan unit chord di atas potongan lirik presisi dan AudioEngine menunda AudioContext hingga klik Putar', function () {
    $kontenView = file_get_contents(resource_path('views/songs/player.blade.php'));
    $kontenPlayerJs = file_get_contents(resource_path('js/alpine/player.js'));
    $kontenMesinJs = file_get_contents(resource_path('js/audio/audio-engine.js'));

    // Chord dan lirik dirender dalam unit vertikal berpasangan tanpa spasi terpisah yang menggeser posisi
    expect($kontenView)->toContain('susunUnitBarisUntukId');
    expect($kontenView)->toContain('ambilKelasPotonganLirik');
    expect($kontenPlayerJs)->toContain('susunUnitBaris(itemBaris)');

    // Sticky Tape Deck + indikator Bar/Beat + strip LED selalu tampil
    expect($kontenView)->toContain('Birama <strong');
    expect($kontenView)->toContain('Beat <strong');

    // MesinAudio mendownload ArrayBuffer saat preload dan baru membuat AudioContext pada putar()
    expect($kontenMesinJs)->toContain('ambilBufferAudio(');
    expect($kontenMesinJs)->toContain('pastikanBufferTerdekode()');

    // Penjadwalan hardware presisi: await resume() sebelum t0, hitungWaktuJadwalChord (Tbeat - D_speech - cue_margin_ms), clamp ke batasMulaiMinimal, dan rAF visual sync
    expect($kontenMesinJs)->toContain('await this.konteksAudio.resume()');
    expect($kontenMesinJs)->toContain('export function hitungWaktuJadwalChord(');
    expect($kontenMesinJs)->toContain('Math.max(waktuMulaiIdeal, batasMulaiMinimal)');
    expect($kontenMesinJs)->toContain('requestAnimationFrame(() => this.jalankanLoopVisual())');
});

test('sinkronisasi offset, deteksi akhir ucapan TTS, dan konfigurasi threshold/trim/cue_margin terhubung ke player serta lirik tetap putih', function () {
    $kontenView = file_get_contents(resource_path('views/songs/player.blade.php'));
    $kontenPlayerJs = file_get_contents(resource_path('js/alpine/player.js'));
    $kontenMesinJs = file_get_contents(resource_path('js/audio/audio-engine.js'));

    // 1. Konfigurasi cue_margin_ms (1000 ms), speech_silence_threshold_db (-40 dBFS) & chord_cue_trim_ms diteruskan ke JS Player
    expect(config('chordcue.cue_margin_ms'))->toBe(1000);
    expect(config('chordcue.speech_silence_threshold_db'))->toBe(-40.0);
    expect(config('chordcue.chord_cue_trim_ms'))->toBe(0);
    expect($kontenView)->toContain('cueMarginMs:');
    expect($kontenView)->toContain('speechSilenceThresholdDb:');
    expect($kontenView)->toContain('chordCueTrimMs:');

    // 2. Teks lirik tidak berubah warna saat pergantian chord
    expect($kontenPlayerJs)->toContain('ambilKelasPotonganLirik(idPenempatan)');
    expect($kontenPlayerJs)->toContain("return 'text-white';");
    expect($kontenPlayerJs)->not->toContain("return 'text-ink-secondary';");
    expect($kontenPlayerJs)->not->toContain('border-b-2 border-accent');

    // 3. Fungsi murni hitungAnchorWaktu & ukurAkhirUcapan terhubung ke MesinAudio
    expect($kontenMesinJs)->toContain('export function ukurAkhirUcapan(');
    expect($kontenMesinJs)->toContain('export function hitungAnchorWaktu(');
    expect($kontenMesinJs)->toContain('ambilDurasiAbaAbaEfektif(');
    expect($kontenMesinJs)->toContain('this.sumberBackingAktif.start(waktuAudioMulaiBacking, offsetBufferBacking);');
});

test('player menampilkan tanda "-" sebagai fallback saat artist atau default_key NULL/kosong tanpa mengubah database', function () {
    $laguTanpaArtisDanKunci = Song::create([
        'user_id'                    => $this->pemilikLagu->id,
        'title'                      => 'Lagu Polos Tanpa Metadata',
        'artist_id'                  => null,
        'default_key'                => null,
        'bpm'                        => 100,
        'time_signature_numerator'   => 4,
        'time_signature_denominator' => 4,
        'visibility'                 => 'public',
    ]);

    $respons = $this->get(route('songs.show', $laguTanpaArtisDanKunci));
    $respons->assertStatus(200);
    $respons->assertSee('Lagu Polos Tanpa Metadata');
    $respons->assertDontSee('Artis Tidak Diketahui');
    $respons->assertSee("initialKey: '-'", false);
    $respons->assertSee('<p class="text-body text-ink-secondary font-medium mt-4">' . "\n" . '                    -' . "\n" . '                </p>', false);

    // Timeline API mengembalikan null untuk artist & key kosong (fallback '-' hanya di layer tampilan Player)
    $responsTimeline = $this->getJson(route('songs.timeline', $laguTanpaArtisDanKunci));
    $responsTimeline->assertOk()
        ->assertJsonPath('song.artist', null)
        ->assertJsonPath('song.key', null);

    // Pastikan DB tetap NULL dan tidak pernah diisi '-'
    $dataSegar = $laguTanpaArtisDanKunci->fresh();
    expect($dataSegar->artist_id)->toBeNull();
    expect($dataSegar->default_key)->toBeNull();
});

test('konfigurasi env timeout, tries, dan interval polling player tersinkronisasi di seluruh komponen', function () {
    expect(config('tts.tries'))->toBe(3);
    expect(config('tts.timeout'))->toBe(60);
    expect(config('tts.job_timeout'))->toBe(90);
    expect(config('chordcue.player_poll_interval_seconds'))->toBe(3);
    expect(config('chordcue.player_poll_timeout_seconds'))->toBe(60);

    config([
        'tts.tries' => 5,
        'tts.job_timeout' => 150,
        'chordcue.player_poll_interval_seconds' => 4,
        'chordcue.player_poll_timeout_seconds' => 90,
    ]);

    $pekerjaanAudio = new \App\Jobs\GenerateChordAudio(1);
    expect($pekerjaanAudio->tries)->toBe(5);
    expect($pekerjaanAudio->timeout)->toBe(150);

    $respons = $this->get(route('songs.show', $this->laguPublik));
    $respons->assertOk();
    $respons->assertSee('pollIntervalSeconds: 4', false);
    $respons->assertSee('pollTimeoutSeconds: 90', false);
});
