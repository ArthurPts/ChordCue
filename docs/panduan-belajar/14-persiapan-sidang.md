# 14 — Persiapan Sidang dan Pengujian Source Code

## Tujuan Modul

Modul ini dirancang khusus untuk mempersiapkanmu menghadapi sesi tanya-jawab dan *live coding* bersama dosen penguji Tugas Akhir. Semua soal berakar langsung pada implementasi nyata di repositori **ChordCue**.

> **Petunjuk Penggunaan:** Baca dan jawab terlebih dahulu bagian **I. Daftar Soal Simulasi (Tanpa Jawaban)** secara lisan maupun di editor kode, lalu cocokkan penjelasanmu dengan bagian **II. Kunci Jawaban & Pembahasan Lengkap**.

---

## I. Daftar Soal Simulasi (Tanpa Jawaban)

### A. Pertanyaan Pemahaman Dasar
1. Apa peran Laravel di aplikasi ChordCue, dan bagian mana dari aplikasi yang **tidak** dikerjakan oleh Laravel?
2. Jelaskan perbedaan tugas antara `Model`, `View` (Blade), `Controller`, `Service`, dan `Job` pada repositori ini beserta contoh file nyatanya.
3. Bagaimana cara frontend (Alpine.js) berkomunikasi dengan backend (Laravel) tanpa me-reload seluruh halaman web?
4. Mengapa di proyek ini ada folder `database/migrations/` sekaligus `database/seeders/`?

### B. Pertanyaan Implementasi Fitur
5. Di file dan baris mana proses *transpose* chord dilakukan, dan mengapa mengubah transpose di Player tidak mengubah chord di database lagu?
6. Bagaimana sistem menyimpan posisi huruf dan waktu ketukan secara terpisah pada satu chord di tabel `chord_placements`?
7. Bagaimana teks pelafalan Bahasa Indonesia (mis. `"F#m7b5"` → `"Fis minor tujuh mol lima"`) terbentuk dan dikirimkan ke `edge-tts`?
8. Bagaimana sistem menjaga agar audio metronom, aba-aba chord, dan *backing track* tetap sinkron dan tidak mengalami *clock drift*?

### C. Pertanyaan Analisis Kode
9. Jelaskan apa yang dilakukan `Gate::authorize('view', $song)` pada `SongController::show()`, dan ke file mana ia merujuk.
10. Dari mana parameter `$semitones` pada `ChordTransposer::transpose($chordName, $semitones)` berasal dan bagaimana validasinya?
11. Mengapa method `fetchTimeline()` di `player.js` dan `play()` di `audio-engine.js` memakai kata kunci `async` dan `await`?
12. Apa dampak jika baris `Chord::where('name', $targetChordName)->first()` + pembuatan otomatis di `SongTimelineController::show()` dihapus?
13. Bagaimana `Chord::deleteWithFiles()` bekerja saat admin menghapus chord di Pustaka Chord?

### D. Soal Simulasi Pengujian Coding Langsung (*Live Coding*)
14. **[Live Coding 1 — Validasi & Batas Bisnis]:** Dosen meminta menambahkan aturan baru agar batas maksimal **transpose** di Player hanya `-6` sampai `+6` semitone (bukan `-11..+11`). Tunjukkan file backend & frontend mana yang harus diubah dan cara mengujinya.
15. **[Live Coding 2 — Aturan Pelafalan TTS]:** Dosen meminta mengubah pelafalan `'aug'` yang tampil di UI menjadi `'augmented'` (bukan `'aug'`), namun suara TTS tetap akurat tanpa memengaruhi chord yang tidak memiliki `'aug'`. Bagaimana langkahnya?
16. **[Live Coding 3 — Kondisi Null pada Player]:** Dosen bertanya: *"Apa yang terjadi di Player jika suatu lagu punya lirik dan chord di Simple Editor (`position != null`), tetapi belum ada satu pun yang diberi `start_beat` di Beat Editor?"* Tunjukkan logika kodenya dan ubah jika dosen meminta status khusus.
17. **[Live Coding 4 — Pelacakan Bug Preload]:** Dosen bertanya: *"Bagaimana jika satu berkas MP3 chord terhapus atau rusak di server sementara `audio_ready` bernilai `true` — apakah Player masih bisa memutar metronom dan backing track?"* Tunjukkan kode pembuktinya dan cara mengujinya via Node test.

