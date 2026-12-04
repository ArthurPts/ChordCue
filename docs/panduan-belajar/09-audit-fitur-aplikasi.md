# 09 — Audit Fitur Aplikasi

## Tujuan Pembelajaran

Setelah membaca bab ini, kamu mampu:

- Membedakan antara **kebutuhan yang ditulis di spesifikasi**, **fitur yang benar-benar terimplementasi dan teruji**, **penyimpangan (*deviation*)**, serta **kelemahan/bug yang masih terbuka**.
- Menemukan bukti kode dan pengujian aktual untuk setiap fitur ChordCue.

## Prasyarat

- Sudah memahami arsitektur, database, backend, frontend, dan modul fitur ([Bab 04–08](04-arsitektur-dan-struktur-proyek.md) & [fitur/index.md](fitur/index.md)).

---

## 1. Ringkasan Eksekusi & Verifikasi Terkini (30 November 2026)

- **Laravel Test Suite (`php artisan test`):** **187 passed, 1 skipped** (`1171 assertions`) — `EmailVerificationTest` sengaja di-skip karena di luar cakupan ChordCue.
- **JavaScript Test Suite (`node --test tests/js/*.test.mjs`):** **29 passed, 0 failed** (`auto-scroll.test.mjs`, `beat-grid.test.mjs`, `timing.test.mjs`).
- **Vite Production Build (`npm.cmd run build`):** Sukses, **65 modules transformed** (`public/build/assets/app-BZFSfz-z.js`).
- **Uji Live End-to-End (MySQL lokal + `php artisan serve:all` + `edge-tts` + Chrome DevTools):** Terverifikasi pada `/songs/1` (`80 BPM`, `200 BPM`, Transpose `+1` dengan polling antrean TTS 16 chord) dan `/songs/21` (`104 BPM`), **0 console errors**, **0 failed requests**.

---

## 2. Matriks Audit Fitur Aktual

| Fitur | Lokasi Bukti Aktual | Status | Temuan & Catatan Penting |
|---|---|---|---|
| **Autentikasi & Profil** | `routes/auth.php`, `RegisteredUserController`, `LoginRequest`, `ProfileController` | `IMPLEMENTED` / `DEVIATION` | Login email, register `username`, `song_limit=5`, hapus akun (`deleteWithSongs`). Verifikasi email tidak diwajibkan. |
| **Katalog Publik & My Songs** | `routes/web.php` (L20–64, L91–117), `welcome.blade.php`, `my-songs.blade.php` | `DEVIATION` | Filter `q`, `artist_id`, `genre`, `mood`, `location`, dan `visibility` berjalan, namun paginasi memakai **6/hal** (spec menyebut 12). |
| **CRUD Lagu & Kuota** | `SongController` (`store`, `update`, `destroy`), `SongPolicy` | `IMPLEMENTED` | Validasi `title` create & update kini selaras `max:120`. Kuota dicek untuk non-admin (masih berpotensi *race* bila paralel). |
| **Section & Baris Lirik** | `SongSectionController`, `LyricLineController` | `IMPLEMENTED` | CRUD atomik dengan perapian `sequence`/`line_number`; placement keluar teks otomatis ditangani. |
| **Simple & Beat Editor + Konflik** | `editor-simple.blade.php`, `editor-beat.blade.php`, `ChordPlacementController` | `IMPLEMENTED` | Koordinat `position` & `start_beat` independen + `release()`, transaksi `lockForUpdate()`, modal `409 + force`. *Catatan:* konflik ganda pada 2 koordinat sekaligus perlu kehati-hatian. |
| **Backing Track & Offset** | `SongAudioController`, `editor-shared.js` | `PARTIALLY IMPLEMENTED` | Mendukung **MP3** (`15 MB`) dan offset desimal `>= 0` (3 desimal). Format `WAV/OGG` & validasi offset minimum **1 birama** belum diterapkan. |
| **Beat Grid Global** | `BeatGridBuilder.php`, `beat-editor.js` | `IMPLEMENTED` | Sinkron PHP & JS, mendukung `4/4`, `3/4`, `2/4`, `6/8` (dibatasi ke 4 pilihan, spec menyebut pembilang 1–32). |
| **Transpose Sesi** | `ChordTransposer.php`, `SongTimelineController.php` | `IMPLEMENTED` | Pergeseran `-11..+11` semitone *read-only*, pembuatan chord *on-demand*, teruji di `TimelineTest` & live Chrome. |
| **Pustaka Chord & Diagram** | `ChordController`, `chords/index.blade.php`, `ChordDiagram` | `IMPLEMENTED` | Grid 25/hal, panel pratinjau sticky, pencarian `?q=`, CRUD admin via modal, validasi diagram PNG/JPG (`chord_diagram_max_mb`), hapus bersih tanpa baris DB placeholder. |
| **Text-to-Speech (`edge-tts`)** | `PronunciationGenerator`, `GenerateChordAudio`, `config/pronunciation.php`, `config/tts.php` | `IMPLEMENTED` | Voice default `id-ID-ArdiNeural` + kamus Indonesia + `tts_respelling` (`aug -> augg`), selaras dengan §3.3 & §7.6 spesifikasi. Teruji live via `serve:all`. |
| **Audio Player & Auto-Scroll** | `audio-engine.js`, `player.js`, `auto-scroll.js`, `player.blade.php` | `IMPLEMENTED` | Web Audio `GainNode`, `measureSpeechEnd`, $T_{\text{persiapan}} = \max(B, D_1 + M)$, TTS opsional saat gagal unduh/dekode, *auto-scroll* `rAF`. |
| **Panel Admin** | `UserController`, `ArtistController`, `CategoryController`, `/admin/songs` | `IMPLEMENTED` | Kelola Lagu, Artis, Kategori, serta Kelola User lengkap (cari, filter, ubah `role` & `song_limit` via modal + `PATCH /admin/users/{user}`, dan hapus user dengan proteksi akun sendiri). |

