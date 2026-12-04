# 16 — Indeks File, Function, dan Peta Hubungan Kode

Referensi cepat lokasi file, signature function/method aktual, parameter, tipe kembalian, dan peta ketergantungan di seluruh repositori **ChordCue**.

---

## 10.1 Indeks File Utama

| File | Fungsi Utama | Bab Terkait |
|---|---|---|
| `bootstrap/app.php` | Entrypoint konfigurasi routing dan pendaftaran alias middleware `'admin'` | [Bab 04](04-arsitektur-dan-struktur-proyek.md), [Bab 07](07-backend-dan-routing.md) |
| `routes/web.php` | Seluruh rute publik, katalog, player, editor, API placement/audio, dan panel admin | [Bab 07](07-backend-dan-routing.md), [Manajemen Lagu](fitur/manajemen-lagu.md) |
| `routes/auth.php` | Rute autentikasi Laravel Breeze (register, login, reset password, profil) | [Autentikasi](fitur/authentication.md) |
| `app/Http/Middleware/EnsureUserIsAdmin.php` | Menolak user non-admin pada rute admin dengan status HTTP `403` | [Bab 07](07-backend-dan-routing.md), [Panel Admin](fitur/fitur-lainnya.md) |
| `app/Policies/SongPolicy.php` | Aturan otorisasi `view`, `update`, `delete` pada model `Song` | [Bab 07](07-backend-dan-routing.md) |
| `app/Http/Controllers/SongController.php` | Player view, buat lagu (+ cek kuota), editor view (`simple`/`beat`), update metadata, hapus lagu | [Manajemen Lagu](fitur/manajemen-lagu.md), [Editor](fitur/editor-lagu.md) |
| `app/Http/Controllers/SongTimelineController.php` | JSON `/songs/{song}/timeline` + transpose `-11..+11` + auto-create chord + dispatch TTS | [Timeline](fitur/timeline-dan-beat.md), [Transpose](fitur/chord-dan-transpose.md) |
| `app/Http/Controllers/SongAudioController.php` | Upload MP3, hapus backing track, dan update `backing_track_offset` | [Editor Lagu](fitur/editor-lagu.md) |
| `app/Http/Controllers/ChordPlacementController.php` | CRUD atomik placement (`store`, `update`, `release`, `destroy`) dengan deteksi konflik `409` | [Bab 06](06-alur-kerja-aplikasi.md), [Editor](fitur/editor-lagu.md) |
| `app/Http/Controllers/SongSectionController.php` | CRUD section lagu + re-numbering `sequence` | [Editor Lagu](fitur/editor-lagu.md) |
| `app/Http/Controllers/LyricLineController.php` | CRUD baris lirik + penanganan placement terpotong saat teks memendek | [Editor Lagu](fitur/editor-lagu.md) |
| `app/Http/Controllers/ChordController.php` | Pustaka chord `/chords` (25/hal), CRUD chord & diagram Admin, re-generate audio | [Chord & Transpose](fitur/chord-dan-transpose.md) |
| `app/Http/Controllers/UserController.php` | Kelola pengguna Admin (`index`, `update` role & `song_limit`, `destroy` dengan proteksi akun sendiri) | [Panel Admin](fitur/fitur-lainnya.md) |
| `app/Http/Controllers/ArtistController.php` | CRUD artis Admin (tolak hapus jika masih punya lagu) | [Panel Admin](fitur/fitur-lainnya.md) |
| `app/Http/Controllers/CategoryController.php` | CRUD kategori Admin 3 tab (`genre`, `mood`, `location`) + `detach()` | [Panel Admin](fitur/fitur-lainnya.md) |
| `app/Http/Controllers/ProfileController.php` | Edit profil dan hapus akun sendiri (`deleteWithSongs`) | [Autentikasi](fitur/authentication.md) |
| `app/Services/ChordTransposer.php` | Penguraian simbol chord, pergeseran 12 semitone, ekstraksi root | [Chord & Transpose](fitur/chord-dan-transpose.md) |
| `app/Services/BeatGridBuilder.php` | Penyusunan grid birama global untuk render awal Beat Editor | [Timeline & Beat](fitur/timeline-dan-beat.md) |
| `app/Services/PronunciationGenerator.php` | Konversi notasi chord ke pelafalan Bahasa Indonesia + lapisan `tts_respelling` | [Text-to-Speech](fitur/text-to-speech.md) |
| `app/Jobs/GenerateChordAudio.php` | Job antrean TTS pemanggil `edge-tts` dan penyimpan MP3 ke disk publik | [Text-to-Speech](fitur/text-to-speech.md) |
| `app/Console/Commands/*.php` | `ServeAllCommand`, `GenerateChordAudioCommand`, `RegenerateChordPronunciationCommand` | [Text-to-Speech](fitur/text-to-speech.md), [Deployment](12-deployment-dan-server.md) |
| `resources/js/app.js` | Mendaftarkan komponen Alpine (`chordsheetPlayer`, `simpleEditor`, `beatEditor`) | [Bab 08](08-frontend-dan-interaksi.md) |
| `resources/js/alpine/editor-shared.js` | Mixin editor bersama (AJAX `requestJson`, metadata, preview MP3, offset) | [Bab 08](08-frontend-dan-interaksi.md), [Editor](fitur/editor-lagu.md) |
| `resources/js/alpine/simple-editor.js` | State & drag-and-drop berbasis karakter (`position`) | [Editor Lagu](fitur/editor-lagu.md) |
| `resources/js/alpine/beat-editor.js` | State grid birama (`buildBeatGrid`) & drag-and-drop ketukan (`start_beat`) | [Editor](fitur/editor-lagu.md), [Timeline](fitur/timeline-dan-beat.md) |
| `resources/js/alpine/player.js` | State UI halaman Player, fetch timeline, polling audio, kontrol BPM/transpose/mute | [Audio Player](fitur/audio-player.md) |
| `resources/js/audio/audio-engine.js` | Mesin Web Audio API (RMS, anchor timing, preload/decode opsional TTS, jadwal bunyi) | [Audio Player](fitur/audio-player.md) |
| `resources/js/player/auto-scroll.js` | Kontrol gulir otomatis Opsi C berbasis `requestAnimationFrame` | [Audio Player](fitur/audio-player.md) |
| `config/{chordcue,tts,pronunciation}.php` | Pengaturan aplikasi, edge-tts, dan kamus pelafalan | [Bab 12](12-deployment-dan-server.md), [TTS](fitur/text-to-speech.md) |

