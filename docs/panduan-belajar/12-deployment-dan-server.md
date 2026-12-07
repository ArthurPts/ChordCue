# 12 — Deployment dan Konfigurasi Server

## Tujuan Pembelajaran

Setelah mempelajari bab ini, kamu mampu:

- Menyiapkan aplikasi ChordCue dari kondisi baru *clone* hingga berjalan penuh (baik untuk pengembangan lokal maupun *production*).
- Memahami seluruh variabel lingkungan `.env` yang dipakai `config/tts.php`, `config/chordcue.php`, dan `config/queue.php` tanpa membocorkan data rahasia.
- Menjalankan web server, asset Vite, serta *queue worker* TTS secara benar agar fitur audio berjalan mulus.

## Prasyarat

- Memahami stack teknologi ([Bab 03](03-teknologi-yang-digunakan.md)) dan mekanisme TTS Queue ([fitur/text-to-speech.md](fitur/text-to-speech.md)).

---

## 1. Pengenalan Konsep: Perbedaan Lingkungan Development vs Production

> **Analogi Dapur Percobaan vs Restoran Buka Penuh:**
> Di laptop (*development*), kamu menyalakan `APP_DEBUG=true` agar pesan error terlihat rinci di layar, serta memakai `php artisan serve:all` dan `npm.cmd run dev`. Saat aplikasi pindah ke server publik (*production*), `APP_DEBUG` wajib dimatikan (`false`) agar struktur kode tidak bocor ke publik, aset CSS/JS dikompilasi statis dengan `npm.cmd run build`, dan web server (Nginx/Apache) + proses *worker* dijaga berjalan otomatis 24 jam (misalnya oleh **Supervisor**).

---

## 2. Anatomi Variabel `.env` yang Digunakan Aplikasi

*(Catatan keamanan: jangan pernah menyalin nilai `APP_KEY` atau password database produksi ke repositori Git atau dokumentasi.)*

| Grup | Variabel di `.env.example` | Nilai Bawaan / Contoh | Dibaca Oleh | Fungsi |
|---|---|---|---|---|
| **Aplikasi** | `APP_ENV`, `APP_DEBUG`, `APP_URL`, `APP_KEY` | `local`, `true`, `http://localhost` | `config/app.php` | Mode lingkungan, tampilkan error, URL dasar app, dan kunci enkripsi sesi |
| **Database** | `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | `mysql`, `127.0.0.1`, `3306`, `chordcue` | `config/database.php` | Koneksi ke MySQL 8 |
| **Session & Cache** | `SESSION_DRIVER`, `CACHE_STORE` | `database`, `database` | `config/session.php`, `cache.php` | Menyimpan sesi login dan cache ke tabel DB |
| **Queue** | `QUEUE_CONNECTION` | **`database`** *(atau `sync` jika tanpa worker)* | `config/queue.php` | Menentukan apakah job `GenerateChordAudio` masuk tabel `jobs` untuk worker atau dieksekusi langsung |
| **Edge-TTS** | `TTS_DRIVER`, `TTS_VOICE`, `TTS_RATE`, `TTS_ENABLED`, `TTS_TRIES`, `TTS_TIMEOUT`, `TTS_JOB_TIMEOUT`, `TTS_DISK`, `TTS_DIRECTORY` *(+ `TTS_COMMAND` khusus fallback `python`, serta opsional `TTS_WSS_URL` & `TTS_SEC_MS_GEC_VERSION`)* | `php`, `id-ID-ArdiNeural`, `+0%`, `true`, `3`, `60`, `90`, `public`, `chords/audio` | `config/tts.php` | Mengatur driver TTS (`php` = `afaya/edge-tts` bawaan, `python` = fallback CLI), suara, batas waktu proses, dan lokasi simpan MP3 |
| **ChordCue** | `CHORDCUE_BACKING_TRACK_MAX_MB`, `CHORDCUE_CHORD_DIAGRAM_MAX_MB`, `CHORDCUE_CUE_MARGIN_MS`, `CHORDCUE_PLAYER_POLL_INTERVAL_SECONDS`, `CHORDCUE_PLAYER_POLL_TIMEOUT_SECONDS` *(+ opsional `CHORDCUE_SPEECH_SILENCE_DB` & `CHORDCUE_CHORD_CUE_TRIM_MS`)* | `15`, `2`, `1000`, `3`, `60` *(opsional: `-40.0`, `0`)* | `config/chordcue.php` | Batas upload MP3/diagram, margin aba-aba chord (ms), kalibrasi akhir ucapan TTS, serta interval & timeout polling Player |

> **Catatan `TTS_DRIVER`:** Secara bawaan `TTS_DRIVER=php` memakai pustaka Composer `afaya/edge-tts` (hanya butuh ekstensi PHP `json` & `openssl`, tanpa Python). Variabel `TTS_COMMAND` hanya dipakai jika kamu secara eksplisit mengganti ke `TTS_DRIVER=python`.

---

## 3. Alur Menjalankan Aplikasi: Development → Production

### A. Setup Pertama Kali di Mesin Baru (Development Lokal)
*(Panduan lengkap perintah lokal juga tersedia di [01-docs/panduan/SETUP.md](../../01-docs/panduan/SETUP.md).)*

```powershell
# 1. Salin template .env dan isi konfigurasi DB + TTS
copy .env.example .env

