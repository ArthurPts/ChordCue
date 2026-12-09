# Laporan Audit Source Code ChordCue

**Tanggal audit awal:** 2026-11-29  
**Pemutakhiran & verifikasi lengkap:** 2026-12-07  

---

## 1. Lingkup Pemeriksaan

- Kondisi Git (`git status`, branch `main`, riwayat commit, perubahan *uncommitted*).
- Konfigurasi dependency & lingkungan (`composer.json`, `package.json`, `phpunit.xml`, `.env.example`, `config/*.php`).
- Skema database (`database/migrations/` — 12 file migrasi yang membentuk 10 tabel inti + 7 tabel infrastruktur Laravel) & seeder (`database/seeders/`).
- Lapisan backend (`routes/web.php`, `routes/auth.php`, `bootstrap/app.php`, `EnsureUserIsAdmin`, `SongPolicy`, 11 Controller app + 9 Controller Auth, 3 Service, `GenerateChordAudio`, 3 Artisan Command).
- Lapisan frontend (`resources/views/**/*.blade.php`, `resources/css/{tokens,app}.css`, `tailwind.config.js`, `vite.config.js`, `resources/js/{app,bootstrap}.js`, `alpine/*.js`, `audio/audio-engine.js`, `player/auto-scroll.js`).
- Dokumen spesifikasi ([SPESIFIKASI_SISTEM_ChordCue.md](../../../01-docs/spesifikasi/SPESIFIKASI_SISTEM_ChordCue.md)) dan suite pengujian (`tests/Feature/`, `tests/Unit/`, `tests/js/*.test.mjs`).

---

## 2. Kondisi Git & Gambaran Arsitektur

- **Branch aktif:** `main` (tracking `origin/main`).
- **Arsitektur aktual:** Laravel 12 MVC + `SongPolicy` + `app/Services/` (`ChordTransposer`, `BeatGridBuilder`, `PronunciationGenerator`) + `GenerateChordAudio` (`ShouldQueue`, `QUEUE_CONNECTION=database`) + Blade & Alpine.js + modul Vanilla JS mandiri (`audio-engine.js` dengan Web Audio API & `auto-scroll.js` dengan `requestAnimationFrame`).

---

## 3. Ringkasan Temuan Audit Utama

### A. Temuan yang Sudah Diperbaiki (Terverifikasi)
1. **Validasi `songs.title` di `SongController::store()` (`max:255` → `max:120`):** Diselaraskan dengan panjang kolom `VARCHAR(120)` di migrasi dan `update()`, dilengkapi tes regresi di `SongManagementTest.php`.
2. **Sinkronisasi `offsetAwalTersimpan` & Promise `elemenAudio.play()` di `editor-shared.js`:** Baseline reset offset kini mengikuti nilai tersimpan terbaru (`simpanMetadata()` & `simpanOffset()`), dan kegagalan pemutaran preview HTMLAudio (`ubahPratinjauAudio()`) ditangkap dengan `async/await` + `try/catch`.
3. **Persiapan Awal Chord Pertama ($T_{\text{persiapan}}$) & Degradasi Anggun di `audio-engine.js` & `player.js`:**
   - Menambahkan `sesuaikanAnchorPersiapanAwal()` agar aba-aba chord pertama tetap muat pada tempo cepat tanpa mengubah relasi offset backing track terhadap Beat 1.
   - Preload dan dekode audio TTS maupun *backing track* (`pramuatAsetTimeline()`, `pastikanBufferTerdekode()`, `bisaDiputar()`) menerapkan degradasi anggun: kegagalan fetch/decode MP3 chord atau *backing track* maupun *timeout* polling TTS hanya menonaktifkan jalur terkait tanpa memblokir tombol Putar, metronom, sorotan chord, dan *auto-scroll*.
4. **Penguncian Kuota Lagu (`SongController::store()`):** Pengecekan kuota `song_limit` non-admin kini dibungkus `DB::transaction` + `User::lockForUpdate()` (L91–129) untuk mencegah *quota race condition*.
5. **Konflik Ganda 2 Koordinat (`ChordPlacementController::store()/update()`):** Kedua koordinat (`position` dan `start_beat`) kini selalu dicek ke `$petaKonflik`/`$daftarKonflik`, dikembalikan bersama lewat field `conflicts` saat `409`, dan dihapus atomik saat `force=true`.
6. **Manajemen Role & Kuota User oleh Admin (`UserController::update()`):** Route `PATCH /admin/users/{pengguna}` beserta modal edit di `admin/users/index.blade.php` sudah diimplementasikan (termasuk proteksi ubah role akun sendiri).
7. **Rapid Transpose Race (`player.js::ambilTimeline()`):** Kini memakai `AbortController` (`pengendaliFetchTimeline`) dan token urutan (`urutanPermintaanTimeline`) agar respons lama tidak menimpa state terbaru.
8. **Koreksi Dokumentasi `docs/panduan-belajar/`:** Memperbaiki kesalahan kolom `chord_diagrams` (`id, chord_id, file_path`), menyelaraskan nama fungsi/variabel pasca-refactor Bahasa Indonesia (`NAMING_GUIDE.md`, mis. `putar()` & `hentikan()`), nomor baris, dan kontrak aktual.

### B. Deviasi & Temuan Terbuka (Menunggu Keputusan Arsitektur / Bisnis)
1. **Format backing track:** Validasi di `SongAudioController` hanya menerima `.mp3`, belum WAV/OGG.
2. **Validasi offset minimum 1 birama:** Offset `>= 0` diterima di server; batas minimal $\text{numerator} \times 60 / \text{BPM}$ belum diterapkan.
3. **Time signature:** Input dibatasi ke `4/4, 3/4, 2/4, 6/8` (spesifikasi menyebut pembilang `1..32`).
4. **Paginasi:** Katalog/My Songs memakai `6` item (spesifikasi menyebut `12`).
5. **Filter Root Chord (`?root=`):** Belum dipasang di query filter `ChordController::index()` (baru tersedia `ChordTransposer::extractRoot()`).
6. **Unique constraint placement di DB & live offset reschedule:** Keunikan `(lyric_line_id, position)` dan `(song_id, start_beat)` dijaga transaksi aplikasi; `MesinAudio::aturOffsetBackingTrack()` belum men-reschedule node yang sudah berjalan secara *live*.

---

## 4. Bagian yang Masih Berstatus `BELUM TERVERIFIKASI` (`UNVERIFIED`)

- Deployment pada server produksi Linux / VPS (Nginx/Apache + PHP-FPM + Supervisor queue worker).
- Keandalan layanan eksternal `edge-tts` pada beban produksi konkuren tinggi.
- Pengujian header **CORS** pada object storage / CDN eksternal (pengujian lokal memakai disk `public` di host yang sama).

Lihat rincian perubahan pada [daftar-perbaikan.md](daftar-perbaikan.md) dan bukti hasil eksekusi pada [hasil-pengujian.md](hasil-pengujian.md).
