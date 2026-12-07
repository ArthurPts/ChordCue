# 01 — Pengenalan Proyek ChordCue

## Tujuan Pembelajaran

Setelah menyelesaikan bab ini, kamu mampu:

- Menjelaskan masalah apa yang diselesaikan oleh aplikasi **ChordCue** dan siapa saja penggunanya.
- Menyebutkan daftar fitur utama ChordCue berdasarkan kode aktual yang benar-benar ada di repositori.
- Mengenali direktori penting proyek beserta fungsi besarnya agar tidak tersesat saat membuka editor kode.

## Prasyarat

- Tidak ada prasyarat teknis. Jika belum melihat urutan bab, lihat [00 — Peta Pembelajaran](00-peta-pembelajaran.md).

---

## 1. Pengenalan Konsep: Apa itu ChordCue?

Bayangkan kamu sedang berlatih bermain gitar sambil membaca lembaran lirik dan chord di meja. Masalahnya:
1. Saat jari sibuk berpindah posisi di fret gitar, mata harus bolak-balik melihat layar agar tidak ketinggalan perpindahan chord berikutnya.
2. Terkadang nada dasar lagu terlalu tinggi atau terlalu rendah untuk suaramu, sehingga kamu ingin menggeser seluruh chord (*transpose*) seketika tanpa menulis ulang kertas lirik.
3. Kadang kamu juga ingin berlatih mengikuti ketukan *metronom* atau audio pengiring (*backing track*) yang tepat waktu.

> **Analogi:** Bayangkan **ChordCue** seperti gabungan antara **buku lagu digital**, **pencatat posisi ketukan**, dan **asisten latihan musik**. Asisten ini memberi aba-aba suara (*"C mayor tujuh"*, *"Fis minor"*) **sesaat sebelum** kamu harus memindahkan jari, sembari menyorot chord di layar dan menggulirkan halaman secara otomatis.

Secara teknis, ChordCue adalah **aplikasi web full-stack berbasis Laravel 12** yang terbagi menjadi dua sisi kerja:

- **Sisi Server (Backend — PHP & MySQL):** Menyimpan lagu, lirik, chord, penempatan chord, akun pengguna, dan menghasilkan berkas suara MP3 untuk setiap chord melalui pustaka PHP native `afaya/edge-tts`.
- **Sisi Browser (Frontend — Blade, Alpine.js, Tailwind CSS, Web Audio API):** Menampilkan antarmuka penyusunan lagu (Simple Editor & Beat Editor) dan memutar metronom, suara aba-aba chord, serta *backing track* dengan ketepatan milidetik.

---

## 2. Siapa Pengguna Aplikasi Ini?

Berdasarkan `database/migrations/0001_01_01_000000_create_users_table.php` (baris 19), `app/Policies/SongPolicy.php` (baris 30–69), dan `app/Http/Middleware/EnsureUserIsAdmin.php` (baris 18–25), terdapat **tiga tingkat akses**:

| Peran | Penjelasan Teknis di Kode | Kemampuan Utama |
|---|---|---|
| **Guest (Tamu)** | `$pengguna === null` (belum login) | Melihat katalog lagu `public` (`/`), Pustaka Chord (`/chords`), membuka Player lagu publik (`/songs/{lagu}`), memakai fitur transpose sesi sementara, metronom, dan playback. |
| **User (Anggota)** | `users.role = 'user'` (login) | Semua kemampuan Guest, ditambah membuat lagu hingga batas `song_limit` (default `5`), mengedit lagu miliknya di Simple Editor & Beat Editor, mengunggah *backing track* MP3 dan mengatur *offset*, serta mengatur profil. |
| **Admin** | `users.role = 'admin'` | Semua kemampuan User **tanpa batas kuota lagu**, ditambah melihat/mengedit/menghapus lagu milik siapa pun (termasuk `private`), mengelola User (`/admin/users`), Artis (`/admin/artists`), Kategori (`/admin/categories`), dan CRUD Chord + diagram + audio TTS (`/chords`). |

---

## 3. Peta Lokasi Folder & File Inti

Berikut peta folder aktual yang ada di repositori ChordCue:

| Path di Repositori | Jenis Isi | Peran Utama |
|---|---|---|
| `routes/web.php` & `routes/auth.php` | Definisi Route | Memetakan alamat URL (mis. `/songs/{lagu}`) ke Controller atau fungsi penangan |
| `app/Http/Controllers/` | Controller | Menerima request HTTP, memeriksa izin, memvalidasi input, dan mengembalikan View/JSON |
| `app/Http/Middleware/EnsureUserIsAdmin.php` | Middleware | Penjaga pintu khusus rute admin (menolak selain admin dengan status `403`) |
| `app/Policies/SongPolicy.php` | Policy | Aturan siapa yang boleh melihat, mengedit, atau menghapus suatu `Song` |
| `app/Models/` | Model Eloquent | Representasi 9 tabel aplikasi (`User`, `Song`, `Artist`, `Category`, `SongSection`, `LyricLine`, `ChordPlacement`, `Chord`, `ChordDiagram`) |
| `app/Services/` | Service Algoritma | Logika musik (`ChordTransposer`, `BeatGridBuilder`, `PronunciationGenerator`) agar Controller tetap ringkas |
| `app/Jobs/GenerateChordAudio.php` | Queue Job | Tugas latar belakang memanggil `edge-tts` untuk membuat file MP3 chord |
| `app/Console/Commands/` | Artisan CLI | Perintah terminal (`serve:all`, `chords:generate-audio`, `chords:regenerate-pronunciation`) |
| `config/` | Konfigurasi | Pengaturan aplikasi (`chordcue.php`, `tts.php`, `pronunciation.php`, `queue.php`, `filesystems.php`) |
| `database/migrations/` & `database/seeders/` | Skema & Data Awal | Cetak biru 17 tabel database (10 inti + 7 infrastruktur Laravel dalam 12 file migrasi) dan pengisi data contoh |
| `resources/views/` | Blade Template | Cetak biru HTML di server (halaman publik, auth, editor, player, admin, komponen UI) |
| `resources/js/` | JavaScript & Web Audio | State interaktif (`alpine/*.js`), mesin audio (`audio/audio-engine.js`), auto-scroll (`player/auto-scroll.js`) |
| `resources/css/` & `tailwind.config.js` | Styling & Token Visual | Tema gelap "Stage & Tape Deck" (`tokens.css` dan aturan class Tailwind) |
| `tests/` | Pengujian Otomatis | Pest PHP (`tests/Feature/`, `tests/Unit/`) dan Node test (`tests/js/*.test.mjs`) |
| `01-docs/` | Dokumentasi Proyek | Spesifikasi sistem, skema SQL, desain sistem, panduan setup, arsip, dan naskah skripsi |

---

## 4. Diagram Gambaran Besar Sistem

```mermaid
flowchart LR
    GuestUser["Pengguna (Browser)"] -->|"HTTP GET / POST / PATCH / DELETE"| Laravel["Laravel 12 (routes/web.php)"]
    Laravel -->|"Query & Simpan"| MySQL[("MySQL 8 / SQLite test")]
    Laravel -->|"Render HTML + Data JSON"| BladeAlpine["Blade + Alpine.js"]
    BladeAlpine -->|"Jadwalkan Audio & Visual"| WebAudio["Web Audio API (audio-engine.js)"]
    Laravel -->|"Dispatch Job TTS"| Queue["Tabel jobs (QUEUE_CONNECTION=database)"]
    Queue -->|"Diproses queue:listen / queue:work"| EdgeTTS["PHP afaya/edge-tts (Edge TTS)"]
    EdgeTTS -->|"Simpan .mp3"| PublicStorage["storage/app/public/chords/audio/"]
    PublicStorage -->|"Diakses browser /storage/..."| WebAudio
```

---

## 5. Contoh Nyata Fitur yang Tersedia Saat Ini

Di database lokal proyek, jika kamu menjalankan seeder (`DatabaseSeeder`), aplikasi langsung terisi lagu contoh seperti **"Sempurna"** (`songs.id = 1`, `bpm = 80`, birama `4/4`) beserta 20 chord master dan 11 pengguna contoh (`UserSeeder`). Ketika kamu membuka `/songs/1`:

1. Server mengirimkan HTML halaman Player beserta daftar section dan baris lirik.
2. JavaScript meminta JSON `/songs/1/timeline?transpose=0`.
3. Browser mengunduh file MP3 chord (mis. `/storage/chords/audio/am.mp3`), lalu tombol **Putar** aktif dengan status `"Siap diputar"`.
4. Ketika tombol **Putar** ditekan, browser membunyikan hitungan mundur 1 birama (*count-in*), lalu menyebutkan nama chord **1 detik sebelum ketukan perpindahan chord** disertai sorotan visual dan *auto-scroll*.

---

## 6. Error & Debugging Awal yang Sering Ditemui Pemula

