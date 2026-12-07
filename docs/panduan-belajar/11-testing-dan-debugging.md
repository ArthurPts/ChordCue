# 11 — Testing dan Debugging

## Tujuan Pembelajaran

Setelah mempelajari bab ini, kamu mampu:

- Menjalankan dan membaca hasil pengujian otomatis Laravel (**Pest PHP**: 187 passed, 1 skipped) dan JavaScript (**Node Test**: 31 passed).
- Memahami bagaimana `phpunit.xml` melindungi database MySQL sungguhan agar tidak tertimpa saat test berjalan.
- Melakukan *debugging* sistematis di backend (`laravel.log`, `failed_jobs`, `route:list`, `tinker`) dan frontend (Chrome DevTools: **Console**, **Network**, **Application/Storage**).

## Prasyarat

- Memahami alur aplikasi dan fitur utama ChordCue ([Bab 06–08](06-alur-kerja-aplikasi.md) dan [fitur/index.md](fitur/index.md)).

---

## 1. Pengenalan Konsep: Mengapa Pengujian Otomatis Itu Penting?

> **Analogi Daftar Periksa Pilot Sebelum Terbang:**
> Setiap kali kamu mengubah satu file (misalnya validasi di `SongController` atau rumus di `audio-engine.js`), kamu tidak perlu mengklik ulang 50 menu di browser secara manual untuk memastikan fitur lain tidak ikut rusak (*regression*). Cukup jalankan satu perintah tes (`php artisan test` dan `node --test ...`), dan dalam beberapa detik ratusan skenario teruji secara otomatis.

---

## 2. Arsitektur Pengujian ChordCue

### A. Backend & Feature Testing (Pest PHP — `phpunit.xml` & `tests/`)
Perhatikan `phpunit.xml`: ketika menjalankan `php artisan test`:
- `DB_CONNECTION` otomatis diarahkan ke **`sqlite`** dengan `DB_DATABASE=:memory:` (database sementara di RAM), sehingga **data MySQL `chordcue` milikmu aman dan tidak akan terhapus**.
- `QUEUE_CONNECTION` disetel ke `sync`, `MAIL_MAILER=array`, dan pada feature test antrean/klien TTS diisolasi memakai `Queue::fake()` atau stub subclass `GenerateChordAudio::createEdgeTtsClient()` agar tes tidak bergantung pada internet.

Daftar file test PHP aktual:
- **`tests/Unit/`:**
  - `MusicServicesTest.php` — menguji `ChordTransposer`, `PronunciationGenerator`, dan `GenerateChordAudio::formatTextForTts` + `fileName`.
  - `PronunciationGeneratorTest.php` — menguji puluhan notasi chord (`A`, `F#m7`, `Cmaj7`, `C#/D`, `C6/9`, dll.) terhadap output Bahasa Indonesia.
  - `ExampleTest.php` — tes dasar bawaan Pest. *(Pengujian `BeatGridBuilder` berada di `tests/Feature/BeatEditorTest.php`.)*
- **`tests/Feature/`:**
  - `Auth/*` (6 file, `EmailVerificationTest` *skipped* karena di luar cakupan) + `ProfileTest.php` + `NavigationTest.php` + `ExampleTest.php`
  - `HomepageTest.php`, `FiltersTest.php`, `SongManagementTest.php` (termasuk tes batas judul 120 char)
  - `SimpleEditorTest.php`, `BeatEditorTest.php` (mencakup pengujian placement & konflik ganda), `SongAudioOffsetTest.php`
  - `ChordTest.php` (CRUD chord, validasi `chord_diagram_max_mb`, `deleteWithFiles`), `AdminManagementTest.php`, `AdminArtistManagementTest.php`, `AdminCategoryManagementTest.php`
  - `TimelineTest.php`, `PlayerPageTest.php`, `DummyChordPlacementSeederTest.php`

### B. Frontend Timing & Logic Testing (Node.js `node:test`)
Karena `audio-engine.js`, `auto-scroll.js`, dan fungsi murni `bangunGridBeat` tidak bergantung pada Alpine DOM, ketiganya diuji langsung oleh Node.js (`tests/js/*.test.mjs` — **31 test lulus**):
1. `tests/js/auto-scroll.test.mjs` (11 test): `tentukanGulirOtomatisAwal`, jangkar Opsi C monotonik, tempo proporsional 2x pada 120 vs 60 BPM, edge case 0/1 chord, browser scroll rounding guard.
2. `tests/js/beat-grid.test.mjs` (3 test): `barDariBeat`, `bangunGridBeat` 4/4, 6/8, dan 3/4.
3. `tests/js/timing.test.mjs` (17 test): `hitungAnchorWaktu`, `ukurAkhirUcapan`, `hitungWaktuJadwalChord`, `MesinAudio::kalibrasiUlangJadwal`, `sesuaikanAnchorPersiapanAwal`, kebijakan degradasi anggun (`bisaDiputar` & `pramuatAsetTimeline`), penjadwalan *backing track* saat mute sebelum Putar, serta `pastikanBufferTerdekode` melewati MP3 chord maupun *backing track* yang rusak.

