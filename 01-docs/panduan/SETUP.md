# Panduan Setup & Perintah Penting ChordCue

Dokumen ini disesuaikan dengan kondisi repositori **ChordCue** saat ini (Laravel 12.69+, MySQL 8, Blade + Alpine.js, Tailwind CSS, Vite, `edge-tts` via `config/tts.php` dan `App\Jobs\GenerateChordAudio`).

> **Catatan migrasi dari prototipe lama (`test-tts` / `catatan.txt` / `configenv.txt`):**
> Proyek ini **tidak lagi memakai** `PYTHON_BIN`, `config/services.php`, `scripts/edge_tts_stream.py`, maupun `App\Jobs\GenerateChordAudioJob`. Seluruh sintesis TTS sekarang ditangani oleh **`App\Jobs\GenerateChordAudio`** menggunakan pustaka PHP native **`afaya/edge-tts`** (`andresayac/edge-tts-php`, driver bawaan `TTS_DRIVER=php`) di [config/tts.php](../../config/tts.php), sehingga **tidak memerlukan instalasi Python maupun `pip install edge-tts`**. Mode fallback CLI Python (`TTS_DRIVER=python` + `TTS_COMMAND`) tetap disediakan di `config/tts.php` hanya untuk kebutuhan rollback darurat.

---

## 1. Tech Stack

- **Backend & Database:** Laravel 12 (`php ^8.2`), MySQL 8
- **Autentikasi & UI:** Laravel Breeze (`blade` + Alpine.js), Tailwind CSS, Vite
- **Pengujian:** Pest PHP v3 & Node test runner (`tests/js/*.test.mjs`)
- **Text-to-Speech (TTS):** Pustaka PHP native `afaya/edge-tts` (`andresayac/edge-tts-php`), dijalankan oleh `App\Jobs\GenerateChordAudio` (fallback opsional CLI Python via `TTS_DRIVER=python`)

---

## 2. Mengapa File `.env` dan `public/storage` Tidak Ada Setelah `git clone` / `git pull`?

Dalam [.gitignore](../../.gitignore), file `.env` dan symlink `/public/storage` sengaja dikecualikan agar kredensial lokal dan symlink OS tidak ikut ter-commit ke repositori. Sebagai gantinya, repositori menyediakan template [.env.example](../../.env.example).

---

## 3. Langkah Setup Awal (Setelah Clone / Pull Pertama Kali)

### 1. Duplikasi `.env` dari `.env.example`
```powershell
copy .env.example .env
```

### 2. Periksa Pengaturan Penting di `.env`
[.env.example](../../.env.example) sudah menyertakan variabel default utama ChordCue. Pastikan nilai berikut sesuai lingkungan lokal Anda:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=chordcue
DB_USERNAME=root
DB_PASSWORD=

# Bawaan .env.example & .env saat ini adalah 'database' (job TTS diproses background oleh worker).
# Ubah ke 'sync' hanya jika ingin eksekusi langsung tanpa worker.
QUEUE_CONNECTION=database

# Driver TTS bawaan: 'php' (afaya/edge-tts via Composer, tanpa Python)
# Ubah ke 'python' hanya jika ingin memakai fallback CLI Python edge-tts.
TTS_DRIVER=php
TTS_COMMAND="py -m edge_tts"
TTS_VOICE=id-ID-ArdiNeural
TTS_RATE=+0%
TTS_ENABLED=true
TTS_TRIES=3
TTS_TIMEOUT=60
TTS_JOB_TIMEOUT=90
TTS_DISK=public
TTS_DIRECTORY=chords/audio

# Pengaturan aplikasi ChordCue (lihat config/chordcue.php)
CHORDCUE_BACKING_TRACK_MAX_MB=15
CHORDCUE_CHORD_DIAGRAM_MAX_MB=2
CHORDCUE_CUE_MARGIN_MS=1000
CHORDCUE_PLAYER_POLL_INTERVAL_SECONDS=3
CHORDCUE_PLAYER_POLL_TIMEOUT_SECONDS=60

