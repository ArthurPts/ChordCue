# 17 — Perbandingan Spesifikasi dengan Implementasi Aktual

Dokumen acuan spesifikasi: [SPESIFIKASI_SISTEM_ChordCue.md](../../01-docs/spesifikasi/SPESIFIKASI_SISTEM_ChordCue.md) dan [chordcue-10table-schema.sql](../../01-docs/spesifikasi/chordcue-10table-schema.sql).

> **Prinsip Kredibilitas:** Baris status di bawah ini disusun murni berdasarkan pembuktian *source code* aktual, hasil test suite (178 PHP + 29 JS), serta uji langsung pada MySQL lokal + `php artisan serve:all` + Chrome DevTools (30 November 2026).

---

## 1. Matriks Perbandingan Kebutuhan vs Source Code

| No | Kebutuhan di Spesifikasi (Pasal) | Implementasi Aktual di Source Code | Status | Catatan & Bukti |
|---|---|---|---|---|
| 1 | Registrasi & login (`username`, email, `song_limit=5`, wajib verifikasi email) — §5.1, §5.2 | Register memakai `username`, login memakai `email`, `song_limit=5`, **tanpa** `MustVerifyEmail` maupun kolom `email_verified_at` | `DEVIATION` | `RegisteredUserController.php`, `User.php`, `0001_01_01_000000_create_users_table.php` (`EmailVerificationTest` di-skip) |
| 2 | Katalog publik + pencarian & filter + paginasi 12 lagu/halaman — §5.3 | Pencarian & filter `artist`, `genre`, `mood`, `location` berjalan, namun paginasi menggunakan **6 lagu/halaman** | `DEVIATION` | `routes/web.php` L20–64 (`->paginate(6)`) |
| 3 | Kuota lagu per user (`song_limit`), slot kembali saat hapus, admin tak terbatas — §5.3 | Ditegakkan di `SongController::store()` untuk non-admin; validasi `title` kini selaras `max:120` | `IMPLEMENTED` | `SongController.php` L66 & L84–89; `SongManagementTest.php` *(catatan: pengecekan kuota masih non-locking)* |
| 4 | Backing track MP3/WAV/OGG max 15 MB + validasi offset minimal 1 birama — §5.5, §10.2 | Validasi hanya menerima **`.mp3`** (`max:15MB` dari `config('chordcue.backing_track_max_mb')`); validasi offset menerima `>= 0` (3 desimal) **tanpa** pengecekan minimum 1 birama | `PARTIALLY IMPLEMENTED` | `SongAudioController.php` L34–46, L126–132 |
| 5 | Time signature dengan pembilang bebas `1..32` dan penyebut — §5.4 | Input dibatasi hanya `4/4, 3/4, 2/4, 6/8` | `DEVIATION` | `SongController.php` L70 (`in:4/4,3/4,2/4,6/8`) |
| 6 | Simple Editor (`position`) & Beat Editor (`start_beat`) independen + transaksi `409 Conflict` / `force` — §5.4, §7.2, §7.3 | Implementasi penuh beserta `release()` & penanganan baris memendek (`LyricLineController`); *catatan:* konflik ganda pada 2 koordinat sekaligus belum di-handle ganda | `IMPLEMENTED` / `PARTIALLY IMPLEMENTED` | `ChordPlacementController.php`, `BeatGridBuilder.php`, `beat-editor.js`, `simple-editor.js` |
| 7 | Timeline JSON + Transpose *read-only* `-11..+11` + auto-create chord baru — §5.7, §7.5, §9.3 | Berjalan sesuai kontrak (`SongTimelineController` + `ChordTransposer`); catatan: menampilkan semua placement dengan `position != null`, sementara `audio_ready` mengecek placement yang memiliki `start_beat != null` | `IMPLEMENTED` | `SongTimelineController.php`, `ChordTransposer.php`, `TimelineTest.php` |
| 8 | Voice default & konfigurasi TTS/margin (`tts.voice = id-ID-ArdiNeural`, `cue_margin_ms = 1000`, `tts_respelling`) — §3.3, §5.8, §7.6 | Spesifikasi sudah diselaraskan dengan konfigurasi aktual (`config/tts.php`, `config/chordcue.php`, `config/pronunciation.php`) | `IMPLEMENTED` | `config/tts.php`, `config/chordcue.php`, `config/pronunciation.php` |
| 9 | Preload audio wajib sebelum Play vs ketahanan Player & persiapan awal $T_{\text{persiapan}}$ — §5.6, §7.4, §10.1 | Spesifikasi terbaru **sudah disinkronkan**: `AudioEngine` menjaga anchor offset dasar + menambahkan $T_{\text{persiapan}} = \max(B, D_1 + M)$ + gagal fetch/decode TTS per-chord dilewati tanpa memblokir Play/metronom/backing track | `IMPLEMENTED` | `audio-engine.js`, `player.js`, `01-docs/spesifikasi/SPESIFIKASI_SISTEM_ChordCue.md`, `tests/js/timing.test.mjs` |
| 10 | Pustaka Chord (`/chords`) dengan filter chord dasar (`?root=`) — §5.11 | Grid 25/hal, pencarian `?q=`, CRUD & upload diagram (`chord_diagram_max_mb`) berjalan. Filter `?root=` baru ada di helper `ChordTransposer::extractRoot()`, belum dipasang di `ChordController::index()` | `PARTIALLY IMPLEMENTED` | `ChordController.php`, `ChordTransposer.php` L130–138 |
| 11 | Admin kelola user (termasuk ubah `role` dan ubah `song_limit`), lagu, kategori, artis — §5.9 | Kelola Lagu, Kategori 3 tab, Artis, dan Hapus User berjalan; **ubah `role` dan ubah `song_limit` user dari panel admin** belum ada di `UserController` | `PARTIALLY IMPLEMENTED` | `UserController.php` (hanya `index` & `destroy`), `ArtistController.php`, `CategoryController.php` |
| 12 | Penghapusan file eksplisit (`deleteWithFiles`, `deleteWithSongs`) tanpa Observer — §6.2 | Diimplementasikan penuh pada `Song`, `Chord`, `ChordDiagram`, dan `User` | `IMPLEMENTED` | `app/Models/{Song,Chord,ChordDiagram,User}.php`, `ChordTest.php`, `SongManagementTest.php` |

---

## 2. Daftar Hal yang Berstatus `BELUM TERVERIFIKASI` (`UNVERIFIED`)

Meskipun telah teruji penuh pada suite otomatis (`178` PHP + `29` JS) dan pengujian *live* lokal (Windows XAMPP MySQL + `php artisan serve:all` + `edge-tts` + Chrome DevTools), hal-hal berikut **masih berstatus `UNVERIFIED`** karena di luar lingkungan pengujian lokal saat ini:

1. **Deployment pada server produksi Linux / VPS** (Nginx/Apache + PHP-FPM + proses daemon **Supervisor** untuk `queue:work`).
2. **Keandalan layanan eksternal Microsoft Edge TTS di bawah beban trafik tinggi produksi** (ketergantungan jaringan eksternal tidak dapat dijamin dari uji tunggal lokal).
3. **Header CORS penyimpanan eksternal (S3 / CDN)** apabila berkas audio nantinya tidak disajikan dari domain yang sama dengan aplikasi (`public` disk lokal).

---

- [ ] Saya dapat menjelaskan setiap perbedaan `DEVIATION` dan `PARTIALLY IMPLEMENTED` secara jujur dengan bukti lokasi kodenya.
