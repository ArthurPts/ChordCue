# 16 — Indeks File, Function, dan Peta Hubungan Kode

Referensi cepat lokasi file, signature function/method aktual, parameter, tipe kembalian, dan peta ketergantungan di seluruh repositori **ChordCue**.

---

## 16.1 Indeks File Utama

| File | Fungsi Utama | Bab Terkait |
|---|---|---|
| `bootstrap/app.php` | Entrypoint konfigurasi routing dan pendaftaran alias middleware `'admin'` | [Bab 04](04-arsitektur-dan-struktur-proyek.md), [Bab 07](07-backend-dan-routing.md) |
| `routes/web.php` | Seluruh rute publik, katalog, profil, player, editor, API placement/audio, dan panel admin | [Bab 07](07-backend-dan-routing.md), [Manajemen Lagu](fitur/manajemen-lagu.md) |
| `routes/auth.php` | Rute autentikasi Laravel Breeze (register, login, lupa/reset password, verifikasi email, ubah password, logout) | [Autentikasi](fitur/authentication.md) |
| `app/Http/Middleware/EnsureUserIsAdmin.php` | Menolak user non-admin pada rute admin dengan status HTTP `403` | [Bab 07](07-backend-dan-routing.md), [Panel Admin](fitur/fitur-lainnya.md) |
| `app/Policies/SongPolicy.php` | Aturan otorisasi `view`, `update`, `delete` pada model `Song` | [Bab 07](07-backend-dan-routing.md) |
| `app/Http/Controllers/SongController.php` | Player view, buat lagu (+ cek kuota), editor view (`simple`/`beat`), update metadata, hapus lagu | [Manajemen Lagu](fitur/manajemen-lagu.md), [Editor](fitur/editor-lagu.md) |
| `app/Http/Controllers/SongTimelineController.php` | JSON `/songs/{lagu}/timeline` + transpose `-11..+11` + auto-create chord + dispatch TTS | [Timeline](fitur/timeline-dan-beat.md), [Transpose](fitur/chord-dan-transpose.md) |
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
| `resources/js/app.js` | Mendaftarkan komponen Alpine (`playerChordSheet`, `editorSimple`, `editorBeat`) | [Bab 08](08-frontend-dan-interaksi.md) |
| `resources/js/alpine/editor-shared.js` | Mixin editor bersama (AJAX `kirimPermintaanJson`, metadata, preview MP3, offset) | [Bab 08](08-frontend-dan-interaksi.md), [Editor](fitur/editor-lagu.md) |
| `resources/js/alpine/simple-editor.js` | State & drag-and-drop berbasis karakter (`position`) | [Editor Lagu](fitur/editor-lagu.md) |
| `resources/js/alpine/beat-editor.js` | State grid birama (`bangunGridBeat`) & drag-and-drop ketukan (`start_beat`) | [Editor](fitur/editor-lagu.md), [Timeline](fitur/timeline-dan-beat.md) |
| `resources/js/alpine/player.js` | State UI halaman Player, fetch timeline, polling audio, kontrol BPM/transpose/mute | [Audio Player](fitur/audio-player.md) |
| `resources/js/audio/audio-engine.js` | Mesin Web Audio API (RMS, anchor timing, degradasi anggun preload/decode, jadwal bunyi) | [Audio Player](fitur/audio-player.md) |
| `resources/js/player/auto-scroll.js` | Kontrol gulir otomatis Opsi C berbasis `requestAnimationFrame` | [Audio Player](fitur/audio-player.md) |
| `config/{chordcue,tts,pronunciation}.php` | Pengaturan aplikasi, edge-tts, dan kamus pelafalan | [Bab 12](12-deployment-dan-server.md), [TTS](fitur/text-to-speech.md) |

---

## 16.2 Indeks Function dan Method Penting (Diverifikasi dari Source Code)

### A. Backend (PHP)

