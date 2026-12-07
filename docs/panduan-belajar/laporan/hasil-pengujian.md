# Laporan Hasil Pengujian

**Pemutakhiran terakhir:** 2026-12-07

---

## 1. PHP / Laravel Suite (Pest PHP)

- **Perintah:** `php artisan test`
- **Lingkungan:** SQLite in-memory + `QUEUE_CONNECTION=sync` (sesuai `phpunit.xml`)
- **Hasil:** **187 passed**, **1 skipped** (`Tests\Feature\Auth\EmailVerificationTest` — verifikasi email di luar cakupan ChordCue), **0 failed**
- **Assertions:** **1.174 assertions**
- **Cakupan tambahan terbaru:** Penolakan SVG diagram, penghapusan dummy DB row placeholder, FK `restrictOnDelete` pada `chord_placements.chord_id`, Admin edit `role` & `song_limit`, *dual-coordinate conflict* placement, normalisasi `sequence`/`line_number`, serta sintesis & penanganan error driver PHP native `afaya/edge-tts` di `GenerateChordAudio`.
- **Status:** **PASS**

---

## 2. JavaScript Unit Test (`node:test`)

- **Perintah:** `node --test tests/js/auto-scroll.test.mjs tests/js/beat-grid.test.mjs tests/js/timing.test.mjs`
- **Hasil:** **31 passed**, **0 failed**
  - `tests/js/auto-scroll.test.mjs`: **11 passed** (preferensi `localStorage` / `prefers-reduced-motion`, jangkar Opsi C, 2x kecepatan tempo 120 vs 60 BPM, edge case 0/1 chord, proteksi pembulatan scroll browser)
  - `tests/js/beat-grid.test.mjs`: **3 passed** (`barDariBeat`, `bangunGridBeat` 4/4, 6/8, dan 3/4)
  - `tests/js/timing.test.mjs`: **17 passed** (`hitungAnchorWaktu`, `ukurAkhirUcapan`, `hitungWaktuJadwalChord`, `MesinAudio::kalibrasiUlangJadwal`, `sesuaikanAnchorPersiapanAwal`, `bisaDiputar`, `pramuatAsetTimeline`, `pastikanBufferTerdekode`, penjadwalan *backing track* saat mute sebelum Putar, serta degradasi anggun MP3 chord maupun *backing track* yang korup/gagal)
- **Status:** **PASS**

---

## 3. Vite Production Build

- **Perintah:** `npm.cmd run build`
- **Hasil:** Vite v7.3.7 berhasil mengompilasi aset produksi (`public/build/manifest.json`, `public/build/assets/app-DUIVNm-7.css`, `public/build/assets/app-BSLrK9rB.js`)
- **Status:** **PASS**

---

## 4. Uji Integrasi Live Lokal (MySQL + `php artisan serve:all` + `edge-tts` + Chrome DevTools)

Dilakukan pada `http://127.0.0.1:8000` dengan `QUEUE_CONNECTION=database` (catatan uji 30 Nov 2026; bundle build terbaru di `public/build/manifest.json` adalah `app-BSLrK9rB.js`):

1. **Player `/songs/1` (*Sempurna*, 80 BPM, Key C):**
   - `GET /songs/1`, aset Vite JS/CSS, `GET /songs/1/timeline?transpose=0`, dan 20 file MP3 chord (`/storage/chords/audio/*.mp3`) semuanya `200 OK`.
   - Playback maju ke `Bar 3 • Beat 2` → `Bar 4 • Beat 4`, berhenti bersih ke `"Siap diputar"`.
2. **Player `/songs/1` Tempo Cepat (`200 BPM`):**
   - Count-in & persiapan awal $T_{\text{persiapan}}$ berjalan mulus tanpa error ke `Bar 3 • Beat 4` dan berhenti bersih.
3. **Player `/songs/1` Transpose `+1` + Queue Worker `serve:all`:**
   - Sempat menampilkan `"Menyiapkan audio chord (16)..."` saat worker `queue:listen` memproses antrean `edge-tts` di latar belakang, lalu otomatis beralih menjadi `"Siap diputar"` / `"Audio Siap"` setelah 20 MP3 tertranspose selesai dan berhasil diputar (`200 OK`).
4. **Player `/songs/21` (*Dummy Jazz Malam*, 104 BPM):**
   - Memuat `200 OK`, memutar `Bar 2 • Beat 1`, berhenti bersih.
5. **Ringkasan DevTools:** **0 console errors**, **0 console warnings**, dan **0 failed network requests**.

---

## 5. Yang Masih Berstatus `BELUM TERVERIFIKASI`

- Deployment pada server Linux / VPS sungguhan (Nginx/Apache + PHP-FPM + Supervisor).
- Perilaku **CORS** penyimpanan file eksternal (object storage/CDN beda domain).
- Pengujian beban konkuren tinggi terhadap layanan eksternal `edge-tts`.