| Gejala | Kemungkinan Penyebab | Cara Memeriksa & Memperbaiki |
|---|---|---|
| Halaman error `No connection could be made` ke port `3306` | Layanan MySQL di XAMPP belum dinyalakan | Jalankan MySQL dari XAMPP Control Panel dan pastikan `DB_DATABASE=chordcue` di `.env` sudah dibuat. |
| Gambar diagram / audio MP3 return `404 Not Found` | *Symlink* `public/storage` belum dibuat | Jalankan `php artisan storage:link` di root proyek. |
| Saat transpose chord baru, Player macet di `"Menyiapkan audio chord (N)..."` | `QUEUE_CONNECTION=database` aktif tetapi *worker* tidak menyala | Jalankan `php artisan serve:all` (menyalakan web server + worker sekaligus), bukan hanya `php artisan serve`. |
| Perubahan kode JS di `resources/js/` tidak berubah di browser | Aset Vite belum di-build ulang | Jalankan `npm.cmd run dev` saat mengembangkan, atau `npm.cmd run build` sebelum mengakses tanpa Vite dev server. |

---

## 7. Latihan Praktik & Kuis

### Latihan Dasar (Tanpa Mengubah Kode)
1. Buka `routes/web.php` di editor dan cari 4 route yang dapat diakses oleh **Guest** (di luar blok `Route::middleware('auth')`).
2. Buka `app/Models/` dan tuliskan nama semua 9 file model yang ada di sana.
3. Buka `composer.json` baris 11–27, lalu catat versi `php`, `laravel/framework`, dan `pestphp/pest` yang diminta proyek ini.

### Kuis Pemahaman
1. **Pilihan Ganda:** File mana yang memanggil `afaya/edge-tts` untuk menghasilkan berkas audio MP3?
   - A. `resources/js/audio/audio-engine.js`
   - B. `app/Jobs/GenerateChordAudio.php`
   - C. `app/Services/ChordTransposer.php`
2. **Benar atau Salah:** Guest (pengunjung yang belum login) tetap bisa mengubah nilai *transpose* di halaman Player dan perubahan tersebut tersimpan permanen ke database.

#### Kunci Jawaban & Pembahasan
- **Latihan 1:** `GET /` (`home`), `GET /chords` (`chords.index`), `GET /songs/{lagu}/timeline` (`songs.timeline`), dan `GET /songs/{lagu}` (`songs.show`) berada di luar `middleware('auth')`.
- **Latihan 2:** `Artist.php`, `Category.php`, `Chord.php`, `ChordDiagram.php`, `ChordPlacement.php`, `LyricLine.php`, `Song.php`, `SongSection.php`, `User.php`.
- **Latihan 3:** `php: ^8.2`, `laravel/framework: ^12.0`, `pestphp/pest: ^3.8`.
- **Kuis 1:** **B** (`app/Jobs/GenerateChordAudio.php`). `audio-engine.js` hanya mengunduh dan memutar MP3 di browser.
- **Kuis 2:** **Salah.** Guest memang bisa mengubah transpose di halaman Player, tetapi sifatnya *read-only* untuk sesi browser saat itu saja (`SongTimelineController.php` tidak meng-update `chord_placements` lagu).

---

## Rangkuman & Checklist

- **Inti materi:** ChordCue memisahkan tanggung jawab dengan rapi: Laravel menyimpan dan memproses data lagu serta membuat MP3 TTS di background, sedangkan JavaScript/Web Audio API menjadwalkan bunyi secara presisi di browser.
- **File dipelajari:** `routes/web.php`, `app/Policies/SongPolicy.php`, `app/Http/Middleware/EnsureUserIsAdmin.php`, `composer.json`.
- **Langkah selanjutnya:** Lanjut ke [02 — Fondasi Pemrograman](02-fondasi-pemrograman.md) untuk memahami *syntax* PHP dan JavaScript yang sering muncul di kode proyek ini.

- [ ] Saya memahami tujuan aplikasi ChordCue dan pembagian 3 role penggunanya.
- [ ] Saya mengenali fungsi folder utama (`routes`, `app`, `database`, `resources`, `tests`).
- [ ] Saya mampu membedakan peran backend (server) dan frontend (browser) pada ChordCue.

### Glosarium Singkat Bab 01
- **Full-stack:** Aplikasi yang memiliki kode di sisi server (backend) sekaligus antarmuka interaktif di sisi pengguna (frontend).
- **Transpose:** Menggeser tinggi-rendah nada seluruh chord dalam lagu sejumlah langkah (*semitone*).
- **Backing Track:** Audio musik pengiring lagu (format MP3) yang dapat diputar bersama metronom dan aba-aba chord.