---

## 3. Daftar Kelemahan Teknis yang Disengaja Dibiarkan (Menunggu Keputusan Arsitektur)

Perubahan di bawah **tidak diubah sepihak** karena menyangkut aturan bisnis, skema database, atau kontrak API:
1. **Validasi `backing_track` MP3-only vs WAV/OGG** dan **validasi offset minimum 1 birama**.
2. **Quota race condition** pada `SongController::store()` jika 1 user mengirim beberapa `POST /songs` secara paralel persis bersamaan (memerlukan `User::lockForUpdate()`).
3. **Konflik ganda (*dual conflict*) dengan `force=true`** di `ChordPlacementController::store()/update()`: pengecekan berhenti setelah menemukan konflik pertama (`position`); jika `start_beat` juga bentrok dengan placement berbeda, SQL atau duplikasi bisa terjadi.
4. **Ketiadaan unique constraint database** pada `(lyric_line_id, position)` dan `(song_id, start_beat)` — keunikan saat ini ditegakkan penuh oleh transaksi aplikasi.
5. **Pengelolaan `role` & `song_limit` oleh Admin** kini sudah diimplementasikan penuh di `UserController::update()` (`PATCH /admin/users/{user}`) beserta modal edit pada `admin/users/index.blade.php`.
6. **Live offset adjustment selama lagu berjalan (`setBackingTrackOffset`)** belum men-stop/reschedule node Web Audio yang sudah terlanjur dijadwalkan di `AudioBufferSourceNode`. *(Saat ini UI Editor terpisah dari Player.)*
7. **Rapid transpose race di `player.js`:** Jika user menekan `+1` berkali-kali super cepat saat jaringan lambat, request lama yang selesai belakangan berpotensi menimpa `timelineData` terbaru (belum memakai `AbortController` / request sequence token).

---

## 4. Latihan & Kuis

### Latihan
1. Pilih 1 temuan berstatus `PARTIALLY IMPLEMENTED` pada tabel di atas, lalu buka file PHP-nya untuk memverifikasi sendiri baris mana yang menyebabkannya.
2. Buka [17 — Perbandingan Spesifikasi](17-perbandingan-spesifikasi.md) untuk melihat matriks pemetaan pasal demi pasal terhadap `SPESIFIKASI_SISTEM_ChordCue.md`.

### Kuis
1. Apa perbedaan antara status `DEVIATION` dan `BUG` dalam audit kode?
2. Mengapa masalah *quota race condition* tidak langsung diubah tanpa persetujuan dan desain transaksi?

#### Kunci Jawaban
1. **`DEVIATION`** berarti implementasi berjalan stabil dan konsisten, tetapi nilainya sengaja dibuat berbeda dari spesifikasi awal (contoh: paginasi `6` bukan `12`, voice `id-ID-ArdiNeural` bukan `en-US-AriaNeural`). **`BUG`** berarti kode berpotensi gagal atau menyalahi aturan integritas data (contoh sebelumnya: `title max:255` vs kolom DB `VARCHAR(120)` — sudah diperbaiki).
2. Karena mengunci baris `users` atau mengubah transaksi pembuatan lagu termasuk perubahan kontrol konkurensi/perilaku bisnis yang perlu dirancang dan diuji bersama dampak lock database.

---

## Rangkuman & Checklist

- Mayoritas fitur inti ChordCue (`IMPLEMENTED`) sudah berjalan, teruji oleh 178 test PHP + 29 test JS + uji Chrome live.
- Bagian yang berbeda dari spesifikasi dan kelemahan tersisa dicatat transparan agar tidak menimbulkan klaim berlebih saat sidang.
- **Lanjut ke:** [10 — Integrasi Library](10-integrasi-library.md).

- [ ] Saya dapat menjelaskan perbedaan fitur `IMPLEMENTED`, `PARTIALLY IMPLEMENTED`, dan `DEVIATION`.
- [ ] Saya mengetahui 7 kelemahan teknis yang tercatat untuk evaluasi lanjutan.