### E. Pertanyaan Kritis & Kelemahan Sistem
18. Mengapa ChordCue memilih **server-side `edge-tts` + Web Audio API** daripada langsung memanggil `window.speechSynthesis` di browser?
19. Mengapa pada tabel `chord_placements` keunikan `(lyric_line_id, position)` dan `start_beat` per lagu dijaga oleh `DB::transaction` + `lockForUpdate()`, bukan oleh `UNIQUE KEY` SQL? Apa kelemahannya?
20. Apa saja kelemahan/keterbatasan nyata dalam implementasi ChordCue saat ini (jawab jujur sesuai source code)?

---

## II. Kunci Jawaban & Pembahasan Lengkap

### Pembahasan A — Pemahaman Dasar
1. **Peran Laravel vs Browser:** Laravel menangani routing HTTP, autentikasi sesi, otorisasi (`SongPolicy`), validasi input, transaksi database MySQL, pembuatan antrean job `edge-tts`, serta penyajian file storage publik. Hal yang **tidak** dikerjakan Laravel adalah penjadwalan bunyi presisi *real-time*, *decoding* AudioBuffer, metronom sintetis `OscillatorNode`, dan animasi gulir layar 60fps — semua ini dijalankan browser lewat JavaScript (`audio-engine.js`, `auto-scroll.js`).
2. **Contoh file nyata:**
   - **Model:** `app/Models/Song.php` (mewakili tabel `songs`, relasi & `deleteWithFiles()`).
   - **View (Blade):** `resources/views/songs/player.blade.php` (kerangka HTML Player).
   - **Controller:** `app/Http/Controllers/SongTimelineController.php` (terima request, panggil policy/service, balas JSON).
   - **Service:** `app/Services/ChordTransposer.php` (algoritma penggeser nada murni).
   - **Job:** `app/Jobs/GenerateChordAudio.php` (proses antrean latar belakang memanggil `edge-tts`).
3. **Komunikasi tanpa reload:** Menggunakan **Fetch API** (`fetch()`) di JavaScript (`player.js` L311 & `editor-shared.js` `requestJson()` L141) dengan header `Accept: application/json` dan `X-CSRF-TOKEN`. Controller mengembalikan `response()->json(...)`, lalu Alpine.js memperbarui DOM secara reaktif.
4. **`migrations/` vs `seeders/`:** `migrations/` mendefinisikan **struktur/skema** tabel (kolom, tipe, FK), sedangkan `seeders/` mengisi **data awal/contoh** ke tabel tersebut (`UserSeeder`, `ChordSeeder`, `ChordcueSeeder`, dll.).

