# Panduan Belajar Source Code ChordCue

Dokumentasi pembelajaran menyeluruh untuk **ChordCue** — Aplikasi Penyusun Komposisi Lagu Gitar Berbasis Chord dan Text-to-Speech (Laravel 12, MySQL 8, Blade + Alpine.js, Tailwind CSS, Web Audio API, dan Python `edge-tts`).

Panduan ini ditulis bertahap dari konsep pemrograman paling dasar hingga bedah source code *line-by-line*, audit kesesuaian spesifikasi, pengujian, dan persiapan sidang Tugas Akhir.

---

## Urutan Belajar yang Disarankan

### Fase A — Fondasi & Teknologi
1. [00 — Peta Pembelajaran](00-peta-pembelajaran.md)
2. [01 — Pengenalan Proyek](01-pengenalan-proyek.md)
3. [02 — Fondasi Pemrograman](02-fondasi-pemrograman.md)
4. [03 — Teknologi yang Digunakan](03-teknologi-yang-digunakan.md)

### Fase B & C — Arsitektur, Database & Alur Sistem
5. [04 — Arsitektur dan Struktur Proyek](04-arsitektur-dan-struktur-proyek.md)
6. [05 — Database dan Relasi](05-database-dan-relasi.md)
7. [06 — Alur Kerja Aplikasi](06-alur-kerja-aplikasi.md)
8. [07 — Backend dan Routing](07-backend-dan-routing.md)
9. [08 — Frontend dan Interaksi](08-frontend-dan-interaksi.md)

### Fase D — Audit & Pembahasan Fitur *End-to-End*
10. [09 — Audit Fitur Aplikasi](09-audit-fitur-aplikasi.md)
11. [fitur/index.md — Indeks Fitur](fitur/index.md):
    - [Autentikasi & Profil](fitur/authentication.md)
    - [Manajemen Lagu & Katalog](fitur/manajemen-lagu.md)
    - [Editor Lagu (Simple & Beat Editor)](fitur/editor-lagu.md)
    - [Timeline & Beat Grid](fitur/timeline-dan-beat.md)
    - [Chord, Pustaka Chord & Transpose](fitur/chord-dan-transpose.md)
    - [Audio Player & Auto-Scroll](fitur/audio-player.md)
    - [Text-to-Speech (Edge-TTS & Pelafalan)](fitur/text-to-speech.md)
    - [Fitur Lainnya (Panel Admin)](fitur/fitur-lainnya.md)

### Fase E, F & G — Ekosistem, Kualitas, Latihan & Referensi Sidang
12. [10 — Integrasi Library](10-integrasi-library.md)
13. [11 — Testing dan Debugging](11-testing-dan-debugging.md)
14. [12 — Deployment dan Server](12-deployment-dan-server.md)
15. [13 — Latihan Praktik](13-latihan-praktik.md)
16. [14 — Persiapan Sidang](14-persiapan-sidang.md)
17. [15 — Glosarium](15-glosarium.md)
18. [16 — Indeks File dan Function](16-indeks-file-dan-function.md)
19. [17 — Perbandingan Spesifikasi](17-perbandingan-spesifikasi.md)

---

## Navigasi Visual (HTML Standalone)

Buka [`index.html`](index.html) langsung di browser (tanpa memerlukan server PHP/Laravel) untuk melihat dashboard peta pembelajaran interaktif beserta checklist progres belajar.

## Laporan Audit & Pengujian Terkini

- [Laporan Audit Source Code](laporan/audit-source-code.md)
- [Daftar Perbaikan](laporan/daftar-perbaikan.md)
- [Hasil Pengujian](laporan/hasil-pengujian.md) — Status terakhir: **178 passed, 1 skipped** (Pest PHP), **29 passed, 0 failed** (Node JS test), Vite build sukses (`public/build/assets/app-BZFSfz-z.js`), dan uji *live* Chrome DevTools dengan `php artisan serve:all`.

> **Catatan Kredibilitas:** Source code aktual di repositori merupakan sumber kebenaran utama perilaku sistem. Tidak ada *credential* atau nilai rahasia `.env` yang disalin ke dokumentasi ini.
