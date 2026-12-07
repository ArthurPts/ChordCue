# 03 — Teknologi yang Digunakan

## Tujuan Pembelajaran

Setelah mempelajari bab ini, kamu mampu:

- Mengidentifikasi seluruh bahasa, framework, library, dan tool pembantu yang **benar-benar terpakai** di ChordCue beserta bukti filenya.
- Membedakan fungsi Composer (`vendor/`), NPM (`node_modules/`), dan Vite (`public/build/`).
- Menjelaskan perbedaan mendasar antara sintesis suara **Edge-TTS di backend** dan pemutaran suara **Web Audio API di frontend**.

## Prasyarat

- Sudah membaca [01 — Pengenalan Proyek](01-pengenalan-proyek.md) dan [02 — Fondasi Pemrograman](02-fondasi-pemrograman.md).

---

## 1. Pengenalan Konsep: Ekosistem Teknologi Full-Stack

> **Analogi Bengkel Musik:**
> Untuk membangun studio musik, kamu tidak membuat sendiri kabel listrik, mixer, atau kayu gitarnya. Kamu memakai framework (**Laravel**) sebagai rangka studio, **Blade & Tailwind** sebagai tata ruang dan cat ruangan, **Alpine.js** sebagai sakelar lampu/tombol meja kontrol, **Vite** sebagai pengemas alat agar siap pakai, **MySQL** sebagai lemari arsip, serta **edge-tts & Web Audio API** sebagai penyiar dan pemutar suaranya.

---

## 2. Daftar Lengkap Teknologi Aktual di ChordCue

Seluruh daftar di bawah diverifikasi langsung dari `composer.json`, `package.json`, `config/*.php`, `resources/`, `app/`, dan `tests/`:

| Lapisan | Teknologi & Versi / Syarat | Bukti File di Proyek | Peran di ChordCue |
|---|---|---|---|
| **Bahasa Backend** | PHP `^8.2` | `composer.json` (L12) | Bahasa utama yang menjalankan Laravel di server |
| **Framework Backend** | Laravel Framework `^12.0` (teruji v12.69.1) | `composer.json` (L14) | Routing, MVC, ORM Eloquent, Auth, Queue, Storage, Validasi |
| **Starter Autentikasi** | Laravel Breeze `^2.4` (stack Blade + Alpine) | `composer.json` (L19), `routes/auth.php` | Register, Login, Lupa/Reset Password, Update Profil |
| **Database Utama** | MySQL 8 (dev/prod), SQLite in-memory (test Pest) | `.env.example` (L23), `phpunit.xml` | Menyimpan 10 tabel domain + tabel `sessions`, `cache`, `jobs` |
| **Template Engine** | Laravel Blade | `resources/views/**/*.blade.php` | Merender HTML di server menggunakan komponen `<x-...>` dan `@directive` |
| **Interaktivitas UI** | Alpine.js `^3.4.2` | `package.json` (L12), `resources/js/app.js` | State reaktif ringan (`x-data`, `@click`, `x-show`, *drag-and-drop*) |
| **CSS & Design System** | Tailwind CSS `^3.1.0` + `@tailwindcss/forms` | `package.json` (L10, L18), `tailwind.config.js`, `resources/css/tokens.css` | Styling utility yang dikunci ke palet gelap "Stage & Tape Deck" |
| **Asset Bundler** | Vite `^7.0.7` + `laravel-vite-plugin` `^2.0.0` | `package.json` (L16, L19), `vite.config.js` | Menggabungkan `app.css` & `app.js` menjadi aset siap browser di `public/build/` |
| **HTTP Client JS** | `fetch()` bawaan browser + Axios `^1.11.0` | `resources/js/alpine/player.js`, `editor-shared.js`, `bootstrap.js` | Seluruh AJAX Player/Editor memakai `fetch()`; Axios disiapkan di `bootstrap.js` dengan header `XMLHttpRequest` |
| **Mesin Audio Browser** | Web Audio API (`AudioContext`, `GainNode`, `OscillatorNode`) | `resources/js/audio/audio-engine.js` | Menjadwalkan metronom sintetis, audio chord, dan *backing track* dengan presisi hardware audio |
| **Text-to-Speech (TTS)** | `afaya/edge-tts` `^1.9` (PHP native, fallback opsional Python CLI) | `composer.json` (L13), `app/Jobs/GenerateChordAudio.php`, `config/tts.php` | Mengubah teks pelafalan Bahasa Indonesia (mis. `"Fis minor"`) menjadi file MP3 |
| **Testing** | Pest PHP `^3.8` + Node.js `node:test` | `composer.json` (L25), `tests/Feature/`, `tests/Unit/`, `tests/js/*.test.mjs` | Menguji route/DB/service PHP (187 lulus, 1 skipped) dan timing/scroll JS (31 lulus) |

> **Penting untuk Sidang:** ChordCue **TIDAK** memakai `window.speechSynthesis` / `SpeechSynthesisUtterance` bawaan browser. Mengapa? Karena suara bawaan browser tidak memberi file audio yang bisa diukur akhir ucapannya (*RMS speech-end detection*) dan waktunya tidak bisa dijadwalkan presisi ke `AudioContext.currentTime`. Sebagai gantinya, audio TTS dibuat di server oleh `edge-tts` menjadi file `.mp3`, lalu diunduh dan dijadwalkan di browser oleh Web Audio API.

---

## 3. Bedah File Konfigurasi Dependency (`composer.json` & `package.json`)

**File:** `composer.json`  
**Lokasi:** Baris 11–27 & 40–56