# 2. Pasang dependency PHP & buat APP_KEY
composer install
php artisan key:generate

# 3. Pastikan MySQL menyala dan DB `chordcue` dibuat, lalu migrasi + seeder
php artisan migrate --seed

# 4. Hubungkan public/storage -> storage/app/public (WAJIB untuk MP3 & diagram!)
php artisan storage:link

# 5. Uji afaya/edge-tts (sudah otomatis terpasang lewat composer install!)
php vendor/bin/edge-tts synthesize --text "C mayor tujuh" --voice id-ID-ArdiNeural -o tes

# 6. Pasang dependency JS dan build aset Vite
npm.cmd install
npm.cmd run build

# 7. Jalankan web server + queue worker bersamaan
php artisan serve:all
```

### B. Checklist Menyiapkan Lingkungan Production
**BELUM TERVERIFIKASI** secara langsung pada server VPS/cloud sungguhan (proyek baru diuji di XAMPP/Windows lokal + SQLite test). Untuk deployment production di server Linux/VPS, langkah standar Laravel + ChordCue yang harus disiapkan adalah:

1. Set `.env` ke `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda.com`, `QUEUE_CONNECTION=database`, dan `TTS_DRIVER=php`.
2. Pastikan **PHP 8.2+**, ekstensi MySQL/mbstring/fileinfo/json/openssl, serta **MySQL 8** terpasang di server (tidak wajib Python karena memakai `afaya/edge-tts` PHP native).
3. Jalankan `composer install --no-dev --optimize-autoloader`, `npm run build`, `php artisan migrate --force`, dan `php artisan storage:link`.
4. Jalankan cache optimasi Laravel: `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`.
5. Jalankan `php artisan queue:work --tries=3 --timeout=90` secara persisten di background menggunakan manajer proses seperti **Supervisor** (jangan memakai `serve:all`, karena di production web dilayani oleh Nginx/Apache + PHP-FPM).
6. Pastikan folder `storage/` dan `bootstrap/cache/` dapat ditulisi oleh user web server (`www-data`), dan bila file audio ditaruh di object storage/CDN terpisah (mis. S3), aktifkan header **CORS** agar `fetch()` dari `MesinAudio` diizinkan browser.

---

## 4. Error & Debugging Server / Deployment

- **`storage/app/public` ada isinya tapi browser mendapat `404` saat membuka `/storage/chords/audio/...`:** Symlink `public/storage` belum ada atau rusak → jalankan `php artisan storage:link`.
- **Job TTS terus gagal setelah pindah ke Linux server:** Pastikan ekstensi `openssl` aktif dan server memiliki akses internet keluar ke `api.msedgeservices.com` (untuk `TTS_DRIVER=php`). Jika memakai fallback `TTS_DRIVER=python`, ubah `TTS_COMMAND` dari `"py -m edge_tts"` menjadi `"python3 -m edge_tts"` atau `edge-tts`.
- **Ubah `.env` tetapi `serve:all` tidak memakainya:** Jika memakai `config:cache`, jalankan `php artisan config:clear`; atau restart `php artisan serve:all` (`ServeAllCommand::buildCleanChildEnv()` menyegarkan `.env` untuk proses anak).

---

## 5. Latihan & Kuis

### Latihan
1. Buka `config/tts.php` L35 dan jelaskan bagaimana string `TTS_COMMAND="py -m edge_tts"` diubah menjadi array perintah `['py', '-m', 'edge_tts']`.
2. Buka `app/Console/Commands/ServeAllCommand.php` L39–47 dan temukan dari config mana nilai `--tries` dan `--timeout` diambil.

### Kuis
1. Mengapa di production tidak disarankan menggunakan `QUEUE_CONNECTION=sync` maupun `php artisan serve`?
2. Apa yang terjadi jika file `.env` tidak disiapkan setelah `git clone`?

#### Kunci Jawaban
1. **Latihan 1:** `preg_split('/\s+/', trim(...))` memecah string pada spasi, `array_filter` membuang elemen kosong, dan `array_values` merapikan indeks array.
2. **Latihan 2:** Dari `config('tts.tries', 3)` dan `config('tts.job_timeout', 90)`.
3. **Kuis 1:** `QUEUE_CONNECTION=sync` memblokir request web pengguna setiap kali `edge-tts` dipanggil (apalagi bila transpose banyak chord baru), sedangkan `php artisan serve` adalah server single-process PHP bawaan untuk development, bukan pengganti Nginx/Apache + PHP-FPM + Supervisor.
4. **Kuis 2:** Karena `.env` di-ignore oleh `.gitignore`, Laravel tidak memiliki `APP_KEY`, konfigurasi DB, maupun konfigurasi TTS hingga menyalin `.env.example` ke `.env`.

---

## Rangkuman & Checklist

- ChordCue mengandalkan `.env` untuk kredensial, `QUEUE_CONNECTION=database`, `TTS_*`, dan batas `CHORDCUE_*`.
- Operasional wajib mencakup `migrate`, `storage:link`, `vite build`, `edge-tts`, dan queue worker persisten.

- [ ] Saya memahami peran setiap variabel `.env` di `config/tts.php` dan `config/chordcue.php`.
- [ ] Saya mengerti langkah setup lokal maupun kebutuhan tambahan untuk production.
