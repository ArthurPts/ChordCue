# Rencana Penamaan Ulang Variabel Kustom ke Bahasa Indonesia (`RENAME_PLAN.md`)

> **Status:** DISETUJUI — **Mode AGRESIF** (keputusan 7 poin UNSURE & Glosarium final sudah dikunci oleh pemilik proyek).
>
> **Izin Eksplisit Pemilik Proyek:** Khusus untuk tugas rename variabel ini, perubahan pada `tests/`, file inti Breeze, dan placeholder route diizinkan (mengesampingkan `design-rules.md` §1 no. 3 dan `CHORDCUE_RULES.md` §10 no. 10 **HANYA** untuk rename variabel, tanpa perubahan logika maupun pelemahan assertion).
>
> **Basis Audit:** Repositori `c:\xampp\new\htdocs\LearnLaravel\chordcue` (`HEAD: cbc6def`).
>
> **Tujuan Utama:** Memudahkan membedakan (a) variabel kustom yang dibuat dan dioper sendiri vs (b) bawaan Laravel, nama kolom/tabel/relasi database, kontrak JSON, dan konfigurasi framework — tanpa mengubah logika, perilaku, tata letak, maupun fitur aplikasi.

---

## 0. Keputusan Final Pemilik Proyek (Mode AGRESIF)

1. **Glosarium Final & Aturan Pembeda (WAJIB):**
   - **Istilah tetap Inggris:** `chord`, `beat`, `bpm`, `offset`, `backingTrack`, `countIn`, `tts`, `genre`, `mood`, `editor`, `player`, `modal`, `cache`, `disk`, `buffer`, `section`, `bar`, `query`, `config`, `payload`, `path`, `anchor`, `paginator`, `transpose`/`semitone`. *(Dilarang memakai `bagian`, `birama`, `kueri`, `paginasi`, `konfigurasi`, `pemutar`.)*
   - **Istilah tetap Indonesia:** `lagu`, `artis`, `kategori`, `lokasi`, `pengguna`, `baris`, `lirik`, `penempatan`, `pelafalan`, `metronom`, `visibilitas`, `kataKunciPencarian`, `galat`, `konflik`.
   - **Aturan pembeda wajib:** istilah Inggris **tidak boleh berdiri sendiri** sebagai nama variabel (kecuali placeholder implicit model binding `{chord}`/`{section}` di poin 2). Selalu pasangkan dengan kata Indonesia atau awalan baku (`daftar`, `id`, `jumlah`, `total`, `apakah`, `punya`/`ada`, `perlu`, `sedang`, `peta`, `data`, `item`).
     - Benar: `$queryLagu`, `$configPelafalan`, `$cacheChord`, `$paginatorLagu`, `$daftarSection`, `$idSection`, `$daftarBuffer`.
     - Salah: `$query`, `$config`, `$cache`, `$paginator`, `$section`, `$buffer`.
   - Variabel lintas file harus bernama sama persis di semua file.
2. **Route Model Binding (Opsi B):** Ubah placeholder di `routes/web.php`: `{song}` → `{lagu}`, `{chord}` → `{chord}`, `{section}` → `{section}`, `{line}` → `{baris}`, `{placement}` → `{penempatan}`, `{user}` → `{pengguna}`, `{category}` → `{kategori}`, `{artist}` → `{artis}` beserta parameter Controller/Policy dan pemanggil `route(..., ['song' => ...])` di `tests/`. Nama route dan URL tidak berubah. Placeholder Breeze (`{token}`, `{id}`, `{hash}`) tetap.
3. **Assertion `tests/` (Opsi B):** `viewData('users'|'artists'|'categories'|'editorData')` dan seluruh identifier JS Lapis 3 ikut direname mekanis. Dilarang menghapus/melemahkan assertion atau menambah skip; jumlah test & assertion harus tetap sama.
4. **File inti Breeze (Opsi B):** Variabel lokalnya ikut direname tanpa mengubah kolom `username`, logika, route, field, maupun built-in `$slot`/`$attributes`/`$errors`/`$header`.
5. **Properti `GenerateChordAudio` (Opsi B):** `$chordId` → `$idChord`, `$force` → `$paksaBuatUlang` + update `ChordTest.php`. Wajib kosongkan tabel `jobs` (`140` job terdeteksi saat audit baseline) dan pastikan tidak ada queue worker berjalan sebelum Batch 3.
6. **Batch 4 JS/Alpine (Opsi C — Lapis 1 + 2 + 3):** Lapis 2 (state/method Alpine) diubah berpasangan dengan Blade-nya; Lapis 3 diubah bersama `tests/Feature/*Test.php` dan `tests/js/*.mjs`. Anggota API browser/Web Audio/DOM, key objek bridge Blade→JS, dan key JSON response tetap **KEEP**.
7. **Seeders & Tests:** Variabel lokal di `database/seeders/*` dan `tests/*` ikut direname secara mekanis.
8. **Pengaman Eksekusi:** Branch git baru + commit baseline → eksekusi & verifikasi penuh per batch + commit per batch → smoke test browser wajib setelah Batch 2 dan Batch 4 → berhenti dan lapor jika ada test gagal.

---

## 1. Aturan Proyek yang Mempengaruhi Penamaan & Gaya Kode

Hasil pemeriksaan terhadap dokumen aturan dan skill proyek:

| Sumber Aturan | Poin Relevan | Dampak ke Rencana Rename |
|---|---|---|
| `.agents/rules/CHORDCUE_RULES.md` (§2 no. 3) | *"Nama variabel jelas: deskriptif dan cukup panjang (`$activeUserSongs`, bukan `$x`)."* | Memastikan standar **`camelCase`** dan melarang singkatan kriptik (`$u`, `$q`, `$p`, `$s`, `$cat`, `$loc`, `$b`, `$n`, `$i`). |
| `.agents/rules/CHORDCUE_RULES.md` (§2 no. 2 & §3) | Wajib type hint eksplisit + PHPDoc berbahasa Indonesia untuk method Controller/Model/Service/Helper. | Jika nama parameter method diubah, `@param` atau penyebutan nama parameter pada komentar PHPDoc di baris terkait wajib ikut diperbarui (tanpa menulis ulang komentar lain). |
| `.agents/rules/CHORDCUE_RULES.md` (§4) | Konvensi Laravel & DB: tabel plural `snake_case`, FK `{model_tunggal}_id`, `$fillable`, `$timestamps`, relasi Eloquent standar. | Semua nama tabel, kolom, relasi, `$fillable`, `$hidden`, `$timestamps` wajib masuk **KEEP**. |
| `.agents/rules/CHORDCUE_RULES.md` (§4 & §10 no. 10) | Kode inti Laravel Breeze tidak boleh diubah di luar penyesuaian kolom `username`. | File Auth Breeze (`app/Http/Controllers/Auth/*`, `app/Http/Requests/Auth/LoginRequest.php`, `resources/views/auth/*`, komponen UI Breeze) disarankan **KEEP** (masuk **UNSURE #4** untuk konfirmasi). |
| `.agents/rules/CHORDCUE_RULES.md` (§8) | UI murni Bahasa Indonesia (tanpa `__()`), engine audio Vanilla JS terpisah dari Alpine. | Variabel JS di `audio-engine.js` sudah sebagian berbahasa Indonesia (`adaBacking`, `mulaiLagu`, `mulaiCountIn`, `waktuBeat`, `waktuSelesaiAktif`), begitu juga `BeatGridBuilder.php` (`$barAwal`, `$barAkhirTerpakai`). Rename harus selaras dengan istilah yang sudah dipakai. |
| `.agents/rules/CHORDCUE_RULES.md` (§10 no. 6 & §12) | Dilarang mengubah/menghapus test hanya agar lulus; test mengikuti gaya variabel deskriptif §2. | Test hanya boleh diubah jika kontrak nama variabel yang diuji memang disetujui untuk ikut diubah. |
| `.agents/rules/design-rules.md` (§1 no. 3) | **Integritas Uji Otomatis:** Dilarang memodifikasi file dalam `tests/` atau menghapus string yang diuji oleh test. | **KONFLIK LANGSUNG** dengan rename variabel view yang dicek lewat `viewData('...')` (`users`, `artists`, `categories`, `editorData`) serta identifier JS/Blade yang dicek lewat `file_get_contents()` di `PlayerPageTest`, `SimpleEditorTest`, `BeatEditorTest`. Semua item terkait ditandai **UNSURE #3 & #6**. |
| `.agents/skills/frontend-design/SKILL.md` | Panduan estetika UI & copywriting visual. | Tidak mengatur penamaan variabel PHP/JS. |

---

## 2. Daftar KEEP (Jangan Diubah)

Seluruh identifier berikut **tidak boleh diubah** agar perilaku framework, database, routing, validasi, dan kontrak frontend tetap 100% identik:

### A. Database, Migration & Eloquent Model
- **Nama tabel & kolom DB:** `users`, `songs`, `artists`, `categories`, `category_song`, `chords`, `chord_diagrams`, `song_sections`, `lyric_lines`, `chord_placements`, beserta seluruh kolomnya (`id`, `username`, `email`, `role`, `song_limit`, `title`, `artist_id`, `default_key`, `bpm`, `time_signature_numerator`, `time_signature_denominator`, `backing_track_path`, `backing_track_offset`, `visibility`, `user_id`, `pronunciation`, `audio_path`, `image_path`, `section_name`, `sequence`, `line_number`, `content`, `position`, `start_beat`, `songs_count`, dll.).
- **Properti & relasi bawaan Eloquent:** `$fillable`, `$hidden`, `$timestamps`, `casts()`, relasi (`artist`, `user`, `categories`, `sections`, `lines`, `placements`, `chord`, `diagrams`, `songs`, `section`, `line`), accessor (`getDiagramUrlAttribute` / `$chord->diagram_url`, `$song->backing_track_url`).
- **Seluruh file `database/migrations/*`**.

### B. Laravel & Blade Built-ins
- **Variabel otomatis framework:** `$this`, `$request`, `$errors`, `$loop`, `$slot`, `$attributes`, `$header` (named slot di `layouts/app.blade.php`), `$next` (middleware closure standar).
- **Alpine magic variables di Blade:** `$event`, `$refs`, `$el`, `$watch`, `$dispatch` (ditemukan di `create-chord-modal`, `edit-chord-modal`, `modal`, `editor-top-panel`, `player`, `delete-user-form`).
- **Properti framework Command & Job:** `$signature`, `$description` (Artisan Commands), `$tries`, `$timeout`, `$uniqueFor` (`GenerateChordAudio`).
- **Opsi/flag CLI Artisan:** `--id`, `--force`, `--sync`, `--apply`, `--port`, `--tries`, `--timeout`.

### C. Route Names, Form Fields, Validation Keys, Request Input, Session, Config & Env
- **Nama route (`routes/web.php` & `routes/auth.php`):** `home`, `my.songs`, `songs.show`, `songs.store`, `songs.update`, `songs.destroy`, `songs.timeline`, `songs.audio.*`, `songs.editor.*`, `songs.sections.*`, `sections.lines.*`, `lines.placements.*`, `chords.*`, `admin.users.*`, `admin.songs.*`, `admin.categories.*`, `admin.artists.*`, dll.
- **Nama field form, validation keys & `$request->input()` / `request()` / `old()` keys:** `q`, `artist`, `genre`, `mood`, `location`, `visibility`, `owner`, `role`, `type`, `name`, `username`, `email`, `password`, `song_limit`, `title`, `default_key`, `bpm`, `time_signature`, `category_ids`, `backing_track`, `backing_track_offset`, `pronunciation`, `diagram`, `section_name`, `sequence`, `content`, `line_number`, `chord_id`, `position`, `start_beat`, `force`, `transpose`, `_modal`, `_edit_id`, `page`.
- **Session flash keys:** `'status'`, `'error'`, `'success'`.
- **Config & Env keys (`config/chordcue.php`, `.env`):** `chordcue.tts_disk`, `chordcue.tts_driver`, `chordcue.tts_voice`, `chordcue.tts_rate`, `chordcue.tts_timeout`, `chordcue.tts_max_attempts`, `chordcue.cue_margin_ms`, `chordcue.speech_silence_threshold_db`, `chordcue.chord_cue_trim_ms`, `chordcue.player_poll_interval_seconds`, `chordcue.player_poll_timeout_seconds`, `chordcue.backing_track_max_mb`, `chordcue.chord_diagram_max_mb`, `chordcue.pronunciation`, dll.
- **LocalStorage key:** `AUTO_SCROLL_STORAGE_KEY` (`'chordcue.player.autoScroll'`).

### D. Kontrak JSON API & Bridge Blade -> JS
- **Semua key JSON response** dari `SongTimelineController`, `SongController`, `SongAudioController`, `SongSectionController`, `LyricLineController`, `ChordPlacementController` (`song`, `sections`, `lines`, `placements`, `chords`, `categories`, `audio_ready`, `pending_chords`, `backing_track`, `conflicts`, `conflict`, `message`, `diagram_url`, `audio_url`, `pronunciation`, dll.).
- **Semua key objek konfigurasi** yang dikirim dari Blade ke `chordsheetPlayer({...})`, `simpleEditor(@js(...))`, `beatEditor(@js(...))`, dan event window `@backing-track-offset-updated.window` (`$event.detail.offset`).
- **Nama atribut HTML/Blade component bawaan & custom event:** `x-data`, `x-ref`, `x-model`, `:paginator`, `:song`, `:chord`, `name` pada `<x-icon>`. *(Prop custom komponen seperti `:can-manage` dibahas di Bagian 4 & 5.)*

### E. Kode Inti Laravel Breeze (Direkomendasikan KEEP — lihat UNSURE #4)
- `app/Http/Controllers/Auth/*`, `app/Http/Controllers/ProfileController.php`, `app/Http/Requests/Auth/LoginRequest.php`, `app/Http/Requests/ProfileUpdateRequest.php`, `app/View/Components/AppLayout.php`, `app/View/Components/GuestLayout.php`.
- `resources/views/auth/*`, `resources/views/profile/*`, `resources/views/layouts/*`, `resources/views/components/{auth-session-status,danger-button,dropdown,dropdown-link,input-error,input-label,modal,primary-button,responsive-nav-link,secondary-button,text-input}.blade.php`.

---

## 3. Buku Aturan Penamaan (Naming Rulebook) & Glosarium

### A. Konvensi Penamaan
1. **Gaya huruf:** `camelCase` untuk semua variabel PHP, parameter, properti class kustom, variabel Blade, dan variabel lokal JS (sesuai standar PSR-12 / Laravel dan `CHORDCUE_RULES.md` §2 no. 3).
   - Contoh: `$daftarLagu`, `$jumlahPengguna`, `$sedangMemutar`, `$kueriLagu`.
2. **Koleksi / Jamak (Array, Collection, Paginator):** awalan **`daftar`** + kata benda tunggal.
   - Contoh: `$daftarLagu`, `$daftarArtis`, `$daftarKategori`, `$daftarChord`, `$daftarBaris`, `$daftarPenempatan`.
   - Untuk array peta/kamus (associative map / lookup): akhiran **`Peta`** atau awalan **`peta`**, misal `$petaJumlahPerTipe`, `$petaKonflik`, `$cacheChord` / `$petaCacheChord`.
3. **Boolean (Flag / Kondisi):** awalan bahasa Indonesia yang natural sesuai makna:
   - Status/identitas: **`apakah...`** (`$apakahAdmin`, `$apakahAktif`, `$apakahBerubah`, `$apakahBerandaAktif`).
   - Keberadaan: **`punya...`** / **`ada...`** (`$punyaLagu`, `$punyaAudio`, `$adaPosisi`, `$adaBeatAwal`, `$adaBacking`).
   - Kebutuhan/aksi: **`perlu...`** (`$perluRegenerasiAudio`, `$perluTerapkan`).
   - Proses berlangsung (JS): **`sedang...`** (`sedangMemutar`, `sedangMemuat`).
4. **Hitungan / Kuantitas:**
   - Hitungan spesifik/terfilter: **`jumlah...`** (`$jumlahLaguPublik`, `$jumlahLaguPrivat`, `$jumlahBerubah`, `$jumlahChordTertunda`).
   - Hitungan keseluruhan: **`total...`** (`$totalLagu`, `$totalPengguna`, `$totalArtis`).
5. **ID Tunggal & Daftar ID:**
   - ID tunggal: **`id...`** (`$idLagu`, `$idBagian`, `$idArtis`, `$idKategori`, `$idChord`).
   - Daftar ID: **`daftarId...`** (`$daftarIdKategoriLagu`, `$daftarIdChordUnik`, `$daftarIdSinkron`).
6. **Query Builder:** awalan **`kueri...`** (atau `query...` jika pengguna memilih `query` tetap Inggris — lihat Glosarium).
   - Contoh: `$kueriLagu`, `$kueriArtis`, `$kueriBagian`, `$kueriBaris`, `$kueriPenempatan`.
7. **Input Tervalidasi & Payload:**
   - Validasi form: **`$inputTervalidasi`** (menggantikan variasi tidak konsisten `$validated`, `$validatedInput`, `$validatedData`).
   - Data siap simpan / kirim JSON: **`$dataPembaruan`**, **`$dataEditor`**, **`$dataBagian`**, **`$dataBaris`**, **`$dataPenempatan`**, **`$payloadModalPengguna`**.
8. **Variabel Loop (`foreach` / closure):**
   - Wajib deskriptif tunggal, **dilarang 1 huruf** (`$u`, `$q`, `$p`, `$s`, `$b`, `$n`, `$i`).
   - Contoh: `@foreach ($daftarPengguna as $itemPengguna)`, `@foreach ($daftarLokasi as $itemLokasi)`, `@foreach ($daftarKategori as $itemKategori)`.
9. **Exception:** **`$galat`** (menggantikan `$exception`).

### B. Glosarium Proyek (GLOSSARY)

Kolom **Keputusan** menandai istilah teknis/domain musik yang perlu Anda konfirmasi sebelum eksekusi:
- `PAKAI` = terjemahan Indonesia langsung dan jelas.
- **`[PUTUSKAN]`** = istilah teknis/domain musik yang sering lebih enak dipertahankan dalam bahasa Inggris di dalam nama variabel Indonesia (misal `$daftarChord` vs `$daftarKunci`, `$beatAwal` vs `$ketukanAwal`).

| Istilah Inggris | Usulan Default di Rencana | Alternatif Murni Indonesia | Keputusan |
|---|---|---|---|
| `song` / `songs` | `lagu` / `daftarLagu` | — | `PAKAI` |
| `artist` / `artists` | `artis` / `daftarArtis` | `penyanyi` / `musisi` | `PAKAI` |
| `category` / `categories` | `kategori` / `daftarKategori` | — | `PAKAI` |
| `genre`, `mood`, `location` | `genre`, `mood`, `lokasi` | `aliran`, `suasana`, `lokasi` | **`[PUTUSKAN]`** (`genre`/`mood` tetap?) |
| `user` / `users` / `admin` | `pengguna` / `daftarPengguna` / `admin` | — | `PAKAI` |
| `chord` / `chords` | `chord` / `daftarChord` | `kunci` / `akor` | **`[PUTUSKAN]`** (rekomendasi: tetap `chord`) |
| `beat` / `beatsPerBar` | `beat` / `beatPerBirama` | `ketukan` / `ketukanPerBirama` | **`[PUTUSKAN]`** (rekomendasi: tetap `beat`) |
| `bar` | `birama` (atau tetap `bar` seperti `$barAwal`) | `birama` | **`[PUTUSKAN]`** (catatan: kode sudah punya `$barAwal`, `$barAkhirTerpakai`) |
| `BPM` | `bpm` | `tempo` | **`[PUTUSKAN]`** (rekomendasi: tetap `bpm`) |
| `offset` | `offset` | `pergeseranWaktu` | **`[PUTUSKAN]`** (rekomendasi: tetap `offset`) |
| `transpose` / `semitones` | `transposisi` / `langkahTransposisi` / `semitone` | `geserNada` / `setengahNada` | **`[PUTUSKAN]`** |
| `section` | `bagian` (atau `section`) | `bagianLagu` | **`[PUTUSKAN]`** (UI pakai "Section") |
| `lyric` / `line` | `lirik` / `baris` | — | `PAKAI` |
| `placement` | `penempatan` | `penempatanChord` | **`[PUTUSKAN]`** |
| `backing track` | `backingTrack` | `musikPengiring` / `trekPengiring` | **`[PUTUSKAN]`** (rekomendasi: `backingTrack`) |
| `metronome` | `metronom` | — | `PAKAI` |
| `count-in` | `countIn` | `hitunganAwal` | **`[PUTUSKAN]`** (kode sudah punya `mulaiCountIn`) |
| `TTS` / `pronunciation` | `tts` / `pelafalan` | `pengucapan` | **`[PUTUSKAN]`** (rekomendasi: `tts` + `pelafalan`) |
| `diagram` | `diagram` | `gambarChord` | `PAKAI` |
| `player` / `editor` | `pemutar` / `editor` | `pemutar` / `penyunting` | **`[PUTUSKAN]`** |
| `visibility` | `visibilitas` | `keterlihatan` | `PAKAI` |
| `query` | `kueri` | `query` | **`[PUTUSKAN]`** |
| `config` / `payload` / `cache` | `konfigurasi` / `muatan` / `cache` | `pengaturan` / `dataKirim` / `tembolok` | **`[PUTUSKAN]`** |
| `disk` / `path` | `disk` / `jalur` | `penyimpanan` / `jalurBerkas` | **`[PUTUSKAN]`** |
| `buffer` / `anchor` (JS audio/scroll) | `buffer` / `jangkar` | `penyangga` / `titikJangkar` | **`[PUTUSKAN]`** |
| `paginator` / `modal` | `paginasi` / `modal` | `halaman` / `dialog` | **`[PUTUSKAN]`** |
| `search` / `searchKeyword` | `kataKunciPencarian` | `pencarian` | `PAKAI` |
| `exception` | `galat` | `pengecualian` | `PAKAI` |
| `conflict` | `konflik` | `bentrok` | `PAKAI` |

> **Catatan:** Pada Bagian 4 di bawah, seluruh usulan nama baru menggunakan kolom **"Usulan Default di Rencana"**. Jika Anda mengubah pilihan di Glosarium (misal memilih `section` alih-alih `bagian`, atau `query` alih-alih `kueri`), peta rename akan disesuaikan secara konsisten sebelum eksekusi.

---

## 4. Peta Rename per File

Konvensi penanda di tabel:
- **B1** = Batch 1 (lokal 1 fungsi, paling aman)
- **B2** = Batch 2 (pasangan Controller/Route -> Blade & Komponen)
- **B3** = Batch 3 (properti class kustom)
- **B4** = Batch 4 (JS/frontend & sisa yang disetujui)
- **UNSURE (#N)** = membutuhkan keputusan pengguna di Bagian 5 sebelum disentuh

---

### 4.1. Routes (`routes/web.php`)

| Variabel Lama | Usulan Nama Baru | Batch | File Lain yang Terdampak |
|---|---|---|---|
| `$query` (3 closure route) | `$kueriLagu` | B1 | — |
| `$search` (3 closure route) | `$kataKunciPencarian` | B1 | — |
| `$q`, `$artistQ`, `$catQ`, `$userQ` (closure) | `$kueriPencarian`, `$kueriArtis`, `$kueriKategori`, `$kueriPengguna` | B1 | — |
| `$owner` (admin songs) | `$filterPemilik` | B1 | — |
| `$songs` (home, my-songs, admin.songs) | `$daftarLagu` | B2 | `welcome.blade.php`, `my-songs.blade.php`, `admin/songs/index.blade.php` *(cek `compact()`)* |
| `$artists` (home, my-songs) | `$daftarArtis` | B2 | `welcome.blade.php`, `my-songs.blade.php`, `components/songs/create-song-modal.blade.php` |
| `$genres` (home) | `$daftarGenre` | B2 | `welcome.blade.php` |
| `$moods` (home) | `$daftarMood` | B2 | `welcome.blade.php` |
| `$locations` (home) | `$daftarLokasi` | B2 | `welcome.blade.php` |
| `$visibility` (my-songs, admin.songs) | `$visibilitasAktif` | B2 | `my-songs.blade.php`, `admin/songs/index.blade.php` |
| `$hasAnySongs` (my-songs) | `$punyaLagu` | B2 | `my-songs.blade.php` |
| `$totalSongs` (admin.songs) | `$totalLagu` | B2 | `admin/songs/index.blade.php` |
| `$publicSongsCount` (admin.songs) | `$jumlahLaguPublik` | B2 | `admin/songs/index.blade.php` |
| `$privateSongsCount` (admin.songs) | `$jumlahLaguPrivat` | B2 | `admin/songs/index.blade.php` |

---

### 4.2. Controllers (`app/Http/Controllers/*`)

#### `app/Http/Controllers/ArtistController.php`
| Variabel Lama | Usulan Nama Baru | Batch | File Lain yang Terdampak |
|---|---|---|---|
| `$artist` (param route binding `update`, `destroy`) | **KEEP** *(atau `$artis` jika route `{artist}` diubah)* | **UNSURE #2** | `routes/web.php` |
| `$searchKeyword` (lokal + view) | `$kataKunciPencarian` | B2 | `resources/views/admin/artists/index.blade.php` |
| `$artistsQuery` | `$kueriArtis` | B1 | — |
| `$validatedInput` | `$inputTervalidasi` | B1 | — |
| `$songsCount` | `$jumlahLagu` | B1 | — |
| `$artistName` | `$namaArtis` | B1 | — |
| `$totalArtists` | `$totalArtis` | B2 | `resources/views/admin/artists/index.blade.php` |
| `$usedArtistsCount` | `$jumlahArtisTerpakai` | B2 | `resources/views/admin/artists/index.blade.php` |
| `$artists` (view key `'artists'`) | `$daftarArtis` | **UNSURE #3** / B2 | `resources/views/admin/artists/index.blade.php`, `tests/Feature/AdminArtistManagementTest.php` (`viewData('artists')`) |

#### `app/Http/Controllers/CategoryController.php`
| Variabel Lama | Usulan Nama Baru | Batch | File Lain yang Terdampak |
|---|---|---|---|
| `$category` (param route binding `update`, `destroy`) | **KEEP** *(atau `$kategori`)* | **UNSURE #2** | `routes/web.php` |
| `$requestedType` | `$tipeDiminta` | B1 | — |
| `$typeKey` | `$kunciTipe` | B1 | — |
| `$categoriesQuery` | `$kueriKategori` | B1 | — |
| `$validatedInput` | `$inputTervalidasi` | B1 | — |
| `$typeLabel` | `$labelTipe` | B1 | — |
| `$categoryName` | `$namaKategori` | B1 | — |
| `$categoryType` | `$tipeKategori` | B1 | — |
| `$attachedSongsCount` | `$jumlahLaguTerkait` | B1 | — |
| `$statusMessage` | `$pesanStatus` | B1 | — |
| `$activeType` | `$tipeAktif` | B2 | `resources/views/admin/categories/index.blade.php` |
| `$activeMeta` (di array view) | `$metaTipeAktif` | B2 | `resources/views/admin/categories/index.blade.php` |
| `$categoryTypes` (di array view) | `$daftarTipeKategori` | B2 | `resources/views/admin/categories/index.blade.php` |
| `$typeCounts` | `$petaJumlahPerTipe` | B2 | `resources/views/admin/categories/index.blade.php` |
| `$searchKeyword` | `$kataKunciPencarian` | B2 | `resources/views/admin/categories/index.blade.php` |
| `$categories` (view key `'categories'`) | `$daftarKategori` | **UNSURE #3** / B2 | `resources/views/admin/categories/index.blade.php`, `tests/Feature/AdminCategoryManagementTest.php` (`viewData('categories')`) |

#### `app/Http/Controllers/ChordController.php`
| Variabel Lama | Usulan Nama Baru | Batch | File Lain yang Terdampak |
|---|---|---|---|
| `$chord` (param route binding `update`, `destroy`) | **KEEP** *(atau `$itemChord`)* | **UNSURE #2** | `routes/web.php` |
| `$query`, `$search` | `$kueriChord`, `$kataKunciPencarian` | B1 | — |
| `$maxDiagramMb`, `$maxDiagramKb` | `$maksUkuranDiagramMb`, `$maksUkuranDiagramKb` | B1 | — |
| `$validated` | `$inputTervalidasi` | B1 | — |
| `$uploadedDiagramPath` | `$jalurDiagramUnggahan` | B1 | — |
| `$createdChord` | `$chordBaru` | B1 | — |
| `$exception` | `$galat` | B1 | — |
| `$newName`, `$newPronunciation` | `$namaBaru`, `$pelafalanBaru` | B1 | — |
| `$needsAudioRegeneration` | `$perluRegenerasiAudio` | B1 | — |
| `$oldAudioPath`, `$ttsDiskName` | `$jalurAudioLama`, `$namaDiskTts` | B1 | — |
| `$oldDiagramPathsToDelete`, `$oldDiagramPath` | `$daftarJalurDiagramLama`, `$jalurDiagramLama` | B1 | — |
| `$updatePayload` | `$dataPembaruan` | B1 | — |
| `$existingDiagrams`, `$oldDiagram` | `$daftarDiagramLama`, `$diagramLama` | B1 | — |
| `$chords` (`compact`) | `$daftarChord` | B2 | `resources/views/chords/index.blade.php` |
| `$selectedChord` (`compact`) | `$chordTerpilih` | B2 | `resources/views/chords/index.blade.php` |

#### `app/Http/Controllers/UserController.php`
| Variabel Lama | Usulan Nama Baru | Batch | File Lain yang Terdampak |
|---|---|---|---|
| `$user` (param route binding `update`, `destroy`) | **KEEP** | **UNSURE #2** | `routes/web.php` |
| `$query`, `$search`, `$role`, `$q` | `$kueriPengguna`, `$kataKunciPencarian`, `$filterPeran`, `$kueriPencarian` | B1 | — |
| `$validated` | `$inputTervalidasi` | B1 | — |
| `$totalUsers` (`compact`) | `$totalPengguna` | B2 | `resources/views/admin/users/index.blade.php` |
| `$adminUsers` (`compact`) | `$jumlahAdmin` | B2 | `resources/views/admin/users/index.blade.php` |
| `$users` (`compact('users', ...)`) | `$daftarPengguna` | **UNSURE #3** / B2 | `resources/views/admin/users/index.blade.php`, `tests/Feature/AdminManagementTest.php`, `tests/Feature/FiltersTest.php` (`viewData('users')`) |

#### `app/Http/Controllers/SongController.php`
| Variabel Lama | Usulan Nama Baru | Batch | File Lain yang Terdampak |
|---|---|---|---|
| `$song` (route binding `show`, `editorSimple`, `editorBeat`, `update`, `destroy`) | **KEEP** | **UNSURE #2** | `routes/web.php`, `songs/player.blade.php`, `songs/editor-*.blade.php`, `songs/partials/editor-top-panel.blade.php` |
| `$sectionQuery`, `$lineQuery`, `$placementQuery` | `$kueriBagian`, `$kueriBaris`, `$kueriPenempatan` | B1 | — |
| `$validated` | `$inputTervalidasi` | B1 | — |
| `$trimmedArtist`, `$trimmedKey` | `$namaArtisBersih`, `$kunciDasarBersih` | B1 | — |
| `$artistId`, `$artist` | `$idArtis`, `$artisTerkait` | B1 | — |
| `$numerator`, `$denominator` | `$pembilangBirama`, `$penyebutBirama` | B1 | — |
| `$creationResult`, `$lockedUser`, `$currentSongCount` | `$hasilPembuatan`, `$penggunaTerkunci`, `$jumlahLaguSaatIni` | B1 | — |
| `$beatGridBuilder`, `$beatsPerBar` | `$pembuatGridBeat`, `$beatPerBirama` | B1 | — |
| `$viewData`, `$orderColumn`, `$allowedOrder` | `$dataTampilan`, `$kolomUrutan`, `$kolomUrutanDiizinkan` | B1 | — |
| `$backingTrackUrl` | `$urlBackingTrack` | B1 | — |
| `$sectionsData`, `$section`, `$linesData`, `$line`, `$placementsData`, `$placement` | `$dataBagian`, `$itemBagian`, `$dataBaris`, `$itemBaris`, `$dataPenempatan`, `$itemPenempatan` | B1 | — |
| `$chordsData`, `$chord`, `$categoriesData`, `$category`, `$songCategoryIds` | `$dataChord`, `$itemChord`, `$dataKategori`, `$itemKategori`, `$daftarIdKategoriLagu` | B1 | — |
| `$updateData`, `$maxMb`, `$maxKb`, `$storedPath`, `$syncIds`, `$catId`, `$updatedCategoryIds` | `$dataPembaruan`, `$maksUkuranMb`, `$maksUkuranKb`, `$jalurTersimpan`, `$daftarIdSinkron`, `$idKategori`, `$daftarIdKategoriTerbaru` | B1 | — |
| `$chords`, `$artists`, `$categories` (view keys `prepareEditorViewData`) | `$daftarChord`, `$daftarArtis`, `$daftarKategori` | B2 | `songs/editor-simple.blade.php`, `songs/editor-beat.blade.php`, `songs/partials/editor-top-panel.blade.php` |
| `$editorData` (view key `'editorData'`) | `$dataEditor` | **UNSURE #3** / B2 | `songs/editor-simple.blade.php`, `songs/editor-beat.blade.php`, `tests/Feature/SimpleEditorTest.php` (`viewData('editorData')`) |

#### `app/Http/Controllers/SongAudioController.php`
| Variabel Lama | Usulan Nama Baru | Batch | File Lain yang Terdampak |
|---|---|---|---|
| `$song` (route binding) | **KEEP** | **UNSURE #2** | `routes/web.php` |
| `$maxMb`, `$maxKb`, `$validatedInput`, `$storedPath`, `$newOffset` | `$maksUkuranMb`, `$maksUkuranKb`, `$inputTervalidasi`, `$jalurTersimpan`, `$offsetBaru` | B1 | — |

#### `app/Http/Controllers/SongSectionController.php`
| Variabel Lama | Usulan Nama Baru | Batch | File Lain yang Terdampak |
|---|---|---|---|
| `$song`, `$section` (route binding) | **KEEP** | **UNSURE #2** | `routes/web.php` |
| `$validatedInput`, `$existingSections`, `$requestedSequence`, `$targetSequence`, `$createdSection`, `$updatedSection`, `$siblings`, `$songId`, `$remaining`, `$orderedSections`, `$order`, `$item` | `$inputTervalidasi`, `$daftarBagianAda`, `$urutanDiminta`, `$urutanTarget`, `$bagianBaru`, `$bagianDiperbarui`, `$daftarBagianLain`, `$idLagu`, `$daftarBagianTersisa`, `$daftarBagianTerurut`, `$nomorUrutan`, `$itemBagian` | B1 | — |

#### `app/Http/Controllers/LyricLineController.php`
| Variabel Lama | Usulan Nama Baru | Batch | File Lain yang Terdampak |
|---|---|---|---|
| `$section`, `$line` (route binding) | **KEEP** | **UNSURE #2** | `routes/web.php` |
| `$validatedInput`, `$existingLines`, `$requestedLineNumber`, `$targetLineNumber`, `$createdLine`, `$updatedLine`, `$newLength`, `$placements`, `$placement`, `$query`, `$siblings`, `$placementsData`, `$sectionId`, `$songId`, `$remaining`, `$orderedLines`, `$order`, `$item` | `$inputTervalidasi`, `$daftarBarisAda`, `$nomorBarisDiminta`, `$nomorBarisTarget`, `$barisBaru`, `$barisDiperbarui`, `$panjangBaru`, `$daftarPenempatan`, `$itemPenempatan`, `$kueriLagu`, `$daftarBarisLain`, `$dataPenempatan`, `$idBagian`, `$idLagu`, `$daftarBarisTersisa`, `$daftarBarisTerurut`, `$nomorUrutan`, `$itemBaris` | B1 | — |

#### `app/Http/Controllers/ChordPlacementController.php`
| Variabel Lama | Usulan Nama Baru | Batch | File Lain yang Terdampak |
|---|---|---|---|
| `$line`, `$placement` (route binding) | **KEEP** | **UNSURE #2** | `routes/web.php` |
| `$song`, `$validatedInput`, `$hasPosition`, `$hasStartBeat`, `$position`, `$startBeat`, `$force`, `$lineLength`, `$result`, `$conflicts`, `$positionConflict`, `$beatConflict`, `$sectionQuery`, `$conflictList`, `$conflictingPlacement`, `$conflictsPayload`, `$item`, `$newPosition`, `$newStartBeat`, `$updated`, `$coordinate` | `$laguInduk`, `$inputTervalidasi`, `$adaPosisi`, `$adaBeatAwal`, `$posisiKarakter`, `$beatAwal`, `$paksaTimpa`, `$panjangBaris`, `$hasilTransaksi`, `$petaKonflik`, `$konflikPosisi`, `$konflikBeat`, `$kueriBagian`, `$daftarKonflik`, `$penempatanKonflik`, `$muatanKonflik`, `$itemKonflik`, `$posisiBaru`, `$beatAwalBaru`, `$penempatanDiperbarui`, `$koordinatTerbaru` | B1 | — |

#### `app/Http/Controllers/SongTimelineController.php`
| Variabel Lama | Usulan Nama Baru | Batch | File Lain yang Terdampak |
|---|---|---|---|
| `$song` (route binding) | **KEEP** | **UNSURE #2** | `routes/web.php` |
| **Properti:** `$transposer`, `$pronunciationGenerator` | `$transposerChord`, `$pembuatPelafalan` | B3 | Hanya internal class ini |
| `$validatedInput`, `$transposeSteps`, `$sectionQuery`, `$lineQuery`, `$placementQuery`, `$transposedKey`, `$backingTrackData`, `$distinctChordIds`, `$chordCache`, `$sectionsData`, `$section`, `$linesData`, `$line`, `$placementsData`, `$placement`, `$originalChord`, `$targetChordName`, `$chordModel`, `$pronunciation`, `$exception`, `$resolvedChord`, `$pendingChordsCount`, `$chordItem`, `$audioReady` | `$inputTervalidasi`, `$langkahTransposisi`, `$kueriBagian`, `$kueriBaris`, `$kueriPenempatan`, `$kunciTransposisi`, `$dataBackingTrack`, `$daftarIdChordUnik`, `$cacheChord`, `$dataBagian`, `$itemBagian`, `$dataBaris`, `$itemBaris`, `$dataPenempatan`, `$itemPenempatan`, `$chordAsli`, `$namaChordTarget`, `$modelChord`, `$pelafalan`, `$galat`, `$chordTerresolusi`, `$jumlahChordTertunda`, `$itemChord`, `$apakahAudioSiap` | B1 | — |

---

### 4.3. Services, Jobs, Commands, Models & Policies (`app/*`)

#### `app/Services/BeatGridBuilder.php`
| Variabel Lama | Usulan Nama Baru | Batch | File Lain yang Terdampak |
|---|---|---|---|
| `$beat`, `$beatsPerBar`, `$sectionsData` (param) | `$nomorBeat`, `$beatPerBirama`, `$dataBagian` | B1 | — *(method positional args)* |
| `$safeBeats`, `$highestBarUsed`, `$lineGrids`, `$section`, `$line`, `$placementsByBeat`, `$placement`, `$beatNumber`, `$beatKeys`, `$minBeat`, `$maxBeat`, `$lastBarToRender`, `$bars`, `$globalBar`, `$localBar`, `$beats`, `$beatInBar`, `$globalBeat` | `$beatPerBiramaAman`, `$biramaTertinggiTerpakai`, `$petaGridBaris`, `$itemBagian`, `$itemBaris`, `$penempatanPerBeat`, `$itemPenempatan`, `$angkaBeat`, `$daftarKunciBeat`, `$beatMinimum`, `$beatMaksimum`, `$biramaAkhirTampil`, `$daftarBirama`, `$biramaGlobal`, `$biramaLokal`, `$daftarBeat`, `$beatDalamBirama`, `$beatGlobal` | B1 | — |
| `$barAwal`, `$barAkhirTerpakai` | **Sudah Bahasa Indonesia** *(pertahankan, atau selaraskan jika Glosarium memilih `birama`)* | B1 | — |

#### `app/Services/ChordTransposer.php`
| Variabel Lama | Usulan Nama Baru | Batch | File Lain yang Terdampak |
|---|---|---|---|
| **Properti:** `$sharpScale`, `$flatScale`, `$noteIndices` | `$tanggaNadaKres`, `$tanggaNadaMol`, `$petaIndeksNada` | B3 | Hanya internal class ini |
| `$chordName`, `$semitones`, `$note` (param) | `$namaChord`, `$jumlahSemitone`, `$nada` | B1 | — |
| `$parsed`, `$trimmedName`, `$parts`, `$result`, `$bassPart`, `$matches`, `$bass`, `$transposedRoot`, `$transposedBass`, `$mainChord`, `$root`, `$suffix`, `$bassMatches`, `$currentIndex`, `$newIndex`, `$useFlat`, `$scale` | `$hasilUrai`, `$namaBersih`, `$daftarBagianChord`, `$hasilAkhir`, `$bagianBas`, `$hasilCocok`, `$nadaBas`, `$nadaDasarTransposisi`, `$nadaBasTransposisi`, `$chordUtama`, `$nadaDasar`, `$akhiranChord`, `$cocokBas`, `$indeksSaatIni`, `$indeksBaru`, `$pakaiMol`, `$tanggaNada` | B1 | — |

#### `app/Services/PronunciationGenerator.php`
| Variabel Lama | Usulan Nama Baru | Batch | File Lain yang Terdampak |
|---|---|---|---|
| **Properti:** `$config` | `$konfigurasiKustom` | B3 | Hanya internal class ini |
| Parameter & lokal: `$chordName`, `$pronunciationText`, `$noteLetter`, `$accidental`, `$resolvedConfig`, `$suffix`, `$digitRun`, `$multiCharOnly`, `$tokens`, `$cursor`, `$previousTokenWasDigit`, `$char`, `$a`, `$b`, `$cleanSuffix`, `$baseConfig`, `$bassPart`, `$respellingMap`, `$suffixAccidentals`, `$symbol`, `$spokenWord`, `$numbersMap`, `$filtered`, `$trimmed`, `$mainChord`, `$rootMatches`, `$trimmedText`, `$resultText`, `$sourceWord`, `$pattern`, `$spokenNote`, `$numberTokens`, `$numberToken`, `$index`, `$singleDigit`, `$filteredMap`, `$symbolKey`, `$stylesMap`, `$selectedStyle`, `$slashMatches`, `$slashWord`, `$bassMatches`, `$replacementWord`, `$replaced`, `$irregularFlats`, `$accidentalSuffix`, `$singleCharSymbols`, `$length`, `$matchedSplitNumber`, `$patternStr`, `$patternLength`, `$matchedMultiSymbol`, `$symbolLength`, `$nextChar`, `$digitTokens`, `$parts`, `$keyStr`, `$symbolLen`, `$appConfig`, `$configFile`, `$rootLetter`, `$rootAccidental`, `$suffixTokens`, `$token`, `$bassLetter`, `$bassAccidental`, `$isEnabled`, `$notesMap`, `$accidentalsMap`, `$spacedNotes`, `$useIrregularFlats`, `$isFlatAccidental`, `$splitNumbersMap`, `$multiCharSymbols`, `$numberParts`, `$numberPart`, `$flatWord`, `$numbersAsWords`, `$digitLength`, `$rawMap`, `$key`, `$symbols`, `$fileRules` | `$namaChord`, `$teksPelafalan`, `$hurufNada`, `$tandaAksidental`, `$konfigurasiAktif`, `$akhiranChord`, `$deretAngka`, `$hanyaMultiKarakter`, `$daftarToken`, `$posisiKursor`, `$apakahTokenSebelumnyaAngka`, `$karakter`, `$kataA`, `$kataB`, `$akhiranBersih`, `$konfigurasiDasar`, `$bagianBas`, `$petaEjaanUlang`, `$aksidentalAkhiran`, `$simbol`, `$kataUcap`, `$petaAngka`, `$daftarTersaring`, `$teksBersih`, `$chordUtama`, `$cocokNadaDasar`, `$teksPelafalanBersih`, `$teksHasil`, `$kataAsal`, `$polaRegex`, `$nadaTerucap`, `$daftarTokenAngka`, `$tokenAngka`, `$indeks`, `$angkaTunggal`, `$petaTersaring`, `$kunciSimbol`, `$petaGaya`, `$gayaTerpilih`, `$cocokGarisMiring`, `$kataGarisMiring`, `$cocokBas`, `$kataPengganti`, `$hasilGanti`, `$daftarMolKhusus`, `$akhiranAksidental`, `$simbolSatuKarakter`, `$panjangAkhiran`, `$cocokAngkaTerpisah`, `$teksPola`, `$panjangPola`, `$cocokSimbolMulti`, `$panjangSimbol`, `$karakterBerikutnya`, `$tokenDigit`, `$daftarBagian`, `$teksKunci`, `$panjangKunciSimbol`, `$konfigurasiAplikasi`, `$berkasKonfigurasi`, `$hurufNadaDasar`, `$aksidentalNadaDasar`, `$daftarTokenAkhiran`, `$token`, `$hurufBas`, `$aksidentalBas`, `$apakahAktif`, `$petaNada`, `$petaAksidental`, `$apakahSpasiNada`, `$pakaiMolKhusus`, `$apakahAksidentalMol`, `$petaAngkaTerpisah`, `$simbolMultiKarakter`, `$bagianAngka`, `$itemBagianAngka`, `$kataMol`, `$apakahAngkaSebagaiKata`, `$panjangDeretAngka`, `$petaMentah`, `$kunci`, `$daftarSimbol`, `$aturanBerkas` | B1 | — |

#### `app/Jobs/GenerateChordAudio.php`
| Variabel Lama | Usulan Nama Baru | Batch | File Lain yang Terdampak |
|---|---|---|---|
| **Properti framework:** `$tries`, `$timeout`, `$uniqueFor` | **KEEP** | — | Laravel Queue |
| **Properti serialisasi:** `$chordId`, `$force` | **KEEP** *(atau `$idChord`, `$paksaBuatUlang`)* | **UNSURE #5** | Payload serialisasi tabel `jobs` + `tests/Feature/ChordTest.php` |
| Parameter & lokal: `$chordName`, `$text`, `$voice`, `$rate`, `$timeout`, `$options`, `$absolutePath`, `$rawText`, `$generator`, `$chord`, `$relative`, `$disk`, `$process`, `$attempt`, `$oldFilePath`, `$lastErrorOutput`, `$audioBinary`, `$clientOptions`, `$wssUrl`, `$secMsGecVersion`, `$env`, `$driver`, `$requestTimeout`, `$maxAttempts`, `$succeeded`, `$tts`, `$errorDetail`, `$jobTimeout`, `$isRunningInQueueWorker`, `$exception`, `$retryDelayMs`, `$command`, `$resolvedGenerator` | `$namaChord`, `$teksTts`, `$suaraTts`, `$kecepatanTts`, `$batasWaktuDetik`, `$opsiKlien`, `$jalurAbsolut`, `$teksMentah`, `$pembuatPelafalan`, `$modelChord`, `$jalurRelatif`, `$diskPenyimpanan`, `$prosesCli`, `$percobaanKe`, `$jalurBerkasLama`, `$keluaranGalatTerakhir`, `$binerAudio`, `$opsiKlienTts`, `$urlWebsocket`, `$versiSecMsGec`, `$lingkunganProses`, `$driverTts`, `$batasWaktuPermintaan`, `$maksPercobaan`, `$apakahBerhasil`, `$klienTts`, `$rincianGalat`, `$batasWaktuJob`, `$apakahBerjalanDiWorker`, `$galat`, `$jedaUlangMs`, `$perintahCli`, `$pembuatPelafalanAktif` | B1 | — *(catatan: anonymous class di `ChordTest.php` meng-override `createEdgeTtsClient($options)` — parameter override PHP tetap kompatibel secara posisional)* |

#### `app/Console/Commands/*`
| File | Variabel Lama | Usulan Nama Baru | Batch |
|---|---|---|---|
| `GenerateChordAudioCommand.php` | `$ids`, `$force`, `$id`, `$q`, `$isSync`, `$total`, `$index` | `$daftarIdChord`, `$paksaBuatUlang`, `$idChord`, `$kueriChord`, `$apakahSinkron`, `$totalChord`, `$urutanProses` | B1 |
| `RegenerateChordPronunciationCommand.php` | `$pronunciationGenerator`, `$pronunciation`, `$chord`, `$newPronunciation`, `$isApply`, `$flaggedRows`, `$chords`, `$isChanged`, `$flagReason`, `$tableRows`, `$changedCount`, `$oldPronunciation`, `$hasAudio`, `$modeLabel`, `$warning` | `$pembuatPelafalan`, `$teksPelafalan`, `$itemChord`, `$pelafalanBaru`, `$apakahTerapkan`, `$daftarBarisTerbendera`, `$daftarChord`, `$apakahBerubah`, `$alasanPeringatan`, `$daftarBarisTabel`, `$jumlahBerubah`, `$pelafalanLama`, `$punyaAudio`, `$labelMode`, `$peringatan` | B1 |
| `ServeAllCommand.php` | **Properti:** `$processes` | `$daftarProses` | B3 |
| `ServeAllCommand.php` | `$type`, `$buffer`, `$process`, `$name`, `$line`, `$trimmed`, `$php`, `$artisan`, `$childEnv`, `$exit`, `$envFile`, `$unsetMap`, `$lines`, `$workerTries`, `$workerTimeout`, `$p`, `$matches` | `$tipeKeluaran`, `$penyanggaKeluaran`, `$proses`, `$namaLayanan`, `$baris`, `$barisBersih`, `$binerPhp`, `$jalurArtisan`, `$lingkunganAnak`, `$kodeKeluar`, `$jalurBerkasEnv`, `$petaHapusEnv`, `$daftarBarisEnv`, `$maksPercobaanWorker`, `$batasWaktuWorker`, `$itemProses`, `$hasilCocok` | B1 |

#### `app/Models/*` & `app/Policies/SongPolicy.php`
| File | Variabel Lama | Usulan Nama Baru | Batch |
|---|---|---|---|
| `app/Models/Chord.php` (`deleteWithFiles`) | `$diskName`, `$disk`, `$diagram` | `$namaDisk`, `$diskPenyimpanan`, `$itemDiagram` | B1 |
| `app/Models/User.php` (`deleteWithSongs`) | `$song` | `$itemLagu` | B1 |
| `app/Policies/SongPolicy.php` (`view`, `update`, `delete`) | `$user`, `$song` | `$pengguna`, `$lagu` *(aman karena Laravel menyuntikkan argumen Policy secara posisional, bukan by-name)* | B1 |

---

### 4.4. Blade Views, Partials & Komponen Kustom (`resources/views/*`)

> File Breeze (`auth/*`, `profile/*`, `layouts/*`, komponen Breeze) tidak dimasukkan di sini karena direkomendasikan **KEEP** (lihat **UNSURE #4**).

| File Blade | Variabel Lama | Usulan Nama Baru | Batch | File Lain yang Terdampak |
|---|---|---|---|---|
| `welcome.blade.php` | `$songs`, `$artists`, `$genres`, `$moods`, `$locations` | `$daftarLagu`, `$daftarArtis`, `$daftarGenre`, `$daftarMood`, `$daftarLokasi` | B2 | `routes/web.php` |
| `welcome.blade.php` | `$artist`, `$genre`, `$mood`, `$loc`, `$song`, `$i` | `$itemArtis`, `$itemGenre`, `$itemMood`, `$itemLokasi`, `$itemLagu`, `$nomorHalaman` | B2 | — |
| `my-songs.blade.php` | `$songs`, `$visibility`, `$hasAnySongs`, `$artists` | `$daftarLagu`, `$visibilitasAktif`, `$punyaLagu`, `$daftarArtis` | B2 | `routes/web.php`, `create-song-modal.blade.php` |
| `my-songs.blade.php` | `$isPublicActive`, `$isPrivateActive`, `$song` | `$apakahPublikAktif`, `$apakahPrivatAktif`, `$itemLagu` | B2 | — |
| `admin/songs/index.blade.php` | `$songs`, `$totalSongs`, `$publicSongsCount`, `$privateSongsCount`, `$visibility` | `$daftarLagu`, `$totalLagu`, `$jumlahLaguPublik`, `$jumlahLaguPrivat`, `$visibilitasAktif` | B2 | `routes/web.php` |
| `admin/songs/index.blade.php` | `$song` | `$itemLagu` | B2 | — |
| `admin/users/index.blade.php` | `$users` *(UNSURE #3)*, `$totalUsers`, `$adminUsers` | `$daftarPengguna`, `$totalPengguna`, `$jumlahAdmin` | B2 | `UserController.php` (+ `AdminManagementTest`, `FiltersTest` jika `$users` diubah) |
| `admin/users/index.blade.php` | `$u`, `$userModalPayload`, `$error` | `$itemPengguna`, `$muatanModalPengguna`, `$pesanGalat` | B2 | — |
| `admin/artists/index.blade.php` | `$artists` *(UNSURE #3)*, `$totalArtists`, `$usedArtistsCount`, `$searchKeyword` | `$daftarArtis`, `$totalArtis`, `$jumlahArtisTerpakai`, `$kataKunciPencarian` | B2 | `ArtistController.php` (+ `AdminArtistManagementTest` jika `$artists` diubah) |
| `admin/artists/index.blade.php` | `$artist`, `$initialModal`, `$initialEditId`, `$initialEditName`, `$initialCreateName` | `$itemArtis`, `$modalAwal`, `$idEditAwal`, `$namaEditAwal`, `$namaTambahAwal` | B2 | — |
| `admin/categories/index.blade.php` | `$categories` *(UNSURE #3)*, `$activeType`, `$activeMeta`, `$categoryTypes`, `$typeCounts`, `$searchKeyword` | `$daftarKategori`, `$tipeAktif`, `$metaTipeAktif`, `$daftarTipeKategori`, `$petaJumlahPerTipe`, `$kataKunciPencarian` | B2 | `CategoryController.php` (+ `AdminCategoryManagementTest` jika `$categories` diubah) |
| `admin/categories/index.blade.php` | `$typeKey`, `$meta`, `$isActive`, `$category`, `$initialModal`, `$initialEditId`, `$initialEditName`, `$initialEditType`, `$initialCreateName` | `$kunciTipe`, `$metaTipe`, `$apakahTabAktif`, `$itemKategori`, `$modalAwal`, `$idEditAwal`, `$namaEditAwal`, `$tipeEditAwal`, `$namaTambahAwal` | B2 | — |
| `chords/index.blade.php` | `$chords`, `$selectedChord` | `$daftarChord`, `$chordTerpilih` | B2 | `ChordController.php` |
| `chords/index.blade.php` | `$isAdmin`, `$initialChordJson`, `$chord`, `$error` | `$apakahAdmin`, `$jsonChordAwal`, `$itemChord`, `$pesanGalat` | B2 | — |
| `songs/player.blade.php` | `$initialOffsetFloat`, `$initialOffsetMs`, `$initialOffsetFormatted`, `$sign`, `$cueMarginMs`, `$speechSilenceThresholdDb`, `$chordCueTrimMs`, `$playerPollIntervalSeconds`, `$playerPollTimeoutSeconds`, `$displayArtist`, `$displayDefaultKey`, `$hasSectionsWithLines`, `$s`, `$section`, `$line` | `$offsetAwalDetik`, `$offsetAwalMs`, `$teksOffsetAwal`, `$tandaOffset`, `$marginAbaAbaMs`, `$ambangSunyiSuaraDb`, `$potongAbaAbaChordMs`, `$intervalPollingDetik`, `$batasPollingDetik`, `$tampilanArtis`, `$tampilanKunciDasar`, `$punyaBagianBerlirik`, `$bagianCek`, `$itemBagian`, `$itemBaris` | B2 | — *(catatan: key objek JS `chordsheetPlayer({...})` tetap KEEP)* |
| `songs/editor-simple.blade.php` & `songs/editor-beat.blade.php` | `$editorData` *(UNSURE #3)*, `$artists`, `$categories` | `$dataEditor`, `$daftarArtis`, `$daftarKategori` | B2 | `SongController.php`, `songs/partials/editor-top-panel.blade.php` (+ `SimpleEditorTest` jika `$editorData` diubah) |
| `songs/partials/editor-top-panel.blade.php` | `$mode`, `$artists`, `$categories`, `$artist`, `$categoryGroups`, `$groupType`, `$groupLabel`, `$groupItems`, `$category` | `$modeEditor`, `$daftarArtis`, `$daftarKategori`, `$itemArtis`, `$kelompokKategori`, `$tipeKelompok`, `$labelKelompok`, `$daftarItemKelompok`, `$itemKategori` | B2 | `songs/editor-simple.blade.php`, `songs/editor-beat.blade.php` (`@include` data array) |
| `songs/partials/editor-chord-sidebar.blade.php` | `$mode`, `$hint` | `$modeEditor`, `$petunjukEditor` | B2 | `songs/editor-simple.blade.php`, `songs/editor-beat.blade.php` (`@include` data array) |
| `components/navbar.blade.php` | `$isHomeActive`, `$isMySongsActive`, `$isChordsActive`, `$isUsersActive`, `$isSongsActive`, `$isCategoriesActive`, `$isArtistsActive` | `$apakahBerandaAktif`, `$apakahLaguSayaAktif`, `$apakahChordAktif`, `$apakahPenggunaAktif`, `$apakahKelolaLaguAktif`, `$apakahKategoriAktif`, `$apakahArtisAktif` | B2 | — |
| `components/pagination.blade.php` | `$page`, `$start`, `$end`, `$currentPage`, `$lastPage` *(prop `@props(['paginator'])` disarankan KEEP agar 7 pemanggil `:paginator="..."` tidak berubah)* | `$nomorHalaman`, `$halamanMulai`, `$halamanAkhir`, `$halamanAktif`, `$halamanTerakhir` | B2 | — |
| `components/icon.blade.php` | `$iconPaths` *(prop `@props(['name'])` KEEP)* | `$petaJalurIkon` | B2 | — |
| `components/chords/chord-diagram.blade.php` | `$diagramUrl` *(prop `@props(['chord'])` KEEP)* | `$urlDiagram` | B2 | — |
| `components/songs/create-song-modal.blade.php` | `$artist` *(prop `@props(['artists'])` disarankan KEEP agar `:artists="..."` tetap seragam, atau diubah bersama `my-songs.blade.php`)* | `$itemArtis` | B2 | `my-songs.blade.php` (hanya jika prop ikut diubah) |
| `components/songs/song-card.blade.php` | `$rawDefaultKey`, `$cat`, `$catType`, `$catName` *(props `@props(['song', 'title', ..., 'canManage', ...])` disarankan KEEP karena terikat ke atribut `<x-songs.song-card :can-manage="...">`)* | `$kunciDasarMentah`, `$itemKategori`, `$tipeKategori`, `$namaKategori` | B2 | `welcome.blade.php`, `my-songs.blade.php` (hanya jika `@props` ikut diubah) |

---

### 4.5. JavaScript / Frontend (`resources/js/*`) — Batch 4

> **PERINGATAN PENTING (lihat UNSURE #3 & #6):**
> File JS memiliki **3 lapis identifier**:
> 1. **Lapis Aman (lokal internal fungsi saja):** tidak diekspor, tidak dipakai Blade, dan tidak dicek string-nya di `tests/`. **100% aman direname.**
> 2. **Lapis Terikat Blade (Alpine state & method di `x-data`, `@click`, `:class`, `x-for`):** harus diubah berpasangan antara file JS dan file Blade terkait.
> 3. **Lapis Terikat Test (Export ES module & string yang dicek `file_get_contents` di Pest):** mengubahnya **WAJIB** mengubah file di `tests/` (konflik dengan `design-rules.md` §1 no. 3).

| File JS | Lapis 1 — Variabel Lokal Aman (B4) | Lapis 2 — Alpine/Blade Coupled (UNSURE #6) | Lapis 3 — Export & Test-Asserted (UNSURE #3 & #6) |
|---|---|---|---|
| `resources/js/audio/audio-engine.js` | `thresholdAmp` -> `ambangAmplitudo`, `win` -> `ukuranJendela`, `sum` -> `jumlahKuadrat`, `rms` -> `nilaiRms`, `safeBeatsPerBar` -> `beatPerBiramaAman`, `safeBpm` -> `bpmAman`, `secondsPerBeat` -> `detikPerBeat`, `barDuration` -> `durasiBirama`, `numericOffset` -> `offsetAngka`, `originalSongBpm` -> `bpmLaguAsli`, `bpmMatches` -> `apakahBpmCocok`, `safeMargin` -> `marginAman`, `safeSpeech` -> `durasiBicaraAman`, `uniqueUrls` -> `daftarUrlUnik`, `hasMissingAudioUrl` -> `adaUrlAudioKosong`, `totalItems` -> `totalAset`, `loadedItems` -> `asetTermuat`, `failedChordUrls` -> `daftarUrlChordGagal`, `loadedChordCount` -> `jumlahChordTermuat`, `allPlacements` -> `semuaPenempatan`, `highestBeat` -> `beatTertinggi`, `totalBars` -> `totalBirama`, `remainingBackingSeconds` -> `sisaDetikBacking`, `horizon` -> `batasJadwal` *(tetap pertahankan `adaBacking`, `mulaiLagu`, `mulaiCountIn`, `waktuBeat`, `waktuSelesaiAktif` yang sudah Indonesia)* | — | **Dicek `PlayerPageTest.php` & `tests/js/timing.test.mjs`:** `measureSpeechEnd`, `computeAnchors`, `computeChordScheduleTime`, `adjustAnchorsForInitialPreparation`, `AudioEngine`, `canPlay`, `audioContext`, `isPlaying`, `metronomeGain`, `isMetronomeMuted`, `now`, `isContinuousMetronome`, `completePlacementCount`, `backingTrackFailed`, `chordAudioUnavailable`, `failedUrls`, `fetchAudioArrayBuffer`, `ensureBuffersDecoded`, `idealStart`, `minStartTime`, `runVisualLoop`, `getEffectiveCueDuration`, `activeBackingSource`, `backingStartAudioTime`, `backingBufferOffset`, `waktuBeat` |
| `resources/js/player/auto-scroll.js` | `safeEndBeat` -> `beatAkhirAman`, `sorted` -> `daftarTerurut`, `smoothedY` -> `posisiYHalus`, `candidateY` -> `kandidatY`, `prevAnchor` -> `jangkarSebelumnya`, `lastAnchor` -> `jangkarTerakhir`, `maxScrollY` -> `batasGulirMaks`, `visibleHeight` -> `tinggiTerlihat`, `defaultReadingBand` -> `zonaBacaBawaan`, `readingAnchorY` -> `jangkarBacaY`, `totalDistance` -> `jarakTotalGulir`, `totalScrollBeats` -> `totalBeatGulir`, `elapsedSec` -> `waktuBerlaluDetik`, `elapsedBeats` -> `beatBerlalu`, `beatSpan` -> `rentangBeat`, `ratio` -> `rasioProgres`, `chordSheetEl` -> `elemenLembarChord`, `tapeDeckEl` -> `elemenTapeDeck`, `stickyBottom` -> `batasBawahSticky`, `currentScrollY` -> `posisiGulirSaatIni` | — | **Diimpor `tests/js/auto-scroll.test.mjs`:** `AUTO_SCROLL_STORAGE_KEY`, `DEFAULT_PX_PER_BEAT`, `resolveInitialAutoScroll`, `readStoredAutoScroll`, `writeStoredAutoScroll`, `buildBeatScrollAnchors`, `computeAutoScrollMetrics`, `computeAnchoredScrollY`, `AutoScrollController` |
| `resources/js/alpine/player.js` | `countBeat` -> `hitunganBeat`, `numericOffset` -> `offsetAngka`, `requestId` -> `idPermintaan`, `controller` -> `pengendaliBatal`, `rawOffset` -> `offsetMentah`, `intervalSec` -> `intervalDetik`, `timeoutSec` -> `batasWaktuDetik`, `pollTranspose` -> `transposisiPolling`, `pollRequestSeq` -> `urutanPolling`, `isDifferentBpm` -> `apakahBpmBerbeda`, `shouldMuteBacking` -> `harusBisukanBacking`, `clamped` -> `nilaiTerbatas`, `sorted` -> `penempatanTerurut`, `units` -> `daftarUnit`, `cursor` -> `posisiKursor`, `leadText` -> `teksAwal`, `sliceStart` -> `awalPotongan`, `sliceEnd` -> `akhirPotongan`, `lyricSlice` -> `potonganLirik` | State & method di `songs/player.blade.php` (`sessionBpm`, `currentTranspose`, `displayKey`, `isStarting`, `statusMessage`, `currentBeat`, `currentBar`, `isCountIn`, `autoScrollEnabled`, `play()`, `stop()`, `setBpm()`, `toggleAutoScroll()`, dll.) | **Dicek `PlayerPageTest.php`:** `isPlayReady`, `cueMarginMs`, `speechSilenceThresholdDb`, `chordCueTrimMs`, `placementId`, `placement`, `buildLineUnitsForLine`, `getLyricSliceClass`, `buildLineUnits(line)`, `chordsheetPlayer` |
| `resources/js/alpine/editor-shared.js` | `merged` -> `hasilGabung`, `initialOffset` -> `offsetAwal`, `keyword` -> `kataKunci`, `results` -> `hasilCari`, `items` -> `daftarItem`, `hasPosition` -> `adaPosisi`, `hasBeat` -> `adaBeat`, `headers` -> `headerPermintaan`, `formData` -> `dataFormulir`, `catId` -> `idKategori`, `mins` -> `menit`, `secs` -> `detik`, `clamped` -> `nilaiTerbatas`, `persisted` -> `nilaiTersimpan` | State & method di `editor-top-panel.blade.php`, `editor-chord-sidebar.blade.php`, `editor-simple.blade.php`, `editor-beat.blade.php` (`metaForm`, `chordSearch`, `saveMetadata`, `nudgeOffset`, dll.) | **Dicek `SimpleEditorTest.php`:** `togglePreviewAudio()`, `backingAudioEl`, `toggleCategory(`, `unusedPlacements` |
| `resources/js/alpine/simple-editor.js` | `shared` -> `stateBersama`, `safePosition` -> `posisiAman`, `existing` -> `penempatanAda`, `modal` -> `dataKonflik` | State & method di `songs/editor-simple.blade.php` (`newSectionName`, `showNewSectionForm`, `editingSectionId`, `dragPayload`, `conflictModal`, `addSection()`, `onSlotDrop()`, dll.) | `simpleEditor` (nama fungsi `x-data`) |
| `resources/js/alpine/beat-editor.js` | `safeBeats` -> `beatPerBiramaAman`, `highestBarUsed` -> `biramaTertinggiTerpakai`, `gridByLine` -> `gridPerBaris`, `placementsByBeat` -> `penempatanPerBeat`, `lastBarToRender` -> `biramaAkhirTampil`, `cells` -> `daftarSel`, `shared` -> `stateBersama`, `existing` -> `penempatanAda` | State & method di `songs/editor-beat.blade.php` (`dragPayload`, `dragOverBeatKey`, `conflictModal`, `getLineGrid()`, `onBeatDrop()`, `releaseBeat()`, dll.) | **Dicek `BeatEditorTest.php` & `tests/js/beat-grid.test.mjs`:** `barOfBeat`, `buildBeatGrid`, `beatEditor`, `startDragUnbeatedPlacement`, `toggleSectionCollapse` |

---

### 4.6. Seeders & Tests (`database/seeders/*`, `tests/*`) — UNSURE #7

- **`database/seeders/*`** (7 file: `ArtistSeeder`, `CategorySeeder`, `ChordcueSeeder`, `ChordSeeder`, `DummyChordPlacementSeeder`, `DummySongSeeder`, `UserSeeder`):
  - Seluruh variabelnya 100% lokal (misal `$s`, `$b`, `$n`, `$i`, `$cats`, `$catId`, `$blocks`, `$pending`, `$sqlFilePath`).
  - Tidak ada ketergantungan lintas file, sehingga aman dijadikan bagian akhir Batch 1 atau Batch 4 bila disetujui.
- **`tests/*`** (20 file Pest + 3 file `tests/js/*.mjs`):
  - Mengandung ~218 variabel lokal test (`$response`, `$admin`, `$member`, `$p`, `$q`, `$resHomeQ`, dll.).
  - Karena `design-rules.md` §1 no. 3 melarang memodifikasi `tests/`, seluruh file `tests/` **tidak disentuh** kecuali Anda secara eksplisit memberi izin (lihat **UNSURE #3 & #7**).

---

## 5. Hasil Pemeriksaan Hidden-Binding (Step B) & Daftar UNSURE

### A. Laporan 6 Pemeriksaan Hidden-Binding

| # | Area yang Diperiksa | Temuan di ChordCue | Status |
|---|---|---|---|
| 1 | **Route placeholders vs parameter Controller (Implicit Model Binding)** | Ditemukan 8 placeholder route-model binding di `routes/web.php`: `{song}`, `{chord}`, `{section}`, `{line}`, `{placement}`, `{user}`, `{category}`, `{artist}` (+ Breeze `{token}`, `{id}`, `{hash}` di `routes/auth.php`). Selain itu test memanggil `route('songs.timeline', ['song' => ...])`. Jika parameter `$song` diubah tanpa mengubah `{song}`, Laravel implicit model binding akan rusak. | **UNSURE #2** (Rekomendasi: **KEEP**) |
| 2 | **`compact()`, `view()`, `@include`, Blade Components (`@props`, `:attr`, slots), `viewData()`** | • **5 panggilan `compact()`** (string-based!): `routes/web.php` (L63, L116, L188), `UserController.php` (L43), `ChordController.php` (L43).<br>• **Explicit `view()` array:** `ArtistController`, `CategoryController`, `SongController`, `ProfileController`, `NewPasswordController`.<br>• **4 kunci `viewData('...')` diuji di Pest:** `'artists'` (`AdminArtistManagementTest:122,126`), `'categories'` (`AdminCategoryManagementTest:186,190`), `'users'` (`AdminManagementTest:26,32`, `FiltersTest:53,57`), `'editorData'` (`SimpleEditorTest:575-581`).<br>• **`@include` dengan array data:** `editor-top-panel` (`mode`, `song`, `artists`, `categories`) & `editor-chord-sidebar` (`mode`, `hint`).<br>• **Komponen Blade `@props`:** `song-card` (`canManage` <-> `:can-manage`), `create-song-modal` (`artists`), `chord-card` & `chord-diagram` (`chord`), `pagination` (`paginator`), `icon` (`name`). | **UNSURE #3** untuk 4 kunci `viewData()` & props komponen; lainnya aman di **Batch 2** |
| 3 | **Livewire / Inertia (`wire:model`, props)** | **Tidak ditemukan.** Project ini murni Laravel Blade + Alpine.js + Vanilla JS. | Aman (0 temuan) |
| 4 | **Bridge Blade -> JS (`@js`, `x-data`, event window) & Source-Text Assertions di Pest** | • Blade mengirim data via `@js($editorData)`, `@js($initialChordJson)`, `@js($userModalPayload)`, `@js($displayDefaultKey)`, `@js($initialEditId/Name/Type)`.<br>• **25 pembacaan `file_get_contents()` di Pest** (`PlayerPageTest`, `SimpleEditorTest`, `BeatEditorTest`, `SongManagementTest`) mengecek keberadaan string nama variabel/method JS secara literal (daftar lengkap pada Tabel 4.5 Lapis 3).<br>• **3 file unit test Node** (`tests/js/*.mjs`) mengimpor fungsi/class yang diekspor dari `audio-engine.js`, `auto-scroll.js`, dan `beat-editor.js`. | **UNSURE #3 & #6** |
| 5 | **Data Ter-serialisasi (Queue Jobs, Session, Cache)** | • `App\Jobs\GenerateChordAudio` (`ShouldQueue`, `ShouldBeUnique`, `SerializesModels`) menyimpan `public int $chordId` dan `public bool $force = false` ke tabel `jobs`. Mengubah namanya saat ada job antre akan mematahkan deserialisasi, dan `ChordTest.php` mengakses `$job->chordId` / `$job->force`.<br>• Session flash keys (`status`, `error`, `success`) -> **KEEP**.<br>• Tidak ada cache key yang dibangun dari nama variabel (hanya nilai `$this->chordId` di `uniqueId()`). | **UNSURE #5** (Rekomendasi: **KEEP**) |
| 6 | **Referensi Dinamis / Berbasis String (`$$var`, `extract()`, dynamic access)** | **0 kemunculan** `$$` dan `extract()` di seluruh repositori. Satu-satunya referensi berbasis string adalah 5 panggilan `compact(...)` di atas dan `$this->option('...')` di Artisan Commands. | Aman (sudah tercakup di Batch 2) |

---

### B. Pertanyaan Keputusan untuk Pengguna (Daftar UNSURE)

Mohon konfirmasi 7 poin berikut sebelum eksekusi dimulai:

1. **Glosarium Istilah Teknis/Domain (`[PUTUSKAN]` di Bagian 3B):**
   Apakah Anda setuju dengan **Usulan Default** (mempertahankan istilah musik/teknis: `chord`, `beat`, `bpm`, `offset`, `backingTrack`, `countIn`, `tts`, `genre`, `mood`, `editor`, `modal`, `cache`, `disk`, `buffer`, dan menerjemahkan: `lagu`, `artis`, `kategori`, `lokasi`, `pengguna`, `bagian`, `baris`, `penempatan`, `pelafalan`, `kueri`, `konfigurasi`, `paginasi`, `galat`), atau ada istilah yang ingin diubah? *(Misal: apakah `section` dan `bar` tetap Inggris agar cocok dengan UI & `$barAwal`, atau diubah ke `bagian` & `birama`?)*
2. **Parameter Implicit Route Model Binding (`$song`, `$chord`, `$section`, `$line`, `$placement`, `$user`, `$category`, `$artist`):**
   - **Opsi A (Direkomendasikan):** **KEEP** semua parameter route-model binding agar tetap cocok dengan `{song}`, `{chord}`, dll. di `routes/web.php` dan tidak memecah konvensi Laravel maupun `route(..., ['song' => ...])`.
   - **Opsi B:** Ubah juga placeholder di `routes/web.php` dan semua pemanggil `route()` termasuk di `tests/`.
3. **Konflik dengan `design-rules.md` §1 no. 3 (4 kunci `viewData()` & Identifier JS yang di-assert di `tests/`):**
   - **Opsi A (Direkomendasikan — Zero Test Modification):** **KEEP** 4 nama variabel view yang diuji lewat `viewData()` (`$users`, `$artists`, `$categories`, `$editorData`) serta seluruh identifier JS di Lapis 3 (Tabel 4.5), sehingga **0 baris di `tests/` diubah** dan semua 136 test langsung hijau tanpa menyentuh test.
   - **Opsi B:** Anda memberi izin eksplisit untuk memperbarui string `viewData()` / assertion di `tests/` agar variabel-variabel tersebut juga berganti ke Bahasa Indonesia.
4. **Kode Inti Laravel Breeze (`Auth/*`, `ProfileController`, `LoginRequest`, `views/auth/*`, `views/profile/*`, komponen Breeze):**
   - **Opsi A (Direkomendasikan):** **KEEP** tanpa disentuh, sesuai `CHORDCUE_RULES.md` §10 no. 10.
   - **Opsi B:** Ikut rename variabel lokalnya (misal `$validated` di `PasswordController`, `$seconds` di `LoginRequest`).
5. **Properti Ter-serialisasi `GenerateChordAudio` (`$chordId`, `$force`):**
   - **Opsi A (Direkomendasikan):** **KEEP** `$chordId` dan `$force` untuk menjaga kompatibilitas antrean `jobs` dan `ChordTest.php`.
   - **Opsi B:** Rename ke `$idChord` dan `$paksaBuatUlang` (pastikan tabel `jobs` kosong & update `ChordTest.php`).
6. **Cakupan Batch 4 (JavaScript / Alpine):**
   - **Opsi A (Direkomendasikan):** Rename **hanya Lapis 1** (variabel lokal di dalam fungsi JS) — aman 100%, tidak memecah Blade maupun test.
   - **Opsi B:** Rename **Lapis 1 + Lapis 2** (termasuk properti state & method Alpine yang tidak di-assert di test, berpasangan dengan Blade-nya).
   - **Opsi C:** Rename **Lapis 1 + Lapis 2 + Lapis 3** (memerlukan izin update `tests/Feature/*Test.php` dan `tests/js/*.mjs`).
7. **Cakupan `database/seeders/*` dan `tests/*`:**
   - Apakah variabel lokal di `database/seeders/*` ikut direname? (Rekomendasi: **Ya**, aman karena lokal).
   - Apakah variabel lokal di `tests/*` dibiarkan tetap seperti sekarang? (Rekomendasi: **Biarkan / KEEP**, sesuai `design-rules.md` §1 no. 3).

---

## 6. Usulan Pembagian Batch (Paling Aman Dahulu)

Eksekusi dilakukan bertahap dan **diverifikasi penuh di setiap akhir batch** sebelum lanjut ke batch berikutnya:

| Batch | Fokus & Cakupan | Tingkat Risiko | Jumlah File Perkiraan |
|---|---|---|---|
| **Batch 1** | Variabel lokal & parameter internal yang hidup di dalam 1 fungsi saja (`app/Http/Controllers/*`, `app/Services/*`, `app/Jobs/GenerateChordAudio.php`, `app/Console/Commands/*`, `app/Models/{Chord,User}.php`, `app/Policies/SongPolicy.php`, closure lokal `routes/web.php`). | **Sangat Rendah** (zero cross-file impact) | ~18 file PHP |
| **Batch 2** | Pasangan variabel Controller / `routes/web.php` <-> Blade Views, Partials, dan Komponen kustom (`compact()`, `view()`, `@include`, `@php`, `@foreach`), dikerjakan per pasangan controller+view. | **Rendah–Sedang** (cross-file PHP <-> Blade) | ~24 file (Controllers/routes + Blade) |
| **Batch 3** | Properti class kustom (`SongTimelineController::$transposer`, `$pronunciationGenerator`; `ChordTransposer::$sharpScale`, `$flatScale`, `$noteIndices`; `PronunciationGenerator::$config`; `ServeAllCommand::$processes`; opsional `GenerateChordAudio` sesuai UNSURE #5). | **Rendah** (private/protected dalam 1 class) | 4–5 file PHP |
| **Batch 4** | Variabel JavaScript di `resources/js/{audio,player,alpine}/*.js` (sesuai cakupan UNSURE #6) + sisa yang disetujui (misal `database/seeders/*` sesuai UNSURE #7). | **Sedang** (memerlukan build Vite + Node test) | 6–13 file |

---

## 7. Rencana Verifikasi per Batch

Semua perintah dijalankan di PowerShell dari direktori Project A (`c:\xampp\new\htdocs\LearnLaravel\chordcue`).

### A. Perintah Verifikasi Standar (Wajib setelah SETIAP Batch)

```powershell
# 1. Masuk ke root Project A
Set-Location c:\xampp\new\htdocs\LearnLaravel\chordcue

# 2. Cek sintaks PHP pada seluruh file app/, routes/, database/seeders/
Get-ChildItem -Path app,routes,database\seeders -Recurse -Filter *.php | ForEach-Object {
    php -l $_.FullName | Out-Null
    if ($LASTEXITCODE -ne 0) { Write-Error "Syntax error: $($_.FullName)"; exit 1 }
}

# 3. Kompilasi ulang seluruh Blade view untuk menangkap undefined variable / syntax Blade
php artisan view:clear; php artisan view:cache; php artisan view:clear

# 4. Pastikan seluruh route masih ter-resolve dengan benar
php artisan route:list

# 5. Jalankan seluruh test suite PHP (Pest — baseline: 136 passed, 1 skipped EmailVerificationTest)
php vendor/bin/pest

# 6. Jalankan seluruh unit test JS (Node)
node --test tests/js/auto-scroll.test.mjs tests/js/timing.test.mjs tests/js/beat-grid.test.mjs

# 7. Build aset frontend (wajib khusus Batch 2 & Batch 4)
npm.cmd run build
```

### B. Pemeriksaan Tambahan Khusus per Batch

- **Setelah Batch 1 & Batch 3 (Cek referensi tertinggal dalam file yang diubah):**
  ```powershell
  # Pastikan tidak ada sisa nama variabel lama di file target & cek diff bersih
  git diff --stat
  ```
- **Setelah Batch 2 (Cek `compact()` & pasangan Blade):**
  ```powershell
  # Audit semua pemanggilan compact() dan @include agar tidak ada mismatch key <-> variabel
  Select-String -Path app\Http\Controllers\*.php,routes\web.php -Pattern "compact\("
  Select-String -Path resources\views\**\*.blade.php -Pattern "@include\("
  ```
- **Setelah Batch 4 (Verifikasi Browser / Smoke Check Manual):**
  - Build Vite sukses tanpa error (`npm.cmd run build`).
  - Uji muat halaman tanpa error console/Alpine/Blade di:
    - `/` (Beranda + filter artis/genre/mood/lokasi)
    - `/my/songs` (Lagu Saya + modal buat lagu)
    - `/chords` (Pustaka Chord + pilih/tambah/edit chord)
    - `/songs/{id}` (Player: play, metronom, transpose, auto-scroll)
    - `/songs/{id}/editor/simple` & `/songs/{id}/editor/beat`
    - `/admin/users`, `/admin/songs`, `/admin/categories`, `/admin/artists`
