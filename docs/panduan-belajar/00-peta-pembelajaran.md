# 00 — Peta Pembelajaran Source Code ChordCue

## Tujuan Pembelajaran

Setelah membaca peta ini, kamu mampu:

- Memilih jalur belajar yang sesuai dengan tingkat pemahamanmu saat ini (pemula mutlak, sudah paham dasar web, atau sedang bersiap untuk sidang tugas akhir).
- Menjelaskan hubungan antara fase fondasi, arsitektur, alur fitur *end-to-end*, bedah kode *line-by-line*, pengujian, dan persiapan sidang.
- Mengetahui file mana yang menjadi prasyarat sebelum melompat ke topik teknis yang lebih kompleks seperti Web Audio API dan Laravel Queue.

## Prasyarat

Tidak ada. Ini adalah titik masuk pertama sebelum kamu membuka bab lain di `docs/panduan-belajar/`. Kamu juga dapat membuka [index.html](index.html) langsung di browser untuk navigasi visual.

---

## Cara Menggunakan Panduan Ini

Panduan ini disusun dengan **pendekatan *hybrid***:

1. **Belajar dari nol (Fase A → G):** Mulai dari konsep web dasar hingga kamu mampu membaca kode aktual Laravel, Blade, Alpine.js, dan Web Audio API baris demi baris.
2. **Belajar per fitur (Fase D):** Menelusuri satu fitur penuh dari klik pengguna di browser → request HTTP → route → middleware/policy → controller → model/database → response → tampilan atau suara audio.
3. **Referensi cepat & sidang (Bab 14–17):** Dipakai saat kamu mencari lokasi file/function tertentu atau melatih diri menjawab pertanyaan dosen penguji.

> **Prinsip Kebenaran Dokumen:** Seluruh penjelasan di folder ini didasarkan pada **source code aktual** di repositori ChordCue. Perbedaan antara dokumen spesifikasi ([SPESIFIKASI_SISTEM_ChordCue.md](../../01-docs/spesifikasi/SPESIFIKASI_SISTEM_ChordCue.md)) dan kode aktual dicatat secara jujur di [09 — Audit Fitur Aplikasi](09-audit-fitur-aplikasi.md) dan [17 — Perbandingan Spesifikasi](17-perbandingan-spesifikasi.md).

---

## Peta Fase & Daftar Bab

```mermaid
flowchart TD
    A["Fase A: Fondasi (Bab 01–03)<br/>Tujuan proyek, dasar web/PHP/JS, stack"] --> B["Fase B: Gambaran Besar (Bab 04–05)<br/>Arsitektur MVC + Service + Job, 10 tabel DB"]
    B --> C["Fase C: Alur Eksekusi & Lapisan Kode (Bab 06–08)<br/>Request lifecycle, Route/Controller, Blade/Alpine/CSS"]
    C --> D["Fase D: Fitur End-to-End (Bab 09 & folder fitur/)<br/>Auth, Lagu, Editor, Beat Grid, Transpose, Player, TTS"]
    D --> E["Fase E & F: Ekosistem & Kualitas (Bab 10–12)<br/>Library eksternal, Pest & Node test, Debug, Deployment"]
    E --> F["Fase G: Praktik & Sidang (Bab 13–17)<br/>Latihan coding, simulasi dosen penguji, glosarium, indeks"]
```

