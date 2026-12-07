# 15 — Glosarium Istilah ChordCue

Kamus ringkas istilah pemrograman, framework Laravel, audio web, dan teori musik yang muncul di repositori ChordCue.

---

## A. Istilah Web, PHP & Laravel

| Istilah | Arti & Konteks di ChordCue |
|---|---|
| **AJAX / Fetch** | Teknik browser mengirim request ke server di belakang layar tanpa memuat ulang halaman HTML. Dipakai oleh `player.js` (`fetch`) dan `editor-shared.js` (`kirimPermintaanJson`). |
| **Accessor (Eloquent)** | Properti virtual pada Model yang dihitung lewat method `getNamaAttribute()`. Contoh: `$chord->audio_url` di `Chord.php` L47. |
| **Artisan** | Antarmuka baris perintah (CLI) bawaan Laravel, termasuk perintah khusus ChordCue seperti `php artisan serve:all` dan `chords:generate-audio`. |
| **Blade** | Mesin template HTML milik Laravel (`.blade.php`) yang mendukung layout (`<x-app-layout>`), komponen (`<x-pagination>`), dan konversi array PHP ke JS (`@js(...)`). |
| **CSRF Token** | Token pengaman (`X-CSRF-TOKEN`) agar request `POST/PATCH/DELETE` hanya diterima jika berasal dari halaman aplikasi yang sah. |
| **Dependency Injection** | Cara Laravel otomatis menyuntikkan objek yang dibutuhkan ke constructor/method Controller (mis. `ChordTransposer` di `SongTimelineController`). |
| **Eloquent ORM** | Lapisan Laravel yang memetakan tabel MySQL ke class PHP (`Song`, `Chord`, `User`) beserta relasi `hasMany`, `belongsTo`, dan `belongsToMany`. |
| **Mass Assignment (`$fillable`)** | Daftar kolom aman yang boleh diisi sekaligus lewat `Model::create([...])` atau `->update([...])`. |
| **Middleware** | Lapisan penyaring request sebelum masuk ke Controller, seperti `auth` dan `admin` (`EnsureUserIsAdmin`). |
| **Migration** | Berkas PHP di `database/migrations/` untuk membuat skema tabel secara terstruktur dan dapat diulang di mesin lain. |
| **Policy** | Class aturan otorisasi hak akses terhadap satu model spesifik (`App\Policies\SongPolicy`). |
| **Queue & Worker** | Antrean tugas di tabel `jobs` (`QUEUE_CONNECTION=database`) yang dikerjakan di latar belakang oleh proses worker (`serve:all` / `queue:work`). |
| **Route-Model Binding** | Fitur Laravel yang otomatis mengambil model `Song` dari database berdasarkan angka `{lagu}` di URL `/songs/{lagu}`. |
| **Storage Symlink** | Tautan pintas `public/storage` → `storage/app/public/` (dibuat lewat `php artisan storage:link`) agar berkas MP3 & diagram dapat diakses browser. |
| **Transaction (`DB::transaction`) & `lockForUpdate()`** | Mekanisme database yang menjalankan beberapa query secara atomik sekaligus mengunci baris induk (`songs`) agar tidak terjadi tabrakan paralel (*race condition*). |

---

## B. Istilah Frontend & Web Audio API

| Istilah | Arti & Konteks di ChordCue |
|---|---|
| **Alpine.js** | Library JavaScript deklaratif (`x-data`, `@click`, `x-show`) untuk mengelola state UI di Blade (`playerChordSheet`, `editorSimple`, `editorBeat`). |
| **AudioBuffer & ArrayBuffer** | `ArrayBuffer` adalah data biner mentah hasil unduhan `fetch()`; setelah didekode oleh `decodeAudioData()`, ia menjadi `AudioBuffer` yang siap diputar di Web Audio API. |
| **AudioContext.currentTime** | Jam internal perangkat keras audio berpresisi sub-milidetik yang menjadi patokan seluruh penjadwalan di `MesinAudio`. |
| **Autoplay Policy** | Aturan browser modern yang melarang suara berbunyi sebelum ada interaksi klik pengguna; itulah sebabnya `AudioContext` diaktifkan/di-*resume* saat tombol **Putar** diklik. |
| **Clock Drift** | Pergeseran ketepatan waktu yang terjadi bila mengandalkan `setTimeout`/`setInterval` biasa; dihindari dengan menjadwalkan `source.start(time)`. |
| **Design Token** | Variabel warna, ukuran font, spasi, dan sudut di `resources/css/tokens.css` & `01-docs/design-system/tokens.json` yang dipetakan ke `tailwind.config.js`. |
| **GainNode** | Pengatur volume jalur audio pada Web Audio API; ChordCue memakai `gainUtama`, `gainMetronom`, `gainSuaraChord`, dan `gainBackingTrack` agar tiap track bisa di-mute terpisah. |
| **requestAnimationFrame (rAF)** | API browser yang memanggil fungsi di setiap frame layar (~60fps) untuk memperbarui sorotan chord dan *auto-scroll*. |
| **RMS Speech-End Detection** | Pemindaian amplitudo efektif (*Root Mean Square*) per 10 ms dari belakang file MP3 untuk memotong hening akhir TTS sebelum menjadwalkan aba-aba (`ukurAkhirUcapan()`). |
| **Vite** | *Asset bundler* yang mengompilasi CSS Tailwind dan modul JS ES menjadi berkas produksi di `public/build/`. |

---

## C. Istilah Musik & Domain ChordCue

| Istilah | Arti & Konteks di ChordCue |
|---|---|
| **Aksidental** | Tanda penubah nada: kres/`#` (naik setengah langkah) dan mol/`b` (turun setengah langkah). |
| **Backing Track & Offset** | Audio MP3 pengiring lagu (`backing_track_path`) beserta detik jeda dari awal file hingga Beat 1 lagu (`backing_track_offset`). |
| **BPM & Time Signature** | Tempo ketukan per menit (`40..240` BPM) dan tanda birama (`4/4`, `3/4`, `2/4`, `6/8`) yang menentukan jumlah ketukan per bar (`time_signature_numerator`). |
| **Count-in** | Hitungan metronom selama 1 birama (`B` ketukan) tepat sebelum Beat 1 lagu dimulai. |
| **Cue Margin ($M_{\text{cue}}$)** | Jeda pengaman (bawaan `1000` ms / 1,0 detik via `CHORDCUE_CUE_MARGIN_MS`) antara berakhirnya ucapan nama chord TTS dan jatuhnya ketukan target chord. |
| **Persiapan Awal ($T_{\text{persiapan}}$)** | Kebutuhan waktu persiapan sebelum Beat 1 lagu ($\max(B, D_1 + M)$) agar aba-aba chord pertama tetap muat meski tempo lagu sangat cepat. |
| **Placement (`position` vs `start_beat`)** | Satu entri chord pada baris lirik: `position` menentukan letak di atas huruf (Simple Editor), `start_beat` menentukan ketukan global kapan chord diputar (Beat Editor). |
| **Semitone** | Satuan jarak nada terkecil dalam tangga nada kromatik 12 langkah yang dipakai oleh `ChordTransposer`. |
| **Slash Chord** | Chord dengan nada bass berbeda setelah tanda garis miring, misalnya `E/G#` (*E on Gis*) atau `G/Bb` (*G on Bes*). |

---

- [ ] Gunakan [16 — Indeks File dan Function](16-indeks-file-dan-function.md) untuk mencari lokasi kode dari istilah-istilah di atas.
