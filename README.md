# ChordCue

**ChordCue** adalah aplikasi web latihan gitar berbasis Laravel yang memadukan lembar lirik dan chord (*chordsheet*), editor penempatan chord dua-koordinat (*Simple Editor* & *Beat Editor*), metronom presisi Web Audio API, sinkronisasi *backing track* MP3, transposisi real-time, serta aba-aba suara chord otomatis menggunakan **Text-to-Speech (`edge-tts`)**.

## Fitur Utama

- **Katalog Lagu & Pencarian (`/`):** Jelajahi lagu publik berdasarkan judul, artis, genre, mood, dan lokasi.
- **Player Latihan (`/songs/{lagu}`):**
  - Penjadwalan presisi dengan Web Audio API (`AudioContext.currentTime`) + lookahead scheduler.
  - Count-in 1 birama + sinkronisasi *backing track* MP3 (`offset >= 0`) dan persiapan awal $T_{\text{persiapan}} = \max(B, D_1 + M)$.
  - Pengaturan Tempo Sesi (40–240 BPM), Transpose Sesi (−11 s/d +11 semitone), mute per jalur (Metronom, Suara Chord, Musik Pengiring), dan *auto-scroll* lembar lirik.
- **Editor Dua-Koordinat:**
  - **Simple Editor (`/songs/{lagu}/editor/simple`):** Kelola metadata, section, baris lirik, drag-and-drop chord ke huruf (`position`), dan unggah backing track MP3 + offset.
  - **Beat Editor (`/songs/{lagu}/editor/beat`):** Jadwalkan chord pada grid bar & beat global (`start_beat`).
- **Pustaka Chord (`/chords`):** Referensi 25 chord per halaman + panel pratinjau diagram sticky (serta modal kelola chord & diagram khusus Admin).
- **Audio Chord TTS Berbasis Antrean (`edge-tts`):** Pelafalan otomatis Bahasa Indonesia via `PronunciationGenerator` dan generasi audio MP3 asinkron lewat Laravel Queue (`database`).
- **Panel Admin (`/admin/*`):** Kelola User (termasuk ubah role & `song_limit`), Kelola Lagu, Kelola Artis, dan Kelola Kategori.

## Teknologi

- **Backend:** PHP 8.2+, Laravel 12, MySQL 8
- **Frontend:** Blade, Alpine.js, Tailwind CSS v3 (PostCSS), Vite, Web Audio API
- **TTS:** Pustaka PHP native `afaya/edge-tts` (`andresayac/edge-tts-php`, default voice: `id-ID-ArdiNeural`; tersedia fallback opsional CLI Python via `TTS_DRIVER=python`)
- **Testing:** Pest (PHP Feature & Unit Tests), Node `node:test` (JS Timing, Beat Grid, & Auto-Scroll Tests)

## Instalasi & Menjalankan Lokal

Lihat panduan lengkap di [01-docs/panduan/SETUP.md](01-docs/panduan/SETUP.md). Ringkasnya:

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan storage:link
php artisan migrate:fresh --seed
```

Jalankan server web dan queue worker TTS sekaligus:

```bash
php artisan serve:all
```

Atau jalankan server web, queue worker, dan Vite dev server sekaligus:

```bash
composer dev
```

> Untuk build aset produksi: `npm run build` (di Windows PowerShell gunakan `npm.cmd run build`).

## Menjalankan Pengujian

```bash
# Backend test suite (Pest)
php artisan test

# Frontend unit tests (Web Audio timing, beat grid, auto-scroll)
node --test tests/js/auto-scroll.test.mjs tests/js/beat-grid.test.mjs tests/js/timing.test.mjs
```

## Dokumentasi

- Indeks Dokumentasi Proyek: [01-docs/README.md](01-docs/README.md)
- Spesifikasi Sistem: [01-docs/spesifikasi/SPESIFIKASI_SISTEM_ChordCue.md](01-docs/spesifikasi/SPESIFIKASI_SISTEM_ChordCue.md)
- Panduan Belajar Codebase (31 modul + indeks HTML): [docs/panduan-belajar/README.md](docs/panduan-belajar/README.md) (peta belajar: [docs/panduan-belajar/00-peta-pembelajaran.md](docs/panduan-belajar/00-peta-pembelajaran.md))