### Perintah Menjalankan Test
```powershell
# Menjalankan seluruh test Pest PHP
php artisan test

# Menjalankan satu file test spesifik
php artisan test tests/Feature/SongManagementTest.php

# Menjalankan seluruh unit test JavaScript
node --test tests/js/auto-scroll.test.mjs tests/js/beat-grid.test.mjs tests/js/timing.test.mjs
```

---

## 3. Panduan Debugging Praktis

### A. Debugging Backend Laravel
1. **Periksa log error PHP:**
   ```powershell
   Get-Content storage\logs\laravel.log -Tail 80
   ```
2. **Periksa antrean job TTS yang macet atau gagal:**
   ```powershell
   # Lihat daftar job gagal di failed_jobs
   php artisan queue:failed

   # Coba jalankan ulang semua job gagal
   php artisan queue:retry all

   # Uji pembuatan audio satu chord langsung di terminal
   php artisan chords:generate-audio --sync
   ```
3. **Verifikasi isi database cepat via Tinker:**
   ```powershell
   php artisan tinker --execute="echo App\Models\Chord::whereNull('file_path')->count();"
   ```

### B. Debugging Frontend di Chrome DevTools (`F12`)
1. **Tab Console:** Pastikan tidak ada error merah (`TypeError`, `419`, atau `SyntaxError`) dan cek apakah warning `console.warn` muncul saat ada MP3 rusak.
2. **Tab Network (Filter `Fetch/XHR` & `Media`):**
   - Pastikan `GET /songs/{lagu}/timeline?transpose=0` mengembalikan status `200`, `audio_ready: true`, dan `pending_chords: 0`.
   - Jika request `/storage/chords/audio/*.mp3` mengembalikan `404`, cek apakah symlink `public/storage` aktif (`php artisan storage:link`) dan file fisiknya ada di `storage/app/public/chords/audio/`.
   - Jika `GET /build/assets/app-*.js` memuat versi lama, jalankan `npm.cmd run build` lalu *Hard Refresh* (`Ctrl + Shift + R`).
3. **Tab Application → Local Storage:** Periksa key `chordcue.player.autoScroll` jika ingin mereset preferensi *auto-scroll*.

---

## 4. Latihan & Kuis

### Latihan
1. Jalankan `php artisan test tests/Feature/TimelineTest.php` dan amati skenario apa saja yang diverifikasi pada respons timeline.
2. Jalankan `node --test tests/js/timing.test.mjs` dan periksa bagaimana test menyimulasikan file MP3 korup (`EncodingError: corrupt mp3`) tanpa memerlukan file MP3 sungguhan di disk.

### Kuis
1. Mengapa menjalankan `php artisan test` tidak menghapus seluruh lagu di database MySQL `chordcue` milikmu?
2. Jika di Chrome DevTools terlihat `POST /lines/5/placements` mengembalikan status HTTP `419`, apa penyebab dan solusinya?

#### Kunci Jawaban
1. Karena konfigurasi `<env name="DB_CONNECTION" value="sqlite"/>` dan `<env name="DB_DATABASE" value=":memory:"/>` di `phpunit.xml` mengarahkan seluruh `RefreshDatabase` test ke SQLite di RAM, bukan ke MySQL.
2. Token CSRF hilang atau sesi login sudah kedaluwarsa. Muat ulang halaman agar `<meta name="csrf-token">` diperbarui dan pastikan `kirimPermintaanJson()` di `editor-shared.js` mengirim header `'X-CSRF-TOKEN'`.

---

## Rangkuman & Checklist

- Pengujian ChordCue mencakup dua lapisan terpisah: **Pest PHP (187 passed, 1 skipped)** untuk backend/database dan **Node test (31 test)** untuk algoritma JS *timing*, *beat grid*, dan *auto-scroll*.
- Kombinasi `laravel.log`, `queue:failed`, dan Chrome DevTools Network/Console memungkinkan pelacakan bug dari klik UI hingga query/subprocess TTS.

- [ ] Saya sudah berhasil menjalankan `php artisan test` dan `node --test` dari terminal.
- [ ] Saya tahu cara memeriksa `storage/logs/laravel.log`, `queue:failed`, dan tab Network di Chrome DevTools.