### Pembahasan B — Implementasi Fitur
5. **Transpose:** Dilakukan di `app/Services/ChordTransposer.php` (`transpose()`, L90–113) dan dipanggil oleh `app/Http/Controllers/SongTimelineController.php` (L74 untuk `default_key` dan L102 untuk tiap placement). Tidak mengubah DB lagu karena `SongTimelineController` hanya membaca placement yang ada, menggeser string nama chord di memori, lalu mengembalikannya sebagai JSON respons; tidak ada `UPDATE` ke tabel `chord_placements`.
6. **Dua koordinat `chord_placements`:** Tabel memiliki dua kolom `nullable`: `position` (indeks karakter pada string lirik, mulai 0, diatur oleh Simple Editor) dan `start_beat` (ketukan global lagu, mulai 1, diatur oleh Beat Editor). Keduanya bisa diubah atau dilepas (`release()`) secara independen.
7. **Pelafalan → `edge-tts`:** `PronunciationGenerator::generate()` membaca kamus di `config/pronunciation.php` (L11–170) menggunakan regex root/bass dan *greedy longest-match* pada suffix, menyimpannya ke `chords.pronunciation`. Saat job `GenerateChordAudio::handle()` berjalan, `formatTextForTts()` menerapkan lapisan opsional `tts_respelling` (`aug -> augg`) sebelum mengeksekusi CLI `edge-tts` untuk menulis file MP3.
8. **Sinkronisasi & anti *clock drift*:** Di `audio-engine.js`, seluruh bunyi tidak dipicu langsung oleh `setTimeout()`, melainkan dijadwalkan di depan menggunakan jam perangkat keras Web Audio **`AudioContext.currentTime`** via `source.start(scheduleTime)` dan `osc.start(time)`. Durasi ucapan chord diukur presisi lewat `measureSpeechEnd()` (RMS 10ms, `-40 dBFS`), persiapan awal chord pertama dijamin oleh `adjustAnchorsForInitialPreparation()` ($T_{\text{persiapan}} = \max(B, D_1 + M)$), dan semua jalur dipisahkan dengan `GainNode` terpisah di bawah `masterGain`.

### Pembahasan C — Analisis Kode
9. **`Gate::authorize('view', $song)`** (`SongController.php` L32) memanggil method `view(?User $user, Song $song)` di `app/Policies/SongPolicy.php` (L30–43). Lagu `public` diizinkan untuk semua (termasuk guest); lagu `private` hanya diizinkan bila `$user->id === $song->user_id || $user->role === 'admin'`, atau mengembalikan HTTP `403`.
10. **Asal `$semitones`:** Dari query string `?transpose=N` pada `GET /songs/{song}/timeline`, divalidasi di `SongTimelineController.php` L44–49 menggunakan aturan `['nullable', 'integer', 'between:-11,11']` (default `0`).
11. **`async/await`:** `fetchTimeline()` menunggu balasan jaringan dari server (`await fetch(...)` dan `await response.json()`); `play()` menunggu `await this.audioContext.resume()` dan `await this.ensureBuffersDecoded()` yang mengonversi biner MP3 menjadi `AudioBuffer` secara asinkron tanpa membekukan UI browser.
12. **Jika pembuatan chord *on-demand* dihapus:** Ketika lagu ditranspose ke chord baru yang belum ada di tabel `chords`, backend tidak akan memiliki `audio_url` untuk chord hasil transpose tersebut sehingga aba-aba suara chordnya tidak akan pernah tersedia.
13. **`Chord::deleteWithFiles()`** (`app/Models/Chord.php` L86–103): Pertama mengecek `$this->placements()->exists()` — jika masih dipakai lagu, ia melempar `DomainException` agar chord tidak terhapus. Jika aman, ia menghapus setiap `ChordDiagram` via `deleteWithFiles()` (melewatkan placeholder default `No_Image_Available.jpg`), menghapus file MP3 di disk `tts.disk`, lalu menghapus baris record `Chord`.

### Pembahasan D — Solusi Live Coding (8 Komponen Lengkap)

