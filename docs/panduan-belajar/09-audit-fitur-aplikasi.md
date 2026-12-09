# 09 — Audit Fitur Aplikasi

## Tujuan Pembelajaran

Setelah membaca bab ini, kamu mampu:

- Membedakan antara **kebutuhan yang ditulis di spesifikasi**, **fitur yang benar-benar terimplementasi dan teruji**, **penyimpangan (*deviation*)**, serta **kelemahan/bug yang masih terbuka**.
- Menemukan bukti kode dan pengujian aktual untuk setiap fitur ChordCue.

## Prasyarat

- Sudah memahami arsitektur, database, backend, frontend, dan modul fitur ([Bab 04–08](04-arsitektur-dan-struktur-proyek.md) & [fitur/index.md](fitur/index.md)).

---

## 1. Ringkasan Eksekusi & Verifikasi Terkini (30 November 2026)

- **Laravel Test Suite (`php artisan test`):** **187 passed, 1 skipped** (`1.174 assertions`) — `EmailVerificationTest` sengaja di-skip karena di luar cakupan ChordCue.
- **JavaScript Test Suite (`node --test tests/js/*.test.mjs`):** **31 passed, 0 failed** (`auto-scroll.test.mjs`, `beat-grid.test.mjs`, `timing.test.mjs`).
- **Vite Production Build (`npm.cmd run build`):** Sukses (`public/build/assets/app-DWmlY_Ew.js` & `assets/app-FDUvBfjN.css`).
- **Uji Live End-to-End (MySQL lokal + `php artisan serve:all` + `edge-tts` + Chrome DevTools):** Terverifikasi pada `/songs/1` (`80 BPM`, `200 BPM`, Transpose `+1` dengan polling antrean TTS 16 chord) dan `/songs/21` (`104 BPM`), **0 console errors**, **0 failed requests**.

---

## 2. Matriks Audit Fitur Aktual

| Fitur | Lokasi Bukti Aktual | Status | Temuan & Catatan Penting |
|---|---|---|---|
| **Autentikasi & Profil** | `routes/auth.php`, `RegisteredUserController`, `LoginRequest`, `ProfileController` | `IMPLEMENTED` | Login email, register `username`, `song_limit=5`, hapus akun (`deleteWithSongs`). Verifikasi email tidak diwajibkan (selaras §5.2 spesifikasi). |
| **Katalog Publik & My Songs** | `routes/web.php` (L20–64, L91–118), `welcome.blade.php`, `my-songs.blade.php` | `IMPLEMENTED` | Filter `q`, `artist_id`, `genre`, `mood`, `location`, dan `visibility` (fallback ke `public` bila tidak valid) berjalan dengan paginasi **6/hal** (selaras §5.3 spesifikasi). |
| **CRUD Lagu & Kuota** | `SongController` (`store`, `update`, `destroy`), `SongPolicy` | `IMPLEMENTED` | Validasi `title` & `artist` pada create & update selaras `max:120`. Kuota non-admin dijaga secara atomik dengan `DB::transaction` + `User::lockForUpdate()`. |
| **Section & Baris Lirik** | `SongSectionController`, `LyricLineController` | `IMPLEMENTED` | CRUD atomik dengan perapian `sequence`/`line_number`; placement keluar teks otomatis ditangani. |
| **Simple & Beat Editor + Konflik** | `editor-simple.blade.php`, `editor-beat.blade.php`, `ChordPlacementController` | `IMPLEMENTED` | Koordinat `position` & `start_beat` independen + `release()` (otomatis menghapus *orphan* bila kedua koordinat menjadi `null`), transaksi `lockForUpdate()`, modal `409 + force` termasuk penanganan atomik konflik ganda 2 koordinat sekaligus (`$petaKonflik`/`conflicts`). |
| **Backing Track & Offset** | `SongAudioController`, `editor-shared.js` | `IMPLEMENTED` | Mendukung **MP3** (`15 MB`) dan offset desimal `0..999.999` (3 desimal, selaras `DECIMAL(6,3)` dan §5.5 spesifikasi). |
| **Beat Grid Global** | `BeatGridBuilder.php`, `beat-editor.js` | `IMPLEMENTED` | Sinkron PHP & JS, mendukung `4/4`, `3/4`, `2/4`, `6/8` (selaras §5.4 spesifikasi). |
| **Transpose Sesi** | `ChordTransposer.php`, `SongTimelineController.php` | `IMPLEMENTED` | Pergeseran `-11..+11` semitone *read-only*, pembuatan chord *on-demand*, teruji di `TimelineTest` & live Chrome. |
| **Pustaka Chord & Diagram** | `ChordController`, `chords/index.blade.php`, `ChordDiagram` | `IMPLEMENTED` | Grid 25/hal, panel pratinjau sticky, pencarian `?q=`, CRUD admin via modal, validasi diagram PNG/JPG (`chord_diagram_max_mb`), hapus bersih tanpa baris DB placeholder. |
| **Text-to-Speech (`edge-tts`)** | `PronunciationGenerator`, `GenerateChordAudio`, `config/pronunciation.php`, `config/tts.php` | `IMPLEMENTED` | Voice default `id-ID-ArdiNeural` + kamus Indonesia + `tts_respelling` (`aug -> augg`), selaras dengan §3.3 & §7.6 spesifikasi. Teruji live via `serve:all`. |
| **Audio Player & Auto-Scroll** | `audio-engine.js`, `player.js`, `auto-scroll.js`, `player.blade.php` | `IMPLEMENTED` | Web Audio `GainNode`, `ukurAkhirUcapan`, $T_{\text{persiapan}} = \max(B, D_1 + M)$, degradasi anggun saat gagal unduh/dekode TTS maupun *backing track*, *auto-scroll* `rAF`. |
| **Panel Admin** | `UserController`, `ArtistController`, `CategoryController`, `/admin/songs` | `IMPLEMENTED` | Kelola Lagu, Artis, Kategori, serta Kelola User lengkap (cari, filter, ubah `role` & `song_limit` via modal + `PATCH /admin/users/{pengguna}`, dan hapus user dengan proteksi akun sendiri). |

