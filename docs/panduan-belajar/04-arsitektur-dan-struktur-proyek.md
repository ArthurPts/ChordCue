# 04 — Arsitektur dan Struktur Proyek

## Tujuan Pembelajaran

Setelah mempelajari bab ini, kamu mampu:

- Menggambarkan arsitektur aplikasi ChordCue (**MVC + Service + Policy + Queue Job + Vanilla JS Audio Engine**).
- Menjelaskan alasan pemisahan logika musik ke `app/Services/` dan mesin audio ke `resources/js/audio/` (bukan ditumpuk di Controller atau Alpine).
- Menelusuri ketergantungan antar-komponen dari HTTP request hingga pembaruan database dan pemutaran audio.

## Prasyarat

- Memahami konsep web dasar ([02 — Fondasi Pemrograman](02-fondasi-pemrograman.md)) dan daftar teknologi ChordCue ([03 — Teknologi yang Digunakan](03-teknologi-yang-digunakan.md)).

---

## 1. Pengenalan Konsep: Mengapa Arsitektur ChordCue Tidak Hanya MVC Biasa?

> **Analogi Rumah Sakit:**
> - **Route (`routes/web.php`)** adalah meja resepsionis yang mengarahkan tamu ke poli yang tepat.
> - **Middleware & Policy** adalah satpam dan verifikasi kartu akses.
> - **Controller** adalah dokter umum di poli yang menerima keluhan, memanggil spesialis jika perlu, mencatat resep ke rekam medis (**Model**), lalu menyerahkan ringkasan ke pasien (**View / JSON**).
> - **Service (`ChordTransposer`, `BeatGridBuilder`, `PronunciationGenerator`)** adalah dokter spesialis (ahli perhitungan musik dan bahasa). Jika dokter umum mengerjakan semuanya sendiri, satu Controller bisa membengkak ratusan baris dan sulit diuji.
> - **Queue Job (`GenerateChordAudio`)** adalah laboratorium di ruang belakang: pasien (browser) tidak perlu berdiri menunggu berjam-jam saat sampel audio diproses oleh `edge-tts`.

---

## 2. Diagram Arsitektur Sistem Aktual

```mermaid
flowchart TB
    subgraph Browser["Sisi Klien (Browser)"]
        BladeHTML["HTML hasil render Blade"]
        Alpine["Alpine.js<br/>(player.js, simple-editor.js, beat-editor.js, editor-shared.js)"]
        Engine["Vanilla JS Audio Engine<br/>(audio-engine.js)"]
        Scroll["Vanilla JS Auto-Scroll<br/>(auto-scroll.js)"]
        BladeHTML --> Alpine
        Alpine -->|"Memanggil method playback/mute/bpm"| Engine
        Alpine -->|"Memulai/hentikan gulir"| Scroll
        Scroll -->|"Membaca ambilCuplikanJam()"| Engine
    end

    subgraph Server["Sisi Server (Laravel 12)"]
        Router["routes/web.php & routes/auth.php"]
        MW["Middleware auth / admin"]
        Ctrl["Controllers (SongController, SongTimelineController, dll.)"]
        Policy["SongPolicy"]
        Svc["Services (ChordTransposer, BeatGridBuilder, PronunciationGenerator)"]
        Model["Eloquent Models (9 Model)"]
        Job["Queue Job (GenerateChordAudio)"]
        Router --> MW --> Ctrl
        Ctrl --> Policy
        Ctrl --> Svc
        Ctrl --> Model
        Ctrl -->|"dispatch()"| Job
    end

    subgraph Infra["Penyimpanan & Worker"]
        DB[("Database MySQL<br/>(10 tabel inti + jobs/sessions/cache)")]
        Storage["Storage Disk public<br/>(chords/audio, chords/diagrams, backing-tracks)"]
        Worker["Queue Worker (serve:all / queue:work) + afaya/edge-tts"]
        Model <--> DB
        Job <--> DB
        Job --> Worker --> Storage
    end

    Alpine <-->|"HTTP GET/POST/PATCH/DELETE + JSON"| Router
    Engine <-->|"fetch() MP3 & audio_url"| Storage
```