| Fase | Bab / Modul | Fokus Utama | Prasyarat Minimal |
|---|---|---|---|
| **A. Fondasi** | [01 — Pengenalan Proyek](01-pengenalan-proyek.md) | Tujuan ChordCue, teknologi terbukti, struktur besar folder | — |
| **A. Fondasi** | [02 — Fondasi Pemrograman](02-fondasi-pemrograman.md) | Client-server, HTTP, variabel/function PHP & JS, `async/await`, DOM | Bab 01 |
| **A. Fondasi** | [03 — Teknologi yang Digunakan](03-teknologi-yang-digunakan.md) | PHP 8.2+, Laravel 12, Breeze, Alpine, Tailwind, Vite, `edge-tts` | Bab 02 |
| **B. Gambaran Besar** | [04 — Arsitektur dan Struktur Proyek](04-arsitektur-dan-struktur-proyek.md) | Pola MVC + Service + Job + Policy, struktur direktori aktual | Bab 01–03 |
| **B. Gambaran Besar** | [05 — Database dan Relasi](05-database-dan-relasi.md) | 10 tabel inti ChordCue + 7 tabel infrastruktur Laravel (12 file migrasi), ERD, Eloquent | Bab 04 |
| **C. Alur Eksekusi** | [06 — Alur Kerja Aplikasi](06-alur-kerja-aplikasi.md) | Perjalanan request dari browser ke DB dan audio player secara berurutan | Bab 04–05 |
| **C. Alur Eksekusi** | [07 — Backend dan Routing](07-backend-dan-routing.md) | `routes/web.php`, middleware `auth`/`admin`, `SongPolicy`, controller, service, job | Bab 05–06 |
| **C. Alur Eksekusi** | [08 — Frontend dan Interaksi](08-frontend-dan-interaksi.md) | Blade, Tailwind token (`tokens.css`), Alpine `x-data`, `fetch` JSON, Web Audio | Bab 06–07 |
| **D. Fitur End-to-End** | [09 — Audit Fitur Aplikasi](09-audit-fitur-aplikasi.md) | Ringkasan audit status fitur aktual terhadap spesifikasi | Bab 07–08 |
| **D. Fitur End-to-End** | [fitur/index.md](fitur/index.md) | Peta 8 modul fitur lengkap (*end-to-end*) | Bab 07–08 |
| **E. Library** | [10 — Integrasi Library](10-integrasi-library.md) | Laravel Framework, Breeze, Tailwind, Vite, Axios, `edge-tts`, Pest | Bab 03, 07, 08 |
| **F. Quality** | [11 — Testing dan Debugging](11-testing-dan-debugging.md) | Pest PHP, Node test, Chrome DevTools, `laravel.log`, artisan queue/TTS | Bab 07–08 |
| **F. Quality** | [12 — Deployment dan Server](12-deployment-dan-server.md) | `.env`, migrasi, `storage:link`, `vite build`, worker `queue:work`/`serve:all` | Bab 03, 11 |
| **G. Evaluasi** | [13 — Latihan Praktik](13-latihan-praktik.md) | Soal latihan bertingkat (Dasar → Tantangan) + pembahasan terpisah | Bab 05–11 |
| **G. Evaluasi** | [14 — Persiapan Sidang](14-persiapan-sidang.md) | Bank soal dosen penguji (Teori, Implementasi, Live Coding, Kritis) + kunci | Bab 01–12 |
| **Referensi** | [15 — Glosarium](15-glosarium.md) | Kamus istilah pemrograman, Laravel, web audio, dan musik di ChordCue | — |
| **Referensi** | [16 — Indeks File dan Function](16-indeks-file-dan-function.md) | Peta lokasi file, method, parameter, return type, dan hubungan kode | — |
| **Referensi** | [17 — Perbandingan Spesifikasi](17-perbandingan-spesifikasi.md) | Matriks status `IMPLEMENTED`, `DEVIATION`, `BUG`, dan `UNVERIFIED` | Bab 09 |
| **Laporan Audit** | [laporan/audit-source-code.md](laporan/audit-source-code.md), [daftar-perbaikan.md](laporan/daftar-perbaikan.md), [hasil-pengujian.md](laporan/hasil-pengujian.md) | Rekam jejak audit kode, perbaikan *low-risk*, dan hasil tes aktual | — |

---

## Rekomendasi Jalur Cepat (Berdasarkan Tujuan)

- **Jalur Pemula (Memahami kode dari nol):** Baca berurutan `01` → `02` → `03` → `04` → `05` → `06` → `07` → `08` → `fitur/*`.
- **Jalur Memahami Fitur Inti Player & TTS (Untuk Demo):** Baca `04` → `06` → [fitur/chord-dan-transpose.md](fitur/chord-dan-transpose.md) → [fitur/text-to-speech.md](fitur/text-to-speech.md) → [fitur/audio-player.md](fitur/audio-player.md).
- **Jalur Persiapan Sidang Skripsi:** Kuasai `05` (ERD & relasi), `06` (request lifecycle), `07` (policy & transaksi), semua file di `fitur/`, lalu kerjakan [13 — Latihan Praktik](13-latihan-praktik.md) dan [14 — Persiapan Sidang](14-persiapan-sidang.md).

---

## Checklist Kemajuan Belajar

- [ ] Saya sudah membuka `index.html` atau `README.md` untuk melihat peta bab.
- [ ] Saya mengetahui jalur belajar mana yang sesuai dengan kebutuhan saya saat ini.
- [ ] Saya siap membaca kode asli proyek secara bertahap mulai dari [01 — Pengenalan Proyek](01-pengenalan-proyek.md).