# Variabel opsional tambahan yang didukung config/chordcue.php & config/tts.php
# (tidak tercantum di .env.example, pakai nilai bawaan bila tidak diisi):
# CHORDCUE_SPEECH_SILENCE_DB=-40.0
# CHORDCUE_CHORD_CUE_TRIM_MS=0
# TTS_WSS_URL=
# TTS_SEC_MS_GEC_VERSION=
```

> **Catatan:** Pastikan ekstensi PHP `json` dan `openssl` aktif (keduanya aktif secara bawaan di XAMPP PHP 8.2+). Nilai `TTS_COMMAND` hanya dipakai apabila `TTS_DRIVER=python`.

### 3. Install Dependensi PHP & Generate App Key
```powershell
composer install
php artisan key:generate
```

### 4. Siapkan Database, Migration & Seeder
Pastikan **MySQL** (misalnya lewat XAMPP) sudah aktif dan database `chordcue` sudah dibuat, lalu jalankan:
```powershell
php artisan migrate --seed
```
*(Gunakan `php artisan migrate` jika hanya ingin membuat skema tanpa data awal.)*

**Akun bawaan hasil seeder** (`UserSeeder`, semua memakai password `password`):
- **Admin:** `admin@chordcue.test` (`song_limit: 100`)
- **User biasa:** `budi@chordcue.test` (`song_limit: 5`), dan beberapa akun dummy lain termasuk `tamu@chordcue.test` (`song_limit: 1`)

### 5. Buat Symlink Storage (Wajib untuk Audio, Diagram & Backing Track)
File audio TTS chord (`chords/audio/`), gambar diagram chord (`chords/diagrams/` dan fallback `diagrams/No_Image_Available.jpg`), serta backing track MP3 (`backing-tracks/`) disimpan di disk `public` (`storage/app/public/`). Jalankan perintah berikut agar dapat diakses oleh browser:
```powershell
php artisan storage:link
```

### 6. Uji `afaya/edge-tts` (Sudah Terpasang Otomatis via Composer)
Paket `afaya/edge-tts` otomatis terpasang saat menjalankan `composer install` pada langkah 3, sehingga tidak perlu instalasi Python. Untuk menguji koneksi dan suara langsung di terminal (hapus `tes-suara.mp3` setelah selesai):
```powershell
php vendor/bin/edge-tts synthesize --text "Halo, ini adalah tes suara." --voice id-ID-ArdiNeural -o tes-suara
```
*(Pilihan suara lain: `id-ID-GadisNeural`, `en-US-AriaNeural`, `en-US-GuyNeural`. Jika suatu saat ingin memakai fallback Python, set `TTS_DRIVER=python` di `.env` dan pasang `pip install edge-tts` / `py -m pip install edge-tts`.)*

### 7. Install Dependensi Frontend (Node / Vite)
```powershell
npm install
npm run build        # build aset produksi; gunakan "npm run dev" saat development
```
*(Di Windows PowerShell, jika `npm` diblokir ExecutionPolicy, gunakan `npm.cmd install` dan `npm.cmd run build`.)*

---

## 4. Menjalankan Aplikasi & Queue Worker

- Dengan pengaturan bawaan saat ini (`QUEUE_CONNECTION=database`), web server dan queue worker harus sama-sama berjalan agar job `GenerateChordAudio` diproses di latar belakang:
- *(Alternatif bila Anda mengubah `.env` ke `QUEUE_CONNECTION=sync`, cukup jalankan `php artisan serve` tanpa worker.)*

```powershell
# Opsi 1 (Rekomendasi ChordCue): web server + queue:listen sekaligus
# Membaca ulang .env terbaru & memakai tries/timeout dari config/tts.php
php artisan serve:all

# Opsi tambahan serve:all:
php artisan serve:all --host=0.0.0.0 --port=8080
php artisan serve:all --no-worker   # web server saja

# Opsi 2 (Composer dev script): serve + queue:listen (--tries=1) + npm run dev sekaligus
# Catatan: script composer.json memakai --tries=1; gunakan serve:all untuk memakai TTS_TRIES & TTS_JOB_TIMEOUT dari config/tts.php
composer dev

# Opsi 3 (Manual di terminal terpisah):
php artisan serve
php artisan queue:work --verbose
```

---

## 5. Perintah Audio, Pelafalan & Pemulihan Antrean

### Pembuatan Audio TTS & Pemulihan
```powershell
# Buat audio TTS untuk seluruh chord yang kolom chords.file_path-nya masih NULL
php artisan chords:generate-audio

# Buat ulang semua file audio (termasuk yang sudah ada)
php artisan chords:generate-audio --force

# Eksekusi langsung secara sinkron tanpa antrean/worker
php artisan chords:generate-audio --sync

# Eksekusi ulang antrean job yang gagal (dari tabel failed_jobs)
php artisan queue:retry all
```

### Penghitungan Ulang Teks Pelafalan (`config/pronunciation.php`)
```powershell
# Pratinjau perubahan teks pronunciation tanpa mengubah database (dry-run, juga bisa eksplisit via --dry-run)
php artisan chords:regenerate-pronunciation
php artisan chords:regenerate-pronunciation --dry-run

# Terapkan pembaruan pronunciation ke tabel chords (tanpa mengubah name/file_path)
php artisan chords:regenerate-pronunciation --apply
```

### Uji Manual Satu atau Banyak Chord via Tinker
Untuk mengantrekan atau menjalankan ulang pembuatan audio lewat `php artisan tinker`:
```php
// 1 chord berdasarkan ID (mengikuti QUEUE_CONNECTION)
App\Jobs\GenerateChordAudio::dispatch(1);

// 1 chord dipaksa eksekusi langsung secara sinkron (force = true)
App\Jobs\GenerateChordAudio::dispatchSync(1, true);

// Banyak chord sekaligus berdasarkan nama chord di tabel `chords`
App\Models\Chord::whereIn('name', ['A', 'Am', 'C7', 'Cmaj7'])
    ->pluck('id')
    ->each(fn ($id) => App\Jobs\GenerateChordAudio::dispatch($id));
```

---

## 6. Pengujian Otomatis

```powershell
# Seluruh test suite Laravel (Pest)
php artisan test

# Unit test modul JS (auto-scroll, beat grid, timing & sync audio)
node --test tests/js/auto-scroll.test.mjs tests/js/beat-grid.test.mjs tests/js/timing.test.mjs
```