---

## 3. Peta Lokasi Direktori & Aturan Desain Proyek

| Direktori / File | Tanggung Jawab Nyata | Aturan Desain di Proyek (`.agents/rules/CHORDCUE_RULES.md`) |
|---|---|---|
| `bootstrap/app.php` | Konfigurasi aplikasi Laravel 12, routing, dan pendaftaran alias middleware `'admin'` → `EnsureUserIsAdmin` | Menggantikan `app/Http/Kernel.php` versi Laravel lama |
| `routes/` | `web.php` (katalog, player, editor, API AJAX, admin), `auth.php` (Breeze auth), `console.php` | Route katalog/my-songs/admin-songs memakai closure; fitur kompleks memakai Controller |
| `app/Http/Controllers/` | 11 Controller aplikasi + 9 Controller Auth Breeze | Alur linear 3 tahap: `// 1. Otorisasi & Validasi`, `// 2. Query Database`, `// 3. Response` |
| `app/Services/` | `ChordTransposer`, `BeatGridBuilder`, `PronunciationGenerator` | Algoritma musik dipisah agar Controller ramping dan mudah di-unit-test |
| `app/Models/` | 9 Model Eloquent + helper `deleteWithFiles()` / `deleteWithSongs()` | Tidak memakai Model Observer; hapus file dilakukan eksplisit oleh method |
| `app/Policies/` | `SongPolicy` (`view`, `update`, `delete`) | Semua akses baca lagu privat & aksi tulis lagu wajib lewat policy |
| `app/Jobs/` | `GenerateChordAudio` (`ShouldQueue`) | Mencoba maksimal `tts.tries` (3x), `backoff` `[5, 20]`, catat `file_path` hanya jika file MP3 valid (`> 0` byte) |
| `resources/js/audio/` & `player/` | `audio-engine.js`, `auto-scroll.js` | **Bebas Alpine:** modul Vanilla JS murni agar dapat diuji langsung di Node.js (`tests/js/*.test.mjs`) tanpa browser! |
| `resources/js/alpine/` | `editor-shared.js`, `simple-editor.js`, `beat-editor.js`, `player.js` | Lapisan penghubung UI Blade ↔ AJAX server ↔ `MesinAudio`/`PengendaliGulirOtomatis` (konvensi penamaan di `NAMING_GUIDE.md`) |

---

## 4. Bedah Kode Nyata: Dependency Injection di `SongTimelineController`

Perhatikan bagaimana arsitektur Laravel menyatukan Controller, Policy, Service, Model, dan Job dalam satu file bersih:

**File:** `app/Http/Controllers/SongTimelineController.php`  
**Lokasi:** Baris 21–43

```php
class SongTimelineController extends Controller
{
    public function __construct(
        private ChordTransposer $transposerChord,
        private PronunciationGenerator $pembuatPelafalan
    ) {
    }

    public function show(Request $request, Song $lagu): JsonResponse
    {
        // 1. Otorisasi & Validasi Input
        Gate::authorize('view', $lagu);
```

### Penjelasan Baris demi Baris

| Baris | Kode Asli | Penjelasan |
|---|---|---|
| 21 | `class SongTimelineController extends Controller` | Mendeklarasikan class Controller yang mewarisi fitur dasar dari `Controller`. |
| 23–27 | `public function __construct(private ChordTransposer $transposerChord, ...)` | **Constructor Promotion & Dependency Injection:** Saat Laravel memanggil controller ini, Laravel secara otomatis membuatkan instance `ChordTransposer` dan `PronunciationGenerator` lalu menyimpannya ke properti `$this->transposerChord` dan `$this->pembuatPelafalan`. |
| 40 | `public function show(Request $request, Song $lagu): JsonResponse` | **Route-Model Binding:** Laravel otomatis mencari baris tabel `songs` sesuai `{lagu}` di URL. Kembaliannya berupa `JsonResponse` (bukan HTML view). |
| 43 | `Gate::authorize('view', $lagu);` | Menghubungkan request dengan `SongPolicy::view()`. |

