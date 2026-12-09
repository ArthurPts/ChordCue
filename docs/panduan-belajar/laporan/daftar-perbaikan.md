# Daftar Perbaikan Terkontrol

**Pemutakhiran terakhir:** 2026-12-07

---

## 1. Perbaikan Source Code yang Diterapkan

| File | Kondisi Sebelum | Perubahan yang Dilakukan | Kondisi Setelah & Bukti Test |
|---|---|---|---|
| `app/Http/Controllers/SongController.php` (L68, L91–129) | Validasi `title` di `store()` memakai `max:255`; pengecekan kuota belum terkunci | Menyamakan `store()` menjadi `'title' => 'required\|string\|max:120'` (+ pesan `'title.max'`) dan membungkus cek kuota + buat lagu dalam `DB::transaction` + `User::lockForUpdate()` | Konsisten dengan skema DB & bebas *quota race*; teruji di `SongManagementTest.php` |
| `tests/Feature/SongManagementTest.php` | Belum ada regresi test untuk panjang judul `121` karakter | Menambahkan test `song creation rejects titles longer than the 120-character database limit` | Lulus dalam suite `php artisan test` (**187 passed, 1 skipped**) |
| `resources/js/alpine/editor-shared.js` (L266, L447) | `offsetAwalTersimpan` tidak diperbarui sesudah menyimpan metadata atau offset | Menyinkronkan `this.offsetAwalTersimpan` setelah `simpanMetadata()` dan `simpanOffset()` sukses | Tombol Reset offset mengacu ke nilai tersimpan terbaru |
| `resources/js/alpine/editor-shared.js` (L294–309) | `elemenAudio.play()` dipanggil sinkron tanpa menangani Promise *rejection* | Mengubah `ubahPratinjauAudio()` menjadi `async`, `await elemenAudio.play()`, dan `try/catch` | Jika browser menolak *playback*, `audioSedangPutar` kembali `false` dan `galatAudio` tampil |
| `resources/js/audio/audio-engine.js` (L152–186, L761–786) | Pada tempo sangat cepat, durasi count-in 1 birama dapat lebih singkat dari $D_1 + M$ | Menambahkan `sesuaikanAnchorPersiapanAwal()` ($T_{\text{persiapan}} = \max(B, D_1 + M)$) dengan pergeseran seragam $\Delta$ | Persiapan chord pertama tercukupi sambil menjaga relasi `mulaiLagu - waktuAudioMulaiBacking`; teruji di `timing.test.mjs` & Chrome 200 BPM |
| `resources/js/audio/audio-engine.js` (L339–385, L395–522) & `player.js` (L289–292, L338–403) | Gagal fetch/decode MP3 memblokir Play; rapid transpose belum memakai pembatalan request | Menerapkan degradasi anggun penuh pada `pastikanBufferTerdekode()`, `pramuatAsetTimeline()`, dan `bisaDiputar()` (gagal TTS maupun *backing track* tidak memblokir Play/metronom/*auto-scroll*) serta menambahkan `AbortController` + `urutanPermintaanTimeline` di `ambilTimeline()` | Metronom & *auto-scroll* tetap jalan walau aset TTS/*backing track* gagal/korup; teruji di `timing.test.mjs` |
| `app/Http/Controllers/ChordPlacementController.php` (L75–114, L223–266), `UserController.php` (L54–81), `ChordController.php` (L61, L119) | *Dual conflict* baru menimpa konflik pertama; Admin belum bisa edit `role`/`song_limit`; SVG sempat diizinkan | Mengumpulkan kedua konflik (`$petaKonflik`/`conflicts`) & menghapus atomik saat `force=true`; menambah `UserController::update()` (`PATCH /admin/users/{pengguna}`); menolak SVG (`mimes:jpeg,png,jpg`) + FK `restrictOnDelete` + migrasi ke driver PHP `afaya/edge-tts` + refactor penamaan `NAMING_GUIDE.md` | Seluruh skenario terverifikasi di `SimpleEditorTest.php`, `AdminManagementTest.php`, dan `ChordTest.php` |
| `tests/js/timing.test.mjs` (L1–515) | Belum ada pengujian persiapan awal & ketahanan preload/decode | Menambahkan unit test untuk `sesuaikanAnchorPersiapanAwal`, degradasi anggun TTS & *backing track*, mute sebelum Play, serta gagal decode MP3 korup (17 test di `timing.test.mjs`) | Seluruh **31 test JS** (`auto-scroll`: 11, `beat-grid`: 3, `timing`: 17) lulus |
| `.env.example` (L41) | Tercantum `QUEUE_CONNECTION=sync` | Diselaraskan menjadi `QUEUE_CONNECTION=database` agar sesuai arsitektur `ShouldQueue` + `serve:all` | Teruji *live* dengan `php artisan serve:all` & Chrome DevTools |

---

## 2. Perbaikan Akurasi Dokumentasi (`docs/panduan-belajar/` & `01-docs/`)

- **Spesifikasi & Skripsi (`01-docs/`):** Menyelaraskan [SPESIFIKASI_SISTEM_ChordCue.md](../../../01-docs/spesifikasi/SPESIFIKASI_SISTEM_ChordCue.md) (§5.6, §7.4, §10.1) dan [BAB4_160423183.md](../../../01-docs/skripsi/BAB4_160423183.md) (bagian 4.3 Integrasi Audio dengan Player) dengan rumus $T_{\text{persiapan}}$, $\Delta$, dan kebijakan degradasi anggun audio.
- **Panduan Belajar (`docs/panduan-belajar/`):** Memperbaiki kesalahan faktual pada `05-database-dan-relasi.md` (`chord_diagrams.file_path`, `ON DELETE RESTRICT`), menyelaraskan seluruh 31 modul dengan hasil refactor Bahasa Indonesia (`NAMING_GUIDE.md`, mis. `putar()`/`hentikan()`), memperbarui nomor baris & hasil pengujian terkini, serta menyinkronkan `index.html`.

---

## 3. Temuan yang Sengaja Belum Diubah (Perlu Persetujuan Arsitektur / Bisnis)

- Pembatasan upload backing track hanya `.mp3` vs `.wav/.ogg` (§5.5 / §10.2).
- Validasi offset minimum 1 birama saat upload/ubah offset/ubah BPM.
- Pembatasan `time_signature` pada 4 pilihan (`4/4, 3/4, 2/4, 6/8`).
- Paginasi katalog `6` vs `12` di spesifikasi.
- Unique constraint placement langsung di DB, filter `?root=` pada Pustaka Chord (`ChordController::index()`), serta *live reschedule* offset pada `MesinAudio::aturOffsetBackingTrack()`.
