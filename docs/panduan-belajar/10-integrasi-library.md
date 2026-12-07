# 10 — Integrasi Library & Package Eksternal

## Tujuan Pembelajaran

Setelah mempelajari bab ini, kamu mampu:

- Menjelaskan peran setiap package utama yang terpasang di `composer.json` dan `package.json`.
- Mengetahui lokasi integrasinya di dalam kode ChordCue, alasan pemilihannya, alternatif yang ada, serta dampaknya jika package tersebut tidak tersedia.

## Prasyarat

- Memahami daftar stack pada [Bab 03 — Teknologi yang Digunakan](03-teknologi-yang-digunakan.md).

---

## 1. Package Backend (`composer.json`)

| Package | Fungsi & Cara Kerja Singkat | Lokasi Integrasi di ChordCue | Alternatif & Risiko Jika Hilang |
|---|---|---|---|
| **`laravel/framework` (`^12.0`)** | Menyediakan router, Eloquent ORM, Blade, Gate/Policy, Validation, Filesystem (`Storage`), Queue, Session, dan Symfony `Process`. | `bootstrap/app.php`, `routes/`, seluruh `app/` | *Alternatif:* Symfony, Slim, CodeIgniter.<br>*Risiko:* Seluruh aplikasi tidak dapat berjalan. |
| **`afaya/edge-tts` (`^1.9`)** | Pustaka PHP native (`andresayac/edge-tts-php`) untuk mengubah teks pelafalan chord menjadi biner audio MP3 via Microsoft Edge TTS WebSocket TLS (`ext-openssl` + `composer/ca-bundle`) tanpa Python maupun API key. | `app/Jobs/GenerateChordAudio.php` (`synthesizeViaPhpPackage()`), `config/tts.php` | *Alternatif:* Fallback `TTS_DRIVER=python` (`edge-tts` CLI), Google Cloud TTS, Azure Speech API.<br>*Risiko:* Generasi audio chord baru gagal (`failed_jobs`), namun chord lama tetap jalan dan fallback `python` tersedia. |
| **`laravel/breeze` (`^2.4`, dev)** | Scaffolding awal controller/request/view autentikasi (`LoginRequest`, `RegisteredUserController`, Blade auth). | `routes/auth.php`, `app/Http/Controllers/Auth/`, `resources/views/auth/` | *Alternatif:* Jetstream, Fortify, auth manual.<br>*Risiko:* Hanya dipakai saat instalasi scaffolding; kode auth sudah ada di proyek. |
| **`laravel/tinker` (`^2.10.1`)** | REPL interaktif PHP untuk menjalankan query Eloquent atau `GenerateChordAudio::dispatch()` dari terminal. | CLI `php artisan tinker` | *Alternatif:* Skrip PHP CLI manual.<br>*Risiko:* Web tetap jalan, tetapi debugging data/job via terminal berkurang kemudahannya. |
| **`pestphp/pest` (`^3.8`, dev) & `pest-plugin-laravel`** | Runner test ekspresif di atas PHPUnit untuk menjalankan `test('...', fn () => ...)`. | `tests/Pest.php`, `tests/Feature/`, `tests/Unit/` | *Alternatif:* PHPUnit murni.<br>*Risiko:* `php artisan test` tidak dapat dijalankan. |
| **`fakerphp/faker` (`^1.23`, dev) & `mockery/mockery` (`^1.6`, dev)** | Menghasilkan data acak untuk `UserFactory` dan objek mock saat pengujian unit. | `database/factories/UserFactory.php`, test suite | *Risiko:* Test & factory seeder acak gagal berjalan. |
| **`laravel/pail` & `laravel/pint` (dev)** | Pemantau log real-time (`pail`) dan pemformat gaya kode PHP (`pint`). | Alat bantu CLI pengembang | *Risiko:* Tidak memengaruhi runtime web. |

---

## 2. Package Frontend (`package.json`)

| Package | Fungsi & Cara Kerja Singkat | Lokasi Integrasi di ChordCue | Alternatif & Risiko Jika Hilang |
|---|---|---|---|
| **`alpinejs` (`^3.4.2`)** | Framework JS ringan (~15 KB) berbasis atribut HTML (`x-data`, `x-show`, `x-text`, `@click`) untuk reaktivitas UI tanpa *virtual DOM* berat. | `resources/js/app.js` (L3, L8–14), `alpine/*.js`, Blade modals | *Alternatif:* Vue, React, Svelte, Vanilla DOM manual.<br>*Risiko:* Seluruh kontrol Player, Editor drag-and-drop, dan modal UI berhenti bekerja. |
| **`tailwindcss` (`^3.1.0`), `@tailwindcss/forms` (`^0.5.2`), `postcss` & `autoprefixer`** | Memindai file `.blade.php` dan mengompilasi utility class berbasis `tailwind.config.js` + `tokens.css` via PostCSS ke satu file CSS. | `tailwind.config.js`, `postcss.config.js`, `resources/css/app.css` (L3–5) | *Alternatif:* Bootstrap, CSS manual.<br>*Risiko:* Tampilan halaman kehilangan styling tata letak dan warna. |
| **`vite` (`^7.0.7`) & `laravel-vite-plugin` (`^2.0.0`)** | Mengompilasi modul ES JS dan CSS menjadi bundle produksi di `public/build/` dan menyediakan HMR saat dev (`npm.cmd run dev`). | `vite.config.js`, `@vite(...)` di `layouts/app.blade.php` & `guest.blade.php` | *Alternatif:* Webpack / Laravel Mix.<br>*Risiko:* Asset tidak bisa dibuild dan tag `@vite` error jika manifest hilang. |
| **`axios` (`^1.11.0`)** | Client HTTP JS berbasis Promise; disiapkan secara global (`window.axios`) dengan header `X-Requested-With`. *(Catatan: AJAX Player & Editor memakai `fetch()` bawaan browser.)* | `resources/js/bootstrap.js` (L1–4) | *Alternatif:* `fetch()` API bawaan.<br>*Risiko:* Error import di `bootstrap.js` jika dihapus tanpa mengedit `bootstrap.js`. |
| **`concurrently` (`^9.0.1`)** | Menjalankan beberapa proses CLI sekaligus (`serve`, `queue:listen`, `npm run dev`) pada script `composer dev`. | `composer.json` (L51) | *Alternatif:* `php artisan serve:all` atau dua terminal terpisah.<br>*Risiko:* Hanya memengaruhi perintah `composer dev`. |