| Nama Function / Method | Lokasi File & Baris | Parameter Aktual | Return Type | Fungsi |
|---|---|---|---|---|
| `EnsureUserIsAdmin::handle` | `app/Http/Middleware/EnsureUserIsAdmin.php` L18–25 | `(Request $request, Closure $next)` | `Response` | Memastikan user memiliki `role === 'admin'`, atau abort `403` |
| `SongPolicy::view` | `app/Policies/SongPolicy.php` L30–43 | `(?User $pengguna, Song $lagu)` | `bool` | Izinkan lagu `public`, atau `private` bagi pemilik/admin |
| `SongPolicy::update` / `delete` | `app/Policies/SongPolicy.php` L53–69 | `(User $pengguna, Song $lagu)` | `bool` | Mengizinkan pemilik lagu atau admin |
| `Song::deleteWithFiles` | `app/Models/Song.php` L46–53 | `()` | `void` | Hapus file `backing_track_path` di disk `public`, lalu hapus model |
| `Chord::getAudioUrlAttribute` | `app/Models/Chord.php` L47–61 | `()` | `?string` | Mengembalikan URL audio jika `file_path` ada di disk `tts.disk`, atau `null` |
| `Chord::deleteWithFiles` | `app/Models/Chord.php` L86–103 | `()` | `void` | Tolak jika dipakai placement; hapus diagram, file MP3, dan record |
| `ChordDiagram::deleteWithFiles` | `app/Models/ChordDiagram.php` L39–50 | `()` | `void` | Hapus gambar (kecuali placeholder default) lalu hapus record |
| `User::deleteWithSongs` | `app/Models/User.php` L60–67 | `()` | `void` | Hapus semua lagu milik user (`deleteWithFiles()`), lalu hapus user |
| `SongController::show` | `app/Http/Controllers/SongController.php` L31–55 | `(Song $lagu)` | `View` | Render `songs.player` setelah otorisasi dan eager loading |
| `SongController::store` | `app/Http/Controllers/SongController.php` L64–140 | `(Request $request)` | *(tanpa hint; runtime `RedirectResponse`)* | Validasi (`title` & `artist` max 120), cek kuota dalam transaksi terkunci, buat artis jika perlu, simpan lagu |
| `SongController::editorSimple` | `app/Http/Controllers/SongController.php` L153–163 | `(Song $lagu)` | `View` | Render `songs.editor-simple` dengan placement urut `position` |
| `SongController::editorBeat` | `app/Http/Controllers/SongController.php` L173–185 | `(Song $lagu, BeatGridBuilder $pembuatGridBeat)` | `View` | Render `songs.editor-beat` beserta `$gridBeat` dari `BeatGridBuilder` |
| `SongController::update` | `app/Http/Controllers/SongController.php` L318–434 | `(Request $request, Song $lagu)` | `JsonResponse\|RedirectResponse` | Perbarui metadata (`title` & `artist` max 120), upload backing MP3 opsional, dan `sync` kategori |
| `SongTimelineController::show` | `app/Http/Controllers/SongTimelineController.php` L40–199 | `(Request $request, Song $lagu)` | `JsonResponse` | Susun timeline JSON, transpose `-11..+11`, auto-create chord, cek `audio_ready` |
| `SongAudioController::store` | `app/Http/Controllers/SongAudioController.php` L25–83 | `(Request $request, Song $lagu)` | `JsonResponse` | Simpan backing MP3 (`backing-tracks`) dan offset awal (`0..999.999`) |
| `SongAudioController::destroy` | `app/Http/Controllers/SongAudioController.php` L91–114 | `(Song $lagu)` | `JsonResponse` | Hapus file MP3 backing track dan reset path & offset ke `null` |
| `SongAudioController::updateOffset` | `app/Http/Controllers/SongAudioController.php` L122–157 | `(Request $request, Song $lagu)` | `JsonResponse` | Validasi & simpan `backing_track_offset` (presisi 3 desimal, `0..999.999`) |
| `ChordPlacementController::store` | `app/Http/Controllers/ChordPlacementController.php` L27–166 | `(Request $request, LyricLine $baris)` | `JsonResponse` | Simpan placement dalam `DB::transaction(lockForUpdate)`, deteksi konflik 2 koordinat, balas `409` jika bentrok |
| `ChordPlacementController::update` | `app/Http/Controllers/ChordPlacementController.php` L177–319 | `(Request $request, ChordPlacement $penempatan)` | `JsonResponse` | Geser `position`/`start_beat` independen dengan deteksi konflik `409` |
| `ChordPlacementController::release` | `app/Http/Controllers/ChordPlacementController.php` L328–371 | `(Request $request, ChordPlacement $penempatan)` | `JsonResponse` | Set `position` atau `start_beat` menjadi `null` (otomatis hapus jika kedua koordinat `null`) |
| `ChordController::store` / `update` | `app/Http/Controllers/ChordController.php` L52–191 | `(Request $request[, Chord $chord])` | *(tanpa hint; runtime `RedirectResponse`)* | Kelola chord + validasi PNG/JPG (`chord_diagram_max_mb`) + dispatch TTS saat berubah |
| `ChordTransposer::transpose` | `app/Services/ChordTransposer.php` L90–113 | `(string $namaChord, int $jumlahSemitone)` | `string` | Geser nada akar dan slash bass sejumlah semitone mod 12 |
| `ChordTransposer::parseChord` | `app/Services/ChordTransposer.php` L146–179 | `(string $namaChord)` | `?array` | Pecah chord menjadi `['root', 'suffix', 'bass']` atau `null` |
| `ChordTransposer::extractRoot` | `app/Services/ChordTransposer.php` L130–138 | `(string $namaChord)` | `?string` | Ambil nada akar chord saja tanpa bass/suffix |
| `BeatGridBuilder::barOfBeat` | `app/Services/BeatGridBuilder.php` L17–22 | `(int $nomorBeat, int $beatPerBar)` | `int` | Hitung nomor bar global 1-indexed dari suatu beat |
| `BeatGridBuilder::buildForSections` | `app/Services/BeatGridBuilder.php` L34–100 | `(array $dataSection, int $beatPerBar)` | `array` | Bangun struktur grid birama tiap baris beserta 1 bar kosong akhir |
| `PronunciationGenerator::generate` | `app/Services/PronunciationGenerator.php` L48–110 | `(string $namaChord)` | `string` | Konversi notasi chord menjadi pelafalan Bahasa Indonesia |
| `PronunciationGenerator::applyTtsRespelling` | `app/Services/PronunciationGenerator.php` L123–157 | `(string $teksPelafalan)` | `string` | Terapkan peta fonetik opsional (`aug -> augg`) khusus `edge-tts` |
| `GenerateChordAudio::fileName` | `app/Jobs/GenerateChordAudio.php` L61–70 | `(string $namaChord)` | `string` | Sanitasi nama file MP3 aman (`#` → `kres`, `/` → `on`) |
| `GenerateChordAudio::handle` | `app/Jobs/GenerateChordAudio.php` L72–154 | `()` | `void` | Sintesis MP3 via `afaya/edge-tts` (fallback opsional Python CLI), simpan via `Storage::disk()` & `chords.file_path` |