```json
    "require": {
        "php": "^8.2",
        "afaya/edge-tts": "^1.9",
        "laravel/framework": "^12.0",
        "laravel/tinker": "^2.10.1"
    },
    "require-dev": {
        "fakerphp/faker": "^1.23",
        "laravel/breeze": "^2.4",
        "laravel/pail": "^1.2.2",
        "laravel/pint": "^1.24",
        "laravel/sail": "^1.41",
        "mockery/mockery": "^1.6",
        "nunomaduro/collision": "^8.6",
        "pestphp/pest": "^3.8",
        "pestphp/pest-plugin-laravel": "^3.2"
    },
```

**Penjelasan Baris demi Baris:**
- `require` (L11–16): Paket yang **wajib** ada saat aplikasi berjalan di produksi (`php`, `afaya/edge-tts` untuk sintesis audio chord, `laravel/framework`, `laravel/tinker` untuk REPL command-line).
- `require-dev` (L17–27): Paket khusus **pengembangan & pengujian** (tidak wajib di produksi jika install `--no-dev`), termasuk `laravel/breeze` dan `pestphp/pest`.
- `scripts` (L40–56): Shortcut perintah, misalnya `composer test` menjalankan `config:clear` lalu `php artisan test`, dan `composer dev` menjalankan server + queue + Vite serentak.

**File:** `vite.config.js`  
**Lokasi:** Baris 1–11

```js
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
});
```

**Penjelasan:** Vite hanya memproses **dua pintu masuk** (*entry point*): `resources/css/app.css` dan `resources/js/app.js` (yang meng-import semua file Alpine, `MesinAudio`, dan `PengendaliGulirOtomatis`). Saat menjalankan `npm.cmd run build`, hasilnya ditaruh di `public/build/` dan dicatat di `public/build/manifest.json` agar tag `@vite(...)` di Blade otomatis memuat nama file ber-hash terbaru.

---

## 4. Simulasi Nyata: Dari Kode Sumber JS Hingga Dibaca Browser

1. Kamu mengedit logika penjadwalan di `resources/js/audio/audio-engine.js`.
2. Browser **tidak** membaca langsung `resources/js/audio/audio-engine.js`, karena file itu memakai syntax `export` / `import` ES module yang di-bundle oleh Vite.
3. Ketika kamu menjalankan `npm.cmd run build`, Vite menyatukan `app.js` + `player.js` + `audio-engine.js` + `auto-scroll.js` menjadi satu bundle (misal `public/build/assets/app-BSLrK9rB.js`).
4. Blade `layouts/app.blade.php` memanggil `@vite(['resources/css/app.css', 'resources/js/app.js'])`, lalu Laravel membaca `public/build/manifest.json` dan menyisipkan tag `<script type="module" src=".../app-BSLrK9rB.js"></script>` ke browser.

---

## 5. Error & Debugging Lingkungan Teknologi

| Gejala | Penyebab | Perbaikan |
|---|---|---|
| Browser error `Vite manifest not found at: public/build/manifest.json` | Belum pernah menjalankan `npm run build` dan `npm run dev` tidak aktif | Jalankan `npm.cmd run build` di root proyek. |
| PowerShell menolak `npm run build` dengan error `PSSecurityException` | ExecutionPolicy Windows memblokir `npm.ps1` | Jalankan memakai **`npm.cmd run build`** atau **`npm.cmd run dev`**. |
| `Class ... not found` saat menjalankan perintah PHP | Dependency Composer belum terpasang / autoload usang | Jalankan `composer install` atau `composer dump-autoload`. |

---

## 6. Latihan & Kuis

### Latihan
1. Buka `package.json` dan sebutkan seluruh package yang ada di `devDependencies`.
2. Buka `resources/js/app.js` dan periksa 3 komponen Alpine apa saja yang didaftarkan melalui `Alpine.data(...)`.

### Kuis
1. Apa perbedaan antara `vendor/` (Composer) dan `node_modules/` (NPM)?
2. Mengapa perubahan di `resources/js/audio/audio-engine.js` tidak langsung terlihat di `php artisan serve:all` jika tidak menjalankan `npm.cmd run dev` atau `npm.cmd run build`?

#### Kunci Jawaban
- **Latihan 1:** `@tailwindcss/forms`, `@tailwindcss/vite`, `alpinejs`, `autoprefixer`, `axios`, `concurrently`, `laravel-vite-plugin`, `postcss`, `tailwindcss`, `vite`.
- **Latihan 2:** `playerChordSheet`, `editorSimple`, dan `editorBeat` (`resources/js/app.js` baris 10–12).
- **Kuis 1:** `vendor/` berisi library PHP hasil `composer.json` (berjalan di server); `node_modules/` berisi library/alat build JavaScript hasil `package.json` (untuk compile CSS/JS ke `public/build/`).
- **Kuis 2:** Karena tanpa Vite dev server aktif (`public/hot`), `@vite(...)` memuat bundle statis terakhir dari `public/build/` hasil `npm run build`.

---

## Rangkuman & Checklist

- ChordCue berdiri di atas PHP 8.2+, Laravel 12, MySQL 8, Blade, Alpine.js, Tailwind CSS, Vite 7, Web Audio API, dan `afaya/edge-tts` (PHP native).
- Pemisahan sintesis TTS (server `.mp3`) dan pemutaran audio (browser Web Audio API) menjadi kunci presisi penjadwalan ChordCue.
- **Lanjut ke:** [04 — Arsitektur dan Struktur Proyek](04-arsitektur-dan-struktur-proyek.md).

- [ ] Saya mengetahui seluruh teknologi aktual ChordCue beserta file pembuktiannya.
- [ ] Saya mengerti peran `composer.json`, `package.json`, dan `vite.config.js`.
- [ ] Saya dapat menjelaskan mengapa `edge-tts` dijalankan di backend sementara audio diputar lewat Web Audio API.