**Mengapa `audio-engine.js` & `auto-scroll.js` dipisah dari `player.js`?**
Karena `audio-engine.js` dan `auto-scroll.js` adalah JavaScript murni (*Vanilla JS*) yang tidak mengimpor Alpine atau DOM framework lain, kode perhitungan timing dan anchor scroll-nya bisa langsung diuji menggunakan `node --test tests/js/timing.test.mjs` dan `auto-scroll.test.mjs` dalam hitungan milidetik tanpa harus menyalakan browser.

---

## 5. Error & Debugging Arsitektur

- **Salah menempatkan logika musik di Blade/Alpine:** Jika logika transpose ditaruh hanya di JS tanpa server, maka chord baru tidak akan tercatat di tabel `chords` dan file MP3 TTS-nya tidak akan pernah di-generate oleh Laravel Queue.
- **Memanggil `$lagu->delete()` langsung alih-alih `$lagu->deleteWithFiles()`:** Database memang menghapus baris `songs`, `song_sections`, `lyric_lines`, dan `chord_placements` (karena `cascadeOnDelete()`), tetapi file MP3 *backing track* di `storage/app/public/backing-tracks/` akan tertinggal menjadi file sampah (*orphan file*).

---

## 6. Latihan & Kuis

### Latihan
1. Buka `bootstrap/app.php` baris 8–21. Temukan di baris mana alias middleware `'admin'` didaftarkan.
2. Buka `resources/js/app.js` dan perhatikan file apa saja yang di-import saat build Vite.
3. Buka `app/Http/Controllers/SongController.php` baris 173–185 (`editorBeat`). Perhatikan service apa yang di-inject langsung ke parameter method tersebut.

### Kuis
1. Mengapa Laravel 12 pada ChordCue tidak memakai file `app/Http/Kernel.php`?
2. Apa konsekuensinya jika kita memanggil `$chord->delete()` langsung pada model `Chord` alih-alih `$chord->deleteWithFiles()`?

#### Kunci Jawaban
- **Latihan 1:** Baris 15–17 di `bootstrap/app.php` (`$middleware->alias(['admin' => EnsureUserIsAdmin::class])`).
- **Latihan 2:** `./bootstrap`, `alpinejs`, `./alpine/player`, `./alpine/simple-editor`, `./alpine/beat-editor` (`player.js` lalu meng-import `audio-engine.js` & `auto-scroll.js`).
- **Latihan 3:** `BeatGridBuilder $pembuatGridBeat` (method injection pada baris 172).
- **Kuis 1:** Mulai Laravel 11+, pendaftaran route dan middleware dipindahkan secara terpusat ke `bootstrap/app.php`.
- **Kuis 2:** Pengecekan apakah chord masih dipakai di `chord_placements` terlewati dan file MP3 audio serta gambar diagram chord di `storage/app/public/` tidak ikut terhapus.

---

## Rangkuman & Checklist

- ChordCue menggabungkan MVC Laravel dengan `Services`, `Policies`, `Jobs`, dan modul Vanilla JS mandiri untuk audio & scroll.
- Pemisahan ini membuat kode backend dan algoritma timing JS dapat diuji secara terisolasi.
- **Lanjut ke:** [05 — Database dan Relasi](05-database-dan-relasi.md).

- [ ] Saya dapat menggambar diagram alur komponen dari Browser sampai MySQL & `edge-tts`.
- [ ] Saya mengerti mengapa `ChordTransposer`, `BeatGridBuilder`, dan `MesinAudio` dipisah dari Controller/Alpine.
- [ ] Saya tahu mengapa penghapusan lagu/chord/user harus memanggil method `*WithFiles()` / `deleteWithSongs()`.
