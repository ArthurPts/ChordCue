# Daftar Perbaikan Terkontrol

**Pemutakhiran terakhir:** 2026-11-30  

---

## 1. Perbaikan Source Code yang Diterapkan (29–30 November 2026)

| File | Kondisi Sebelum | Perubahan yang Dilakukan | Kondisi Setelah & Bukti Test |
|---|---|---|---|
| `app/Http/Controllers/SongController.php` (L66) | Validasi `title` di `store()` memakai `max:255`, sedangkan DB & `update()` memakai `120` | Menyamakan `store()` menjadi `'title' => 'required\|string\|max:120'` + pesan error `'title.max'` | Konsisten dengan skema DB; test 121 karakter di `SongManagementTest.php` lulus (`422`/validation error) |
| `tests/Feature/SongManagementTest.php` (L482–493) | Belum ada regresi test untuk panjang judul `121` karakter | Menambahkan test `song creation rejects titles longer than the 120-character database limit` | Test lulus dalam suite `php artisan test` (**178 passed**) |
| `resources/js/alpine/editor-shared.js` (L266, L447) | `savedInitialOffset` tidak diperbarui sesudah menyimpan metadata atau offset | Menyinkronkan `this.savedInitialOffset` setelah `saveMetadata()` dan `saveOffset()` sukses | Tombol Reset offset mengacu ke nilai tersimpan terbaru |
| `resources/js/alpine/editor-shared.js` (L294–309) | `el.play()` dipanggil sinkron tanpa menangani Promise *rejection* | Mengubah `togglePreviewAudio()` menjadi `async`, `await el.play()`, dan `try/catch` | Jika browser menolak *playback*, `audioIsPlaying` kembali `false` dan `audioError` tampil |
| `resources/js/audio/audio-engine.js` (L147–178, L731–751) | Pada tempo sangat cepat, durasi count-in 1 birama dapat lebih singkat dari $D_1 + M$ | Menambahkan `adjustAnchorsForInitialPreparation()` ($T_{\text{persiapan}} = \max(B, D_1 + M)$) dengan pergeseran seragam $\Delta$ | Persiapan chord pertama tercukupi sambil menjaga relasi `mulaiLagu - backingStartAudioTime`; teruji di `timing.test.mjs` & Chrome 200 BPM |
| `resources/js/audio/audio-engine.js` (L331–347, L386–503) & `player.js` (L278) | Gagal fetch atau decode 1 MP3 TTS chord memblokir `preloadTimelineAssets()`, `canPlay()`, dan Play | Menjadikan preload & decode TTS chord bersifat opsional (melewati chord gagal), sementara `audio_ready === false` atau *backing track* gagal tetap memblokir; pesan error `player.js` diperjelas | Metronom & *backing track* tetap dapat diputar walau sebagian/semua audio TTS gagal dimuat/korup; teruji di 5 skenario baru `timing.test.mjs` |
| `tests/js/timing.test.mjs` (L215–481) | Belum ada pengujian persiapan awal & ketahanan preload/decode TTS | Menambahkan 8 unit test (`adjustAnchorsForInitialPreparation`, preload/canPlay TTS opsional, gagal decode MP3 korup, gagal backing) | Seluruh **29 test JS** (`auto-scroll`, `beat-grid`, `timing`) lulus |
| `.env.example` (L41) | Tercantum `QUEUE_CONNECTION=sync` | Diselaraskan menjadi `QUEUE_CONNECTION=database` agar sesuai arsitektur `ShouldQueue` + `serve:all` | Teruji *live* dengan `php artisan serve:all` & Chrome DevTools |

---

## 2. Perbaikan Akurasi Dokumentasi (`docs/panduan-belajar/` & `01-docs/`)

- **Spesifikasi & Skripsi (`01-docs/`):** Menyelaraskan [SPESIFIKASI_SISTEM_ChordCue.md](../../../01-docs/spesifikasi/SPESIFIKASI_SISTEM_ChordCue.md) (§5.6, §7.4, §10.1) dan [BAB4_160423183.md](../../../01-docs/skripsi/BAB4_160423183.md) (bagian 4.3 Integrasi Audio dengan Player) dengan rumus $T_{\text{persiapan}}$, $\Delta$, dan kebijakan TTS opsional.
- **Panduan Belajar (`docs/panduan-belajar/`):** Memperbaiki kesalahan faktual pada `05-database-dan-relasi.md` (`chord_diagrams.file_path`), memperbaiki `16-indeks-file-dan-function.md` (menghapus `togglePlayback` fiktif, mengganti dengan `play()`/`stop()` serta parameter & return type aktual), memperbarui tautan di `index.html`, dan memperdalam seluruh bab/fitur dengan bedah kode *line-by-line*.

---

## 3. Temuan yang Sengaja Belum Diubah (Perlu Persetujuan Arsitektur / Bisnis)

- Pembatasan upload backing track hanya `.mp3` vs `.wav/.ogg` (§5.5 / §10.2).
- Validasi offset minimum 1 birama saat upload/ubah offset/ubah BPM.
- Pembatasan `time_signature` pada 4 pilihan (`4/4, 3/4, 2/4, 6/8`).
- Paginasi katalog `6` vs `12` di spesifikasi.
- Penguncian kuota user (`lockForUpdate`), *dual conflict* pada `force=true`, unique constraint placement di DB, filter `?root=` Pustaka Chord, dan manajemen `role`/`song_limit` di Admin Kelola User.