---

## 3. Daftar Kelemahan Teknis yang Disengaja Dibiarkan (Menunggu Keputusan Arsitektur)

Perubahan di bawah **tidak diubah sepihak** karena menyangkut aturan bisnis, skema database, atau kontrak API:
1. **Rute tidak terpakai (`POST /songs/{lagu}/backing-track` & `songs.edit`) dan rute verifikasi email Breeze (`verify-email`)** yang dipertahankan demi kompatibilitas.
2. **Ketiadaan unique constraint database** pada `(lyric_line_id, position)` dan `(song_id, start_beat)` — keunikan saat ini ditegakkan penuh oleh transaksi aplikasi (`DB::transaction` + `Song::lockForUpdate()`).
3. **Live offset adjustment selama lagu berjalan (`MesinAudio::aturOffsetBackingTrack`)** belum men-stop/reschedule node Web Audio yang sudah terlanjur dijadwalkan di `AudioBufferSourceNode`. *(Saat ini UI Editor terpisah dari Player.)*

> **Sudah Diselesaikan di Kode Aktual:** Kelemahan lama berupa *quota race condition* (`SongController::store()` kini memakai `User::lockForUpdate()`), *dual conflict* (`ChordPlacementController::store()/update()` kini menghapus kedua konflik secara atomik), pengelolaan `role` & `song_limit` Admin (`PATCH /admin/users/{pengguna}`), serta *rapid transpose race* (`player.js::ambilTimeline()` kini memakai `AbortController` + `urutanPermintaanTimeline`) **sudah diperbaiki dan terverifikasi**.

---

## 4. Latihan & Kuis

### Latihan
1. Pilih 1 temuan berstatus `PARTIALLY IMPLEMENTED` pada tabel di atas, lalu buka file PHP-nya untuk memverifikasi sendiri baris mana yang menyebabkannya.
2. Buka [17 — Perbandingan Spesifikasi](17-perbandingan-spesifikasi.md) untuk melihat matriks pemetaan pasal demi pasal terhadap `SPESIFIKASI_SISTEM_ChordCue.md`.

### Kuis
1. Apa perbedaan antara status `DEVIATION` dan `BUG` dalam audit kode?
2. Mengapa masalah *quota race condition* tidak langsung diubah tanpa persetujuan dan desain transaksi?

#### Kunci Jawaban
1. **`DEVIATION`** berarti implementasi berjalan stabil dan konsisten, tetapi nilainya sengaja dibuat berbeda dari spesifikasi awal (contoh: paginasi katalog `6` bukan `12`, atau pembatasan birama ke `4/4, 3/4, 2/4, 6/8`). **`BUG`** berarti kode berpotensi gagal atau menyalahi aturan integritas data (contoh sebelumnya: `title max:255` vs kolom DB `VARCHAR(120)` — sudah diperbaiki).
2. Karena mengunci baris `users` atau mengubah transaksi pembuatan lagu termasuk perubahan kontrol konkurensi/perilaku bisnis yang perlu dirancang dan diuji bersama dampak lock database (dan kini sudah diterapkan secara aman memakai `DB::transaction` + `User::lockForUpdate()`).

---

## Rangkuman & Checklist

- Mayoritas fitur inti ChordCue (`IMPLEMENTED`) sudah berjalan, teruji oleh 187 test PHP (1 skipped) + 31 test JS + uji Chrome live.
- Bagian yang berbeda dari spesifikasi dan kelemahan tersisa dicatat transparan agar tidak menimbulkan klaim berlebih saat sidang.
- **Lanjut ke:** [10 — Integrasi Library](10-integrasi-library.md).

- [ ] Saya dapat menjelaskan perbedaan fitur `IMPLEMENTED`, `PARTIALLY IMPLEMENTED`, dan `DEVIATION`.
- [ ] Saya mengetahui 3 kelemahan teknis yang masih terbuka serta 4 kelemahan lama yang sudah diselesaikan.
