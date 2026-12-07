# Indeks Pembahasan Fitur *End-to-End* (Fase D)

Setiap dokumen di folder `docs/panduan-belajar/fitur/` menelusuri **satu fitur utuh dari ujung ke ujung**: mulai dari tombol yang diklik pengguna di antarmuka Blade/Alpine → HTTP request → Route & Middleware → Policy & Controller → Service / Queue / Database → Response → Pembaruan tampilan atau pemutaran Audio.

## Prasyarat

Disarankan sudah membaca [06 — Alur Kerja Aplikasi](../06-alur-kerja-aplikasi.md), [07 — Backend dan Routing](../07-backend-dan-routing.md), dan [08 — Frontend dan Interaksi](../08-frontend-dan-interaksi.md).

---

## Daftar Modul Fitur

| Urutan | Modul | Fitur yang Dibahas | File Utama yang Dibedah |
|---|---|---|---|
| 1 | [Autentikasi & Profil](authentication.md) | Registrasi dengan `username`, login `email` + *rate limiting*, reset sandi, edit profil, hapus akun (`deleteWithSongs`), perbedaan dengan spesifikasi verifikasi email | `routes/auth.php`, `RegisteredUserController`, `LoginRequest`, `ProfileController`, `User` |
| 2 | [Manajemen Lagu & Katalog](manajemen-lagu.md) | Katalog publik `/` & `/my/songs`, pencarian & filter kategori/artis, buat lagu + cek kuota `song_limit`, hapus lagu (`deleteWithFiles`), batas judul 120 | `routes/web.php`, `SongController`, `SongPolicy`, `welcome.blade.php`, `my-songs.blade.php` |
| 3 | [Editor Lagu (Simple, Beat & Audio Referensi)](editor-lagu.md) | CRUD Section & Baris Lirik, *drag-and-drop* chord ke huruf vs ke beat, pelepasan `release`, *conflict 409 + force*, upload MP3, pratinjau audio, simpan & reset *offset* | `editor-shared.js`, `simple-editor.js`, `beat-editor.js`, `ChordPlacementController`, `SongAudioController` |
| 4 | [Timeline & Beat Grid](timeline-dan-beat.md) | Pembuatan grid birama global oleh `BeatGridBuilder`, kontrak JSON `/songs/{lagu}/timeline`, penempatan `position` vs `start_beat`, logika *unused placements* | `BeatGridBuilder.php`, `beat-editor.js`, `SongTimelineController.php` |
| 5 | [Chord, Pustaka Chord & Transpose](chord-dan-transpose.md) | Halaman `/chords` (25/hal + preview sticky), CRUD chord & diagram Admin, validasi ukuran `chord_diagram_max_mb`, algoritma `ChordTransposer` (`-11..+11`, sharp/flat, slash bass), pembuatan chord *on-demand* | `ChordController`, `ChordTransposer`, `ChordDiagram`, `chords/index.blade.php` |
| 6 | [Audio Player & Auto-Scroll](audio-player.md) | Web Audio API *multi-track* (`GainNode`), `hitungAnchorWaktu`, persiapan awal $T_{\text{persiapan}}$, *RMS speech-end*, degradasi anggun saat gagal preload/decode TTS maupun *backing track*, polling audio, *auto-scroll* `requestAnimationFrame` | `player.js`, `audio-engine.js`, `auto-scroll.js`, `player.blade.php` |
| 7 | [Text-to-Speech (Edge-TTS & Pelafalan)](text-to-speech.md) | Kamus pelafalan `config/pronunciation.php`, *greedy longest-match* di `PronunciationGenerator`, *respelling* khusus TTS, job `GenerateChordAudio`, nama file MP3 aman, perintah artisan pemulihan | `PronunciationGenerator`, `config/pronunciation.php`, `GenerateChordAudio`, `config/tts.php` |
| 8 | [Fitur Lainnya (Panel Administrasi)](fitur-lainnya.md) | Manajemen User (cari, filter, ubah `role` & `song_limit`, hapus user & proteksi akun sendiri), Manajemen Lagu Admin (`/admin/songs`), Manajemen Artis (`/admin/artists`), Manajemen Kategori 3 tab (`genre`, `mood`, `location`) | `UserController`, `ArtistController`, `CategoryController`, `EnsureUserIsAdmin`, `admin/*/index.blade.php` |

---

## Peta Ketergantungan Antar-Fitur

```mermaid
flowchart LR
    Auth["1. Auth & Role"] --> Lagu["2. Manajemen Lagu"]
    Lagu --> Editor["3. Simple & Beat Editor"]
    Editor --> Timeline["4. Beat Grid & Timeline"]
    TTS["7. Pronunciation & Edge-TTS"] --> Transpose["5. Pustaka Chord & Transpose"]
    Timeline --> Player["6. Audio Player & Auto-Scroll"]
    Transpose --> Player
    Auth --> Admin["8. Panel Admin"]
    Admin --> Transpose
```

- [ ] Saya siap menelusuri alur fitur lengkap mulai dari [Autentikasi & Profil](authentication.md).
