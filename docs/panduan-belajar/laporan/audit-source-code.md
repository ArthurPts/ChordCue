# Laporan Audit Source Code ChordCue

**Tanggal audit awal:** 2026-11-29  
**Pemutakhiran & verifikasi lengkap:** 2026-11-30  

---

## 1. Lingkup Pemeriksaan

- Kondisi Git (`git status`, branch `main`, riwayat commit, perubahan *uncommitted*).
- Konfigurasi dependency & lingkungan (`composer.json`, `package.json`, `phpunit.xml`, `.env.example`, `config/*.php`).
- Skema database (`database/migrations/` — 10 tabel inti + 3 file infrastruktur) & seeder (`database/seeders/`).
- Lapisan backend (`routes/web.php`, `routes/auth.php`, `bootstrap/app.php`, `EnsureUserIsAdmin`, `SongPolicy`, 11 Controller app + 9 Controller Auth, 3 Service, `GenerateChordAudio`, 3 Artisan Command).
- Lapisan frontend (`resources/views/**/*.blade.php`, `resources/css/{tokens,app}.css`, `tailwind.config.js`, `vite.config.js`, `resources/js/{app,bootstrap}.js`, `alpine/*.js`, `audio/audio-engine.js`, `player/auto-scroll.js`).
- Dokumen spesifikasi ([SPESIFIKASI_SISTEM_ChordCue.md](../../../01-docs/spesifikasi/SPESIFIKASI_SISTEM_ChordCue.md)) dan suite pengujian (`tests/Feature/`, `tests/Unit/`, `tests/js/*.test.mjs`).

---

## 2. Kondisi Git & Gambaran Arsitektur

- **Branch aktif:** `main` (tracking `origin/main`).
- **Arsitektur aktual:** Laravel 12 MVC + `SongPolicy` + `app/Services/` (`ChordTransposer`, `BeatGridBuilder`, `PronunciationGenerator`) + `GenerateChordAudio` (`ShouldQueue`, `QUEUE_CONNECTION=database`) + Blade & Alpine.js + modul Vanilla JS mandiri (`audio-engine.js` dengan Web Audio API & `auto-scroll.js` dengan `requestAnimationFrame`).

---

## 3. Ringkasan Temuan Audit Utama

### A. Temuan yang Sudah Diperbaiki (Low-Risk / Terverifikasi)
1. **Validasi `songs.title` di `SongController::store()` (`max:255` → `max:120`):** Diselaraskan dengan panjang kolom `VARCHAR(120)` di migrasi dan `update()`, dilengkapi tes regresi di `SongManagementTest.php`.
2. **Sinkronisasi `savedInitialOffset` & Promise `el.play()` di `editor-shared.js`:** Baseline reset offset kini mengikuti nilai tersimpan terbaru, dan kegagalan pemutaran preview HTMLAudio ditangkap dengan `async/await` + `try/catch`.
3. **Persiapan Awal Chord Pertama ($T_{\text{persiapan}}$) & Toleransi Kegagalan Aset TTS di `audio-engine.js` & `player.js`:**
   - Menambahkan `adjustAnchorsForInitialPreparation()` agar aba-aba chord pertama tetap muat pada tempo cepat tanpa mengubah relasi offset backing track terhadap Beat 1.
   - Preload dan dekode audio TTS per-chord dibuat opsional (`preloadTimelineAssets()`, `ensureBuffersDecoded()`, `canPlay()`) sehingga kegagalan MP3 chord dilewati tanpa memblokir Play, metronom, maupun backing track.
4. **Koreksi Dokumentasi `docs/panduan-belajar/`:** Memperbaiki kesalahan kolom `chord_diagrams` (`image_path, finger detail` → `id, chord_id, file_path`), menghapus nama function fiktif `togglePlayback` (diganti `play()` & `stop()`), dan melengkapi seluruh bab dengan bedah kode *line-by-line* aktual.

### B. Deviasi & Temuan Terbuka (Menunggu Keputusan Arsitektur / Bisnis)
1. **Format backing track:** Validasi di `SongAudioController` hanya menerima `.mp3`, belum WAV/OGG.
2. **Validasi offset minimum 1 birama:** Offset `>= 0` diterima di server; batas minimal $\text{numerator} \times 60 / \text{BPM}$ belum diterapkan.
3. **Time signature:** Input dibatasi ke `4/4, 3/4, 2/4, 6/8` (spesifikasi menyebut pembilang `1..32`).
4. **Paginasi:** Katalog/My Songs memakai `6` item (spesifikasi menyebut `12`).
5. **Quota race condition:** `SongController::store()` mengecek kuota `count()` tanpa mengunci baris `users`.
6. **Dual conflict saat `force=true`:** `ChordPlacementController::store()/update()` hanya menimpa konflik pertama (`position`) jika kedua koordinat (`position` dan `start_beat`) bentrok ke dua placement berbeda bersamaan.
7. **Admin Kelola User & Filter Root Chord:** UI/controller ubah `role` & `song_limit` di `UserController` serta filter `?root=` di `ChordController::index()` belum diimplementasikan.
8. **Rapid transpose request order di `player.js`:** Belum memakai `AbortController` atau request token saat user mengklik transpose berkali-kali dengan cepat.

---

## 4. Bagian yang Masih Berstatus `BELUM TERVERIFIKASI` (`UNVERIFIED`)

- Deployment pada server produksi Linux / VPS (Nginx/Apache + PHP-FPM + Supervisor queue worker).
- Keandalan layanan eksternal `edge-tts` pada beban produksi konkuren tinggi.
- Pengujian header **CORS** pada object storage / CDN eksternal (pengujian lokal memakai disk `public` di host yang sama).

Lihat rincian perubahan pada [daftar-perbaikan.md](daftar-perbaikan.md) dan bukti hasil eksekusi pada [hasil-pengujian.md](hasil-pengujian.md).