### B. Frontend (JavaScript — Konvensi Bahasa Indonesia di `NAMING_GUIDE.md`)

| Nama Function / Method | Lokasi File & Baris | Parameter Aktual | Return Type | Fungsi |
|---|---|---|---|---|
| `ukurAkhirUcapan` | `resources/js/audio/audio-engine.js` L18–45 | `(bufferAudio, ambangDb = -40.0)` | `number` | Pindai 10ms RMS mundur untuk mencari detik akhir ucapan aktif |
| `hitungAnchorWaktu` | `resources/js/audio/audio-engine.js` L54–114 | `({ waktuDasar, nilaiBpm, beatPerBar, nilaiOffset, adaFileBacking, apakahBackingTrackBisu, bpmLagu })` | `Object` | Hitung anchor waktu dasar `waktuLead`, `mulaiLagu`, `mulaiCountIn`, `waktuAudioMulaiBacking` |
| `hitungWaktuJadwalChord` | `resources/js/audio/audio-engine.js` L124–141 | `({ waktuBeat, durasiUcapan, marginAbaAbaDetik = 1.0, batasMulaiMinimal = 0 })` | `Object` | Hitung `waktuMulai` aba-aba chord (`max(waktuMulaiIdeal, batasMulaiMinimal)`) |
| `sesuaikanAnchorPersiapanAwal` | `resources/js/audio/audio-engine.js` L152–186 | `({ anchorDasar, durasiCountInDetik, persiapanAbaAbaPertamaDetik })` | `Object` | Geser seragam seluruh anchor awal sebesar $\Delta$ jika $D_1 + M > B$ |
| `MesinAudio::pramuatAsetTimeline` | `resources/js/audio/audio-engine.js` L395–511 | `(dataTimelineMasuk, saatProgres = null)` | `Promise<Object>` | Preload backing track & MP3 TTS chord (degradasi anggun, tidak memblokir Play) |
| `MesinAudio::pastikanBufferTerdekode` | `resources/js/audio/audio-engine.js` L339–385 | `()` | `Promise<void>` | Decode buffer; skip MP3 chord maupun backing track korup tanpa mematikan metronom |
| `MesinAudio::bisaDiputar` | `resources/js/audio/audio-engine.js` L520–522 | `()` | `boolean` | Mengembalikan `Boolean(this.dataTimeline)` untuk mengizinkan Play |
| `MesinAudio::putar` / `hentikan` | `resources/js/audio/audio-engine.js` L700–917 / L1059–1110 | `()` | `Promise<boolean>` / `void` | Jadwalkan Web Audio & hentikan seluruh sumber bunyi + rAF |
| `MesinAudio::ambilCuplikanJam` | `resources/js/audio/audio-engine.js` L575–600 | `()` | `Object` | Ekspor jam audio aktif & `daftarAnchorChord` untuk `PengendaliGulirOtomatis` |
| `playerChordSheet` (`.ambilTimeline`, `.mulaiPollingAudio`, `.putar`, `.hentikan`, `.aturTranspose`, `.aturBpm`) | `resources/js/alpine/player.js` L15–824 | `(configPlayer = {})` | `Object` (Alpine component) | Mengelola state UI Player, polling server, dan memanggil `MesinAudio` |
| `PengendaliGulirOtomatis` (`ukurTataLetak`, `mulai`, `hentikan`, `langkahAnimasi`) | `resources/js/player/auto-scroll.js` L371–651 | `({ ambilJam, ambilElemenTapeDeck, ambilElemenLembarChord })` | `PengendaliGulirOtomatis` | Menggulir jendela secara proporsional per baris visual dan berhenti saat input manual |
| `gabungMixinEditor` & `buatStateEditorBersama` (`kirimPermintaanJson`, `simpanMetadata`, `ubahPratinjauAudio`, `simpanOffset`) | `resources/js/alpine/editor-shared.js` L14–455 | `(objekDasar, objekEkstensi)` / `(configAwal)` | `Object` | Mixin state bersama metadata, preview MP3, dan offset untuk editor |
| `editorSimple` | `resources/js/alpine/simple-editor.js` L8–410 | `(configAwal)` | `Object` | Mengelola CRUD section/baris dan *drag-and-drop* berbasis huruf |
| `barDariBeat`, `bangunGridBeat`, `editorBeat` | `resources/js/alpine/beat-editor.js` L10–388 | `(nilaiBeat, beatPerBar)` / `(daftarSection, beatPerBar)` / `(configAwal)` | `number` / `Object` | Menghitung grid beat di JS serta *drag-and-drop* ketukan |