#### Soal 14 — Batas Transpose `-6` sampai `+6`
1. **Pertanyaan dosen:** Ubah batas transpose menjadi `-6` s/d `+6`.
2. **File yang dibuka:** `app/Http/Controllers/SongTimelineController.php`, `resources/js/alpine/player.js`, `resources/views/songs/player.blade.php`, `tests/Feature/TimelineTest.php`.
3. **Lokasi function:** `SongTimelineController::show()` (L44–49) dan `chordsheetPlayer::setTranspose()` (`player.js` L540–548).
4. **Konsep:** Sinkronisasi validasi client-side (UI/clamping) dan server-side (Laravel Validation).
5. **Petunjuk:** Di server ubah `between:-11,11` menjadi `between:-6,6` dan perbarui pesan error-nya. Di JS ubah `Math.min(11, Math.max(-11, ...))` menjadi `6` dan `-6`. Di Blade cek tombol disable `:disabled="isPlaying || currentTranspose <= -6"` / `>= 6`.
6. **Solusi:** Ubah batas `11` → `6` di ketiga tempat tersebut serta sesuaikan assertion `tests/Feature/TimelineTest.php`.
7. **Langkah:** Edit validasi backend → edit clamping `player.js` & kondisi tombol di `player.blade.php` → jalankan `npm.cmd run build` → uji nilai `+7` mengembalikan status `422`.
8. **Cara menguji:** `php artisan test tests/Feature/TimelineTest.php` dan coba tekan tombol `+1` di Chrome hingga berhenti di `+6 semitone`.

#### Soal 15 — Ubah Pelafalan `'aug'` di `config/pronunciation.php`
1. **Pertanyaan dosen:** Ubah teks tersimpan untuk simbol `'aug'` menjadi `'augmented'`.
2. **File:** `config/pronunciation.php`, `app/Services/PronunciationGenerator.php`.
3. **Lokasi:** `'symbols'` di `config/pronunciation.php` baris 89 (`'aug' => 'aug'`).
4. **Konsep:** *Data-driven configuration* (aturan dipisah dari logika PHP) & perintah artisan regenerasi.
5. **Petunjuk:** Tidak perlu mengedit `PronunciationGenerator.php` atau `GenerateChordAudio.php`.
6. **Solusi:** Ubah `'aug' => 'aug'` (L89) menjadi `'aug' => 'augmented'`, serta sesuaikan `tts_respelling` jika diinginkan.
7. **Langkah:** Edit `config/pronunciation.php` → jalankan `php artisan chords:regenerate-pronunciation` (*dry-run* untuk pratinjau) → jalankan `--apply` → jalankan `php artisan chords:generate-audio --force`.
8. **Cara menguji:** Jalankan `php artisan test tests/Unit/PronunciationGeneratorTest.php` (sesuaikan ekspektasi test jika rule berubah).

#### Soal 16 — Lagu dengan `position != null` tetapi `start_beat === null` Semua
1. **Pertanyaan dosen:** Apa perilaku Player saat lagu hanya diisi di Simple Editor tanpa Beat Editor?
2. **File:** `app/Http/Controllers/SongTimelineController.php`, `resources/js/alpine/player.js`, `resources/js/audio/audio-engine.js`.
3. **Lokasi:** `SongTimelineController.php` L60 & L138; `player.js` `hasCompletePlacements` L177–193; `audio-engine.js` `play()` L758–779.
4. **Konsep:** Pemisahan tampilan visual chord vs penjadwalan audio beat.
5. **Petunjuk:** Cek definisi `hasCompletePlacements` di `player.js` (memeriksa apakah ada placement yang `position !== null && start_beat !== null`).
6. **Solusi / Perilaku Aktual:** Chord tetap tampil di atas lirik, `hasCompletePlacements` bernilai `false`, `audioReady` dari server `true`, tombol Putar tetap aktif dalam mode **metronom kontinyu** (tanpa aba-aba TTS chord). Jika dosen ingin memblokir Play saat belum ada beat, ubah `isPlayReady` di `player.js` L200–210 agar mengecek `if (!this.hasCompletePlacements) return false;`.
7. **Langkah:** Periksa getter `isPlayReady` di `player.js` dan lihat tes terkait di `tests/Feature/PlayerPageTest.php` (`metronom tetap dapat diputar meski lagu belum punya chord`).
8. **Cara menguji:** `php artisan test tests/Feature/PlayerPageTest.php` dan uji lagu tanpa beat di Chrome.