---

## 10.2 Indeks Function dan Method Penting (Diverifikasi dari Source Code)

### A. Backend (PHP)

| Nama Function / Method | Lokasi File & Baris | Parameter Aktual | Return Type | Fungsi |
|---|---|---|---|---|
| `EnsureUserIsAdmin::handle` | `app/Http/Middleware/EnsureUserIsAdmin.php` L18–25 | `(Request $request, Closure $next)` | `Response` | Memastikan user memiliki `role === 'admin'`, atau abort `403` |
| `SongPolicy::view` | `app/Policies/SongPolicy.php` L30–43 | `(?User $user, Song $song)` | `bool` | Izinkan lagu `public`, atau `private` bagi pemilik/admin |
| `SongPolicy::update` / `delete` | `app/Policies/SongPolicy.php` L53–69 | `(User $user, Song $song)` | `bool` | Mengizinkan pemilik lagu atau admin |
| `Song::deleteWithFiles` | `app/Models/Song.php` L46–53 | `()` | `void` | Hapus file `backing_track_path` di disk `public`, lalu hapus model |
| `Chord::getAudioUrlAttribute` | `app/Models/Chord.php` L47–61 | `()` | `?string` | Mengembalikan URL audio jika `file_path` ada di disk `tts.disk`, atau `null` |
| `Chord::deleteWithFiles` | `app/Models/Chord.php` L86–103 | `()` | `void` | Tolak jika dipakai placement; hapus diagram, file MP3, dan record |
| `ChordDiagram::deleteWithFiles` | `app/Models/ChordDiagram.php` L40–51 | `()` | `void` | Hapus gambar (kecuali placeholder default) lalu hapus record |
| `User::deleteWithSongs` | `app/Models/User.php` L60–67 | `()` | `void` | Hapus semua lagu milik user (`deleteWithFiles()`), lalu hapus user |
| `SongController::show` | `app/Http/Controllers/SongController.php` L29–53 | `(Song $song)` | `View` | Render `songs.player` setelah otorisasi dan eager loading |
| `SongController::store` | `app/Http/Controllers/SongController.php` L62–118 | `(Request $request)` | `RedirectResponse` | Validasi (`title` max 120), cek kuota, buat artis jika perlu, simpan lagu |
| `SongController::editorSimple` | `app/Http/Controllers/SongController.php` L131–141 | `(Song $song)` | `View` | Render `songs.editor-simple` dengan placement urut `position` |
| `SongController::editorBeat` | `app/Http/Controllers/SongController.php` L151–163 | `(Song $song, BeatGridBuilder $beatGridBuilder)` | `View` | Render `songs.editor-beat` beserta `$beatGrid` dari `BeatGridBuilder` |
| `SongController::update` | `app/Http/Controllers/SongController.php` L296–411 | `(Request $request, Song $song)` | `JsonResponse\|RedirectResponse` | Perbarui metadata, upload backing MP3 opsional, dan `sync` kategori |
| `SongTimelineController::show` | `app/Http/Controllers/SongTimelineController.php` L39–196 | `(Request $request, Song $song)` | `JsonResponse` | Susun timeline JSON, transpose `-11..+11`, auto-create chord, cek `audio_ready` |
| `SongAudioController::store` | `app/Http/Controllers/SongAudioController.php` L25–80 | `(Request $request, Song $song)` | `JsonResponse` | Simpan backing MP3 (`backing-tracks`) dan offset awal |
| `SongAudioController::destroy` | `app/Http/Controllers/SongAudioController.php` L89–112 | `(Song $song)` | `JsonResponse` | Hapus file MP3 backing track dan reset path & offset ke `null` |
| `SongAudioController::updateOffset` | `app/Http/Controllers/SongAudioController.php` L120–153 | `(Request $request, Song $song)` | `JsonResponse` | Validasi & simpan `backing_track_offset` (presisi 3 desimal, min 0) |
| `ChordPlacementController::store` | `app/Http/Controllers/ChordPlacementController.php` L27–148 | `(Request $request, LyricLine $line)` | `JsonResponse` | Simpan placement dalam `DB::transaction(lockForUpdate)`, balas `409` jika bentrok |
| `ChordPlacementController::update` | `app/Http/Controllers/ChordPlacementController.php` L159–283 | `(Request $request, ChordPlacement $placement)` | `JsonResponse` | Geser `position`/`start_beat` independen dengan deteksi konflik `409` |
| `ChordPlacementController::release` | `app/Http/Controllers/ChordPlacementController.php` L292–324 | `(Request $request, ChordPlacement $placement)` | `JsonResponse` | Set `position` atau `start_beat` menjadi `null` |
| `ChordController::store` / `update` | `app/Http/Controllers/ChordController.php` L51–152 | `(Request $request[, Chord $chord])` | `RedirectResponse` | Kelola chord + validasi `chord_diagram_max_mb` + dispatch TTS saat berubah |
| `ChordTransposer::transpose` | `app/Services/ChordTransposer.php` L90–113 | `(string $chordName, int $semitones)` | `string` | Geser nada akar dan slash bass sejumlah semitone mod 12 |
| `ChordTransposer::parseChord` | `app/Services/ChordTransposer.php` L146–179 | `(string $chordName)` | `?array` | Pecah chord menjadi `['root', 'suffix', 'bass']` atau `null` |
| `ChordTransposer::extractRoot` | `app/Services/ChordTransposer.php` L130–138 | `(string $chordName)` | `?string` | Ambil nada akar chord saja tanpa bass/suffix |
| `BeatGridBuilder::barOfBeat` | `app/Services/BeatGridBuilder.php` L17–22 | `(int $beat, int $beatsPerBar)` | `int` | Hitung nomor bar global 1-indexed dari suatu beat |
| `BeatGridBuilder::buildForSections` | `app/Services/BeatGridBuilder.php` L34–100 | `(array $sectionsData, int $beatsPerBar)` | `array` | Bangun struktur grid birama tiap baris beserta 1 bar kosong akhir |
| `PronunciationGenerator::generate` | `app/Services/PronunciationGenerator.php` L48–110 | `(string $chordName)` | `string` | Konversi notasi chord menjadi pelafalan Bahasa Indonesia |
| `PronunciationGenerator::applyTtsRespelling` | `app/Services/PronunciationGenerator.php` L123–157 | `(string $pronunciationText)` | `string` | Terapkan peta fonetik opsional (`aug -> augg`) khusus `edge-tts` |
| `GenerateChordAudio::fileName` | `app/Jobs/GenerateChordAudio.php` L45–54 | `(string $chordName)` | `string` | Sanitasi nama file MP3 aman (`#` → `kres`, `/` → `on`) |
| `GenerateChordAudio::handle` | `app/Jobs/GenerateChordAudio.php` L58–138 | `()` | `void` | Sintesis MP3 via `afaya/edge-tts` (fallback opsional Python CLI), simpan via `Storage::disk()` & `chords.file_path` |