---

## 3. Integrasi Microsoft Edge TTS (`afaya/edge-tts` + Fallback Opsional Python CLI)

- **Fungsi:** Mengubah teks pelafalan chord Bahasa Indonesia menjadi berkas MP3 menggunakan suara neural Microsoft Edge (`id-ID-ArdiNeural`) tanpa biaya API key.
- **Lokasi integrasi:** `app/Jobs/GenerateChordAudio.php` memanggil `Afaya\EdgeTTS\Service\EdgeTTS` (`synthesize()` + `toRaw()` lalu disimpan lewat `Storage::disk()->put()`) saat `TTS_DRIVER=php` (bawaan), serta tetap menyediakan metode fallback `synthesizeViaPythonCli()` (memakai `Symfony\Component\Process\Process`) jika `TTS_DRIVER=python`.
- **Alternatif:** Azure Speech Services API, Google Cloud TTS, Amazon Polly, ElevenLabs, Coqui TTS (lokal offline), atau Web Speech API (`SpeechSynthesis`, kurang cocok untuk penjadwalan presisi per milidetik).
- **Risiko jika layanan Microsoft bermasalah atau internet mati:** Pembuatan audio chord baru/transpose gagal setelah 3 percobaan (`failed_jobs`), `chords.file_path` tetap `NULL`. Namun berkat kebijakan degradasi anggun di `MesinAudio` dan `player.js`, **pemutaran Player (metronom, sorotan chord, & *auto-scroll*) tetap berjalan** bahkan bila audio TTS masih `audio_ready = false` hingga polling timeout, maupun bila file MP3 chord atau *backing track* gagal dimuat/didekode; sementara jika terjadi perubahan endpoint Microsoft, tersedia override `TTS_WSS_URL`/`TTS_SEC_MS_GEC_VERSION` maupun fallback instan `TTS_DRIVER=python`.

---

## 4. API Browser Bawaan yang Digunakan (Tanpa Package Tambahan)

- **Web Audio API** (`AudioContext`, `GainNode`, `OscillatorNode`, `AudioBufferSourceNode`): Penjadwalan metronom, aba-aba chord, dan backing track (`audio-engine.js`).
- **Fetch API, HTML5 Drag-and-Drop (`draggable`, `dragstart`, `drop`), `requestAnimationFrame`, `localStorage`:** Seluruhnya fitur standar browser modern tanpa perlu install package eksternal tambahan.

---

## 5. Latihan & Kuis

### Latihan
1. Buka `resources/js/bootstrap.js` dan cek apakah `window.axios` masih dipanggil oleh `editor-shared.js` atau `player.js` (periksa dengan pencarian kata `axios`).
2. Periksa versi terpasang `afaya/edge-tts` di proyek dengan menjalankan `composer show afaya/edge-tts`.

### Kuis
1. Mengapa `alpinejs` dipilih di ChordCue dibanding React/Vue SPA penuh?
2. Apa yang tetap berjalan jika `composer dev` tidak dipakai dan `concurrently` error?

#### Kunci Jawaban
1. **Latihan 1:** Tidak ada pemanggilan `axios` di `editor-shared.js` maupun `player.js`; keduanya memakai `fetch()` bawaan browser. `axios` hanya diinisialisasi di `bootstrap.js`.
2. **Kuis 1:** Karena ChordCue memakai Laravel Blade (HTML dirender di server) dengan kebutuhan interaktivitas modular per halaman (Player, Editor, Modal), sehingga Alpine.js cukup ringan tanpa perlu membangun API terpisah dan *client-side routing*.
3. **Kuis 2:** Jalankan `php artisan serve:all` untuk backend + queue worker, serta `npm.cmd run dev` (atau `npm.cmd run build`) di terminal terpisah.

---

## Rangkuman & Checklist

- ChordCue menjaga jumlah dependency tetap ramping: memanfaatkan fitur bawaan Laravel 12, `afaya/edge-tts` (PHP native), Alpine.js, Tailwind/Vite, serta Web Audio API standar browser.

- [ ] Saya memahami fungsi tiap package di `composer.json` dan `package.json`.
- [ ] Saya tahu alternatif dan dampak jika `edge-tts`, `vite`, atau `alpinejs` bermasalah.