#### Soal 17 — Audio TTS Gagal Dimuat atau Korup Saat `audio_ready === true`
1. **Pertanyaan dosen:** Apakah kegagalan 1 file MP3 TTS chord memblokir seluruh pemutaran Player?
2. **File:** `resources/js/audio/audio-engine.js`, `tests/js/timing.test.mjs`.
3. **Lokasi:** `preloadTimelineAssets()` (L364–457), `ensureBuffersDecoded()` (L328–354), `canPlay()` (L466–503), dan `play()` (L839–845).
4. **Konsep:** *Graceful degradation* (aset penting *backing track* bersifat wajib; audio TTS per-chord bersifat opsional).
5. **Petunjuk:** Periksa kondisi `chordsValid`, `backingValid`, dan blok `try/catch` per-chord di `ensureBuffersDecoded()`.
6. **Solusi Aktual:** Tidak memblokir! URL TTS yang gagal dicatat ke `failedChordUrls` atau dilewati saat decode, `canPlay()` tetap `true`, dan pada loop scheduling (L839) hanya chord dengan `buffer` valid yang diputar. Sebaliknya jika *backing track* gagal, `preloadTimelineAssets()` dan `canPlay()` tetap mengembalikan `false`.
7. **Langkah:** Buka L331–347 & L434–440 `audio-engine.js` untuk menunjuk langsung ke dosen.
8. **Cara menguji:** Jalankan `node --test tests/js/timing.test.mjs` (lihat 5 test di baris 253–481 yang menyimulasikan gagal fetch sebagian/semua TTS, gagal decode MP3 korup, vs gagal *backing track*).

### Pembahasan E — Pertanyaan Kritis & Kejujuran Implementasi
18. **`edge-tts` vs `window.speechSynthesis`:** `SpeechSynthesis` kualitas suaranya bergantung pada OS pengguna, tidak seragam antar browser, dan tidak menghasilkan `AudioBuffer` sehingga durasi ucapannya ($D_{\text{speech}}$) tidak dapat diukur oleh RMS maupun dijadwalkan presisi ke `AudioContext.currentTime`. Dengan `edge-tts` di server, hasilnya berupa berkas MP3 deterministik yang konsisten untuk semua pengguna.
19. **Mengapa `start_beat` unik dijaga aplikasi:** `start_beat` harus unik **lintas baris dalam satu lagu** (`song_id`), padahal tabel `chord_placements` hanya memiliki foreign key `lyric_line_id`, bukan `song_id` (normalisasi 3NF). Karena SQL tidak bisa membuat `UNIQUE (song_id, start_beat)` langsung tanpa denormalisasi kolom `song_id`, keunikan dijaga dengan `DB::transaction` + `Song::lockForUpdate()`.
20. **Kelemahan jujur yang ada di kode saat ini:**
    - Validasi `backing_track` hanya menerima `.mp3` (belum WAV/OGG) dan belum memvalidasi offset minimum 1 birama.
    - Pengecekan kuota lagu di `SongController::store()` tidak memakai `lockForUpdate` pada baris `users` (*quota race*).
    - Penanganan *dual conflict* (`position` dan `start_beat` bentrok ke dua placement berbeda sekaligus saat `force=true`) baru menimpa konflik pertama.
    - Admin kelola user (`/admin/users`) saat ini baru mendukung cari dan hapus user; ubah `role` & `song_limit` via UI belum tersedia.
    - `player.js` belum memakai `AbortController` jika user menekan transpose berkali-kali secara sangat cepat di jaringan lambat.

---

## Checklist Kesiapan Sidang

- [ ] Saya mampu menjelaskan arsitektur 10 tabel DB, MVC + Service + Job, dan alasan `AudioEngine` dipisah dari Alpine.js.
- [ ] Saya hafal lokasi dan cara kerja rumus $T_{\text{persiapan}}$, $\Delta$, $T_{\text{Start}}$, `measureSpeechEnd`, dan `ChordTransposer`.
- [ ] Saya dapat mendemonstrasikan `php artisan test`, `node --test`, `php artisan serve:all`, dan Chrome DevTools Network dengan lancar.