---

## 16.3 Peta Hubungan Antar-File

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
    Alpine --> MesinAudio["MesinAudio (audio-engine.js)"]
    Alpine --> AutoScroll["PengendaliGulirOtomatis (auto-scroll.js)"]
    AutoScroll -->|"ambilCuplikanJam()"| MesinAudio
    MesinAudio -->|"fetch() MP3"| Jobs
```

---

## 16.4 Indeks Istilah Penting (Tautan ke Materi)

- **MVC & Dependency Injection:** [Bab 04](04-arsitektur-dan-struktur-proyek.md)
- **ERD & Foreign Key Rules:** [Bab 05](05-database-dan-relasi.md)
- **Request Lifecycle & Transaction Lock:** [Bab 06](06-alur-kerja-aplikasi.md)
- **Design Tokens & Tailwind Whitelist:** [Bab 08](08-frontend-dan-interaksi.md)
- **Algoritma Beat Grid:** [Timeline & Beat Grid](fitur/timeline-dan-beat.md)
- **Algoritma Transpose & Diagram:** [Chord & Transpose](fitur/chord-dan-transpose.md)
- **Web Audio Scheduling, $T_{\text{persiapan}}$, RMS, & Auto-Scroll:** [Audio Player](fitur/audio-player.md)
- **Kamus Pelafalan & Queue TTS:** [Text-to-Speech](fitur/text-to-speech.md)
- **Definisi Istilah Lengkap:** [15 — Glosarium](15-glosarium.md)