### B. Frontend (JavaScript)

| Nama Function / Method | Lokasi File & Baris | Parameter Aktual | Return Type | Fungsi |
|---|---|---|---|---|
| `measureSpeechEnd` | `resources/js/audio/audio-engine.js` L18–45 | `(buffer, thresholdDb = -40.0)` | `number` | Pindai 10ms RMS mundur untuk mencari detik akhir ucapan aktif |
| `computeAnchors` | `resources/js/audio/audio-engine.js` L54–111 | `({ t0, bpm, beatsPerBar, offset, hasBacking, isBackingTrackMuted, songBpm })` | `Object` | Hitung anchor waktu dasar `leadTime`, `mulaiLagu`, `mulaiCountIn`, `backingStartAudioTime` |
| `computeChordScheduleTime` | `resources/js/audio/audio-engine.js` L121–138 | `({ waktuBeat, speechDuration, cueMarginSec = 1.0, minStartTime = 0 })` | `Object` | Hitung `startTime` aba-aba chord (`max(idealStart, minStartTime)`) |
| `adjustAnchorsForInitialPreparation` | `resources/js/audio/audio-engine.js` L147–178 | `({ anchors, countInDuration, firstCuePreparationSec })` | `Object` | Geser seragam seluruh anchor awal sebesar $\Delta$ jika $D_1 + M > B$ |
| `AudioEngine::preloadTimelineAssets` | `resources/js/audio/audio-engine.js` L364–457 | `(timelineData, onProgress = null)` | `Promise<Object>` | Preload backing track (wajib) & MP3 TTS chord (opsional) |
| `AudioEngine::ensureBuffersDecoded` | `resources/js/audio/audio-engine.js` L328–354 | `()` | `Promise<void>` | Decode buffer; skip MP3 chord korup, wajibkan backing track |
| `AudioEngine::canPlay` | `resources/js/audio/audio-engine.js` L466–503 | `()` | `boolean` | Cek `timelineData.audio_ready` dan ketersediaan backing track |
| `AudioEngine::play` / `stop` | `resources/js/audio/audio-engine.js` L669–884, L1026–1077 | `()` | `Promise<boolean>` / `void` | Jadwalkan Web Audio & hentikan seluruh sumber bunyi + rAF |
| `AudioEngine::getClockSnapshot` | `resources/js/audio/audio-engine.js` L556–581 | `()` | `Object` | Ekspor jam audio aktif & `chordAnchors` untuk `AutoScrollController` |
| `chordsheetPlayer` (`.fetchTimeline`, `.startPollingAudio`, `.play`, `.stop`, `.setTranspose`, `.setBpm`) | `resources/js/alpine/player.js` L15–741 | `(config = {})` | `Object` (Alpine component) | Mengelola state UI Player, polling server, dan memanggil `AudioEngine` |
| `AutoScrollController` (`measureLayout`, `start`, `stop`, `tick`) | `resources/js/player/auto-scroll.js` L371–651 | `({ getClock, getTapeDeckEl, getChordSheetEl })` | `AutoScrollController` | Menggulir jendela secara proporsional per baris visual dan berhenti saat input manual |
| `mergeEditorMixins` & `createSharedEditorState` (`requestJson`, `saveMetadata`, `togglePreviewAudio`, `saveOffset`) | `resources/js/alpine/editor-shared.js` L14–455 | `(initialConfig)` | `Object` | Mixin state bersama metadata, preview MP3, dan offset untuk editor |
| `simpleEditor` | `resources/js/alpine/simple-editor.js` L8–410 | `(initialConfig)` | `Object` | Mengelola CRUD section/line dan *drag-and-drop* berbasis huruf |
| `barOfBeat`, `buildBeatGrid`, `beatEditor` | `resources/js/alpine/beat-editor.js` L10–388 | `(beat, beatsPerBar)` / `(sections, beatsPerBar)` / `(initialConfig)` | `number` / `Object` | Menghitung grid beat di JS serta *drag-and-drop* ketukan |

---

## 10.3 Peta Hubungan Antar-File

```mermaid
flowchart LR
    WebRoutes["routes/web.php & auth.php"] --> Middleware["EnsureUserIsAdmin / auth"]
    Middleware --> Controllers["Controllers (Song, Timeline, Placement, Audio, Chord, Admin)"]
    Controllers --> Policies["SongPolicy"]
    Controllers --> Services["ChordTransposer / BeatGridBuilder / PronunciationGenerator"]
    Controllers --> Models["9 Eloquent Models -> MySQL"]
    Controllers --> Jobs["GenerateChordAudio -> Queue / edge-tts -> storage"]
    Controllers --> Views["Blade Views & Components"]
    Views --> Alpine["Alpine (player.js, simple-editor.js, beat-editor.js, editor-shared.js)"]
    Alpine -->|"AJAX fetch()"| WebRoutes
    Alpine --> AudioEngine["audio-engine.js"]
    Alpine --> AutoScroll["auto-scroll.js"]
    AutoScroll -->|"getClockSnapshot()"| AudioEngine
    AudioEngine -->|"fetch() MP3"| Jobs
```

---

## 10.4 Indeks Istilah Penting (Tautan ke Materi)

- **MVC & Dependency Injection:** [Bab 04](04-arsitektur-dan-struktur-proyek.md)
- **ERD & Foreign Key Rules:** [Bab 05](05-database-dan-relasi.md)
- **Request Lifecycle & Transaction Lock:** [Bab 06](06-alur-kerja-aplikasi.md)
- **Design Tokens & Tailwind Whitelist:** [Bab 08](08-frontend-dan-interaksi.md)
- **Algoritma Beat Grid:** [Timeline & Beat Grid](fitur/timeline-dan-beat.md)
- **Algoritma Transpose & Diagram:** [Chord & Transpose](fitur/chord-dan-transpose.md)
- **Web Audio Scheduling, $T_{\text{persiapan}}$, RMS, & Auto-Scroll:** [Audio Player](fitur/audio-player.md)
- **Kamus Pelafalan & Queue TTS:** [Text-to-Speech](fitur/text-to-speech.md)
- **Definisi Istilah Lengkap:** [15 — Glosarium](15-glosarium.md)
