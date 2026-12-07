# Panduan Penamaan Variabel ChordCue (`NAMING_GUIDE.md`)

Panduan resmi konvensi penamaan variabel untuk repositori **ChordCue** (Laravel + Blade + Alpine.js + Vanilla JS).  
Tujuan utama panduan ini adalah agar saat membaca atau menulis kode baru, Anda dapat langsung membedakan dalam sekejap mana **variabel buatan sendiri** dan mana **nama bawaan Laravel, database, atau API eksternal**.

---

## 1. Cara Cepat Membedakan: Kode Saya (Indonesia) vs Laravel / DB / Browser (Inggris)

Gunakan aturan mental satu kalimat ini:

> **Jika namanya Bahasa Indonesia (atau istilah teknis Inggris yang dipasangkan dengan kata/awalan Indonesia), itu variabel buatan Anda yang Anda buat dan oper sendiri.**  
> **Jika namanya murni Bahasa Inggris (terutama `snake_case` atau properti bawaan), itu kontrak milik Laravel, database, HTML/DOM, atau Web Audio API.**

| Konteks | Milik Saya (**Bahasa Indonesia**, `camelCase`) | Milik Laravel / DB / Browser (**Bahasa Inggris**, JANGAN diubah) |
|---|---|---|
| **Variabel lokal PHP** | `$daftarLagu`, `$queryLagu`, `$inputTervalidasi`, `$galat`, `$itemArtis` | `$this`, `$request`, `$errors`, `$loop`, `$next`, `$message` (`@error`) |
| **Route & Model Binding** | Placeholder & param kustom: `{lagu}`/`$lagu`, `{baris}`/`$baris`, `{penempatan}`/`$penempatan`, `{pengguna}`/`$pengguna`, `{kategori}`/`$kategori`, `{artis}`/`$artis` *(pengecualian baku glosarium: `{chord}`/`$chord`, `{section}`/`$section`)* | Nama route (`songs.show`, `admin.artists.index`), segmen URL (`/songs/.../timeline`), placeholder Breeze (`{token}`, `{id}`, `{hash}`) |
| **Eloquent Model & DB** | Variabel penampung model: `$lagu`, `$itemChord`, `$penggunaAdmin` | Tabel (`songs`, `lyric_lines`), kolom (`backing_track_offset`, `default_key`, `start_beat`, `song_limit`), relasi (`$lagu->artist`, `$lagu->sections`), accessor (`$chord->audio_url`, `$chord->diagram_url`), `$fillable`, `$hidden`, `$timestamps` |
| **Controller → Blade** | Variabel view (`compact('daftarLagu', 'daftarArtis')`, `$dataEditor`, `$chordTerpilih`) & prop kustom (`:paginator-data`, `:lagu`, `:bisa-kelola`, `:daftar-artis`, `:item-chord`) | Slot & atribut bawaan Blade (`$slot`, `$attributes`, `$header`, `$errors`), prop komponen Breeze (`:active`, `:messages`, `:value`, `:disabled`, `:show`) |
| **Form, Validasi & Session** | Variabel penampung: `$inputTervalidasi`, `$kataKunciPencarian` | Atribut `name="..."`, key validasi & `$request->input('...')` (`title`, `bpm`, `time_signature`, `category_ids`, `q`, `visibility`), flash key (`session('status')`, `session('error')`, `session('success')`) |
| **Config, Env & Storage** | Variabel penampung: `$configAktif`, `$diskTts`, `$pathAudioLama` | Key di `config/*.php` & `.env` (`chordcue.cue_margin_ms`, `tts.timeout`), nama disk (`public`) |
| **JSON API & Bridge Blade→JS** | Variabel JS lokal & state Alpine (`dataTimeline`, `formMetadata`, `daftarSection`, `bpmSesi`) | Key JSON dari server (`audio_ready`, `pending_chords`, `start_beat`, `chord_name`, `backing_track_offset`), key config bridge `playerChordSheet({ songId, songBpm, cueMarginMs, ... })`, custom event `@backing-track-offset-updated.window` (`$event.detail.offset`) |
| **Alpine.js & Browser API** | Komponen (`playerChordSheet`, `editorSimple`, `editorBeat`), state (`sedangMemutar`, `tampilModalTambah`), method (`putar()`, `simpanMetadata()`), `$refs` (`dekTape`, `lembarChord`, `elemenAudioBacking`) | Magic Alpine (`$event`, `$refs`, `$el`, `$watch`, `$dispatch`), directive (`x-data`, `x-show`, `x-model`), Web Audio/DOM API (`AudioContext`, `currentTime`, `decodeAudioData`, `createGain`, `scrollTo`, `dataTransfer`), nilai key `localStorage` (`'chordcue.player.autoScroll'`) |
| **Artisan Command & Queue Job** | Properti kustom (`$daftarProses`, `$idChord`, `$paksaBuatUlang`) & variabel lokal | Properti framework (`$signature`, `$description`, `$tries`, `$timeout`, `$uniqueFor`) & flag CLI (`--force`, `--sync`, `--apply`) |

---

## 2. Buku Aturan Penamaan (Naming Rulebook)

### A. Konvensi Dasar
1. **Gaya huruf:** selalu **`camelCase`** untuk seluruh variabel PHP, parameter fungsi/method, properti kelas kustom, variabel Blade, variabel/fungsi/state JS & Alpine.
   - Konstanta modul JS memakai `UPPER_SNAKE_CASE` berbahasa Indonesia (contoh: `KUNCI_PENYIMPANAN_GULIR_OTOMATIS`, `PIKSEL_PER_BEAT_BAWAAN`).
   - Nama kelas JS memakai `PascalCase` berbahasa Indonesia (contoh: `MesinAudio`, `PengendaliGulirOtomatis`).
2. **Dilarang singkatan 1–3 huruf yang kriptik:** tidak boleh `$q`, `$p`, `$u`, `$s`, `$n`, `$i`, `$sec`, `$cat`, `$loc`, `$res`, `$el`, `$buf`, `$t0`. Selalu tulis nama yang deskriptif.
3. **Konsistensi lintas file:** variabel yang merepresentasikan data yang sama dari Controller → Blade → Partial/Component (atau antar modul JS) wajib memakai **nama yang persis sama** di semua file.

### B. Pola Awalan Baku (Prefix Patterns)

| Jenis Variabel | Awalan / Pola Baku | Contoh Benar | Contoh Salah |
|---|---|---|---|
| **Koleksi / Array / Paginator** | `daftar...` (+ kata benda tunggal) | `$daftarLagu`, `$daftarArtis`, `$daftarSection`, `daftarChordTersaring` | `$songs`, `$laguLagu`, `$items` |
| **Peta / Kamus / Lookup (Map / Assoc Array)** | `peta...` | `$petaJumlahPerTipe`, `$petaKonflik`, `petaStatusChord`, `petaBufferChord` | `$counts`, `$map`, `$lookup` |
| **Boolean — Status / Identitas** | `apakah...` | `$apakahAdmin`, `$apakahTabAktif`, `apakahMetronomBisu`, `apakahDownbeat` | `$isAdmin`, `$active`, `$muted` |
| **Boolean — Keberadaan** | `punya...` / `ada...` | `$punyaLagu`, `$adaPosisi`, `punyaPenempatanLengkap`, `adaBacking` | `$hasSongs`, `$hasPos` |
| **Boolean — Kebutuhan / Aksi** | `perlu...` | `$perluRegenerasiAudio`, `perluPenyelarasanAwal`, `perluBisukanBacking` | `$needsRegen`, `$shouldMute` |
| **Boolean — Proses Berlangsung** | `sedang...` | `sedangMemutar`, `sedangMemuat`, `sedangSimpanMeta`, `sedangMengirim` | `isPlaying`, `isLoading`, `submitting` |
| **Hitungan Spesifik / Terfilter** | `jumlah...` | `$jumlahAdmin`, `$jumlahLaguPublik`, `$jumlahChordTertunda`, `jumlahTermuat` | `$count`, `$pendingChords` |
| **Hitungan Keseluruhan** | `total...` | `$totalLagu`, `$totalPengguna`, `$totalArtis`, `totalAset` | `$allCount`, `$total` |
| **ID Tunggal** | `id...` | `$idLagu`, `$idSection`, `$idChord`, `$idBaris`, `idPenempatan` | `$songId`, `$sectionId`, `$id` |
| **Daftar ID** | `daftarId...` | `$daftarIdKategoriLagu`, `$daftarIdChordUnik`, `$daftarIdSinkron` | `$ids`, `$catIds` |
| **Query Builder** | `query...` | `$queryLagu`, `$queryArtis`, `$queryKategori`, `$queryPencarian` | `$query`, `$q`, `$kueriLagu` |
| **Input Tervalidasi** | `$inputTervalidasi` | `$inputTervalidasi` | `$validated`, `$validatedData` |
| **Data / Payload siap kirim/simpan** | `data...` / `payload...` | `$dataEditor`, `$dataPembaruan`, `$payloadModalPengguna`, `payloadSeret` | `$payload`, `$data`, `$updateData` |
| **Item Loop (`foreach` / `x-for`)** | `item...` (+ nama domain tunggal) | `$itemLagu`, `$itemKategori`, `$itemSection`, `itemPenempatan`, `itemBar` | `$s`, `$p`, `$cat`, `$line` |
| **Exception / Error** | `$galat` / `galat...` | `$galat`, `galatMeta`, `galatAudio`, `galatEditor` | `$e`, `$err`, `$exception` |
| **Modal Alpine** | `tampilModal...` / `modal...` | `tampilModalTambah`, `tampilModalEdit`, `tampilModalHapus`, `modalKonflik` | `showCreateModal`, `conflictModal` |

### C. Aturan Pembeda Wajib (Sangat Penting!)

Istilah teknis berbahasa Inggris yang diizinkan di Glosarium **TIDAK BOLEH berdiri sendiri** sebagai nama variabel. Selalu pasangkan dengan kata Indonesia atau awalan baku dari tabel di atas.

- **Benar:** `$queryLagu`, `$configAktif`, `$cacheChord`, `$paginatorData`, `$daftarSection`, `$idSection`, `$bufferAudio`, `$nilaiBpm`, `$offsetBaru`, `$payloadSeret`, `$pathAudioLama`, `anchorDasar`, `$diskTts`, `$modalKonflik`.
- **Salah:** `$query`, `$config`, `$cache`, `$paginator`, `$section`, `$buffer`, `$bpm`, `$offset`, `$payload`, `$path`, `$anchor`, `$disk`, `$modal`.
- **Satu-satunya pengecualian yang disetujui:** parameter **implicit route model binding** `{chord}` (`$chord` di `ChordController`) dan `{section}` (`$section` di `SongSectionController` & `LyricLineController`), karena placeholder route wajib cocok persis dengan nama parameter controller.

---

## 3. Glosarium Resmi Proyek (GLOSSARY)

Gunakan padanan berikut secara konsisten di seluruh kode baru agar satu konsep selalu memiliki nama yang sama.

### A. Istilah yang Wajib Tetap Bahasa Inggris *(harus dipasangkan dengan kata/awalan Indonesia)*

| Istilah Inggris | Contoh Pemakaian Benar di Kode | DILARANG Memakai Terjemahan Ini |
|---|---|---|
| `chord` | `$daftarChord`, `$itemChord`, `$idChord`, `petaStatusChord` | `kunci`, `akor` |
| `beat` | `$nomorBeat`, `nilaiBeat`, `$beatPerBar`, `beatSaatIni`, `beatGlobal` | `ketukan` *(untuk nama variabel)* |
| `bpm` | `$nilaiBpm`, `bpmLagu`, `bpmSesi` | `tempo` *(untuk variabel angka BPM)* |
| `offset` | `$offsetBaru`, `offsetBackingTrack`, `inputOffset` | `pergeseranWaktu` |
| `backingTrack` | `$urlBackingTrack`, `punyaBackingTrack`, `bufferBackingTrack` | `trekPengiring` |
| `countIn` | `mulaiCountIn`, `sedangCountIn`, `durasiCountInDetik` | `hitunganAwal` |
| `tts` | `$diskTts`, `$driverTts`, `$suaraTts`, `$teksTts` | — |
| `genre` / `mood` | `$daftarGenre`, `$itemGenre`, `$daftarMood`, `$itemMood` | `aliran`, `suasana` |
| `editor` / `player` | `$dataEditor`, `$modeEditor`, `editorSimple`, `editorBeat`, `playerChordSheet` | `penyunting`, `pemutar` |
| `modal` | `tampilModalTambah`, `tampilModalEdit`, `modalKonflik`, `bukaModalEdit` | `dialog` |
| `cache` | `$cacheChord`, `cacheTataLetak` | `tembolok` |
| `disk` | `$diskTts`, `$namaDisk`, `$namaDiskTts` | — |
| `buffer` | `petaBufferChord`, `bufferBackingTrack`, `ambilBufferAudio` | `penyangga` |
| `section` | `$daftarSection`, `$itemSection`, `$idSection`, `$querySection` | **`bagian`** |
| `bar` | `$barAwal`, `$barAkhirTerpakai`, `barGlobal`, `barLokal`, `daftarBar` | **`birama`** *(dalam nama variabel; di teks UI "Birama" tetap boleh)* |
| `query` | `$queryLagu`, `$queryArtis`, `$queryKategori`, `$queryPencarian` | **`kueri`** |
| `config` | `$configAktif`, `$configKustom`, `configPlayer`, `configAwal` | **`konfigurasi`** |
| `payload` | `$payloadModalPengguna`, `payloadSeret`, `nilaiPayloadOffset` | `muatan` |
| `path` | `$pathAudioLama`, `$pathDiagram`, `$pathTersimpan` | `jalur` *(untuk file path)* |
| `anchor` | `anchorDasar`, `daftarAnchor`, `anchorBacaY`, `hitungAnchorWaktu` | `jangkar` *(dalam nama variabel)* |
| `paginator` | `$paginatorData`, `:paginator-data` | **`paginasi`** |
| `transpose` / `semitone` | `transposeSaatIni`, `$langkahTranspose`, `$jumlahSemitone` | `geserNada`, `setengahNada` |

### B. Istilah yang Wajib Bahasa Indonesia

| Konsep Inggris | Istilah Baku ChordCue | Contoh Pemakaian |
|---|---|---|
| song / songs | `lagu` / `daftarLagu` | `$lagu`, `$daftarLagu`, `$totalLagu`, `$idLagu` |
| artist / artists | `artis` / `daftarArtis` | `$artis`, `$daftarArtis`, `$totalArtis`, `$namaArtis` |
| category / categories | `kategori` / `daftarKategori` | `$kategori`, `$daftarKategori`, `$tipeKategori` |
| location | `lokasi` | `$daftarLokasi`, `$itemLokasi` |
| user / users | `pengguna` / `daftarPengguna` | `$pengguna`, `$daftarPengguna`, `$penggunaAdmin` |
| line / lyric | `baris` / `lirik` | `$baris`, `$daftarBaris`, `$isiBaris`, `potonganLirik` |
| placement | `penempatan` | `$penempatan`, `$daftarPenempatan`, `idPenempatan` |
| pronunciation | `pelafalan` | `$pelafalan`, `$pembuatPelafalan`, `$teksPelafalan` |
| metronome | `metronom` | `gainMetronom`, `apakahMetronomBisu`, `bunyikanKlikMetronom` |
| visibility | `visibilitas` | `$visibilitasAktif`, `visibilitasLagu` |
| search keyword | `kataKunciPencarian` | `$kataKunciPencarian` |
| exception / error | `galat` | `$galat`, `galatMeta`, `pesanGalat` |
| conflict | `konflik` | `$petaKonflik`, `$konflikPosisi`, `modalKonflik` |
| response (HTTP / test) | `respons` | `$respons`, `responsHttp`, `dataRespons` |
| file (upload / test) | `berkas` | `namaBerkas`, `inputBerkas`, `$berkasMp3` |

---

## 4. Daftar Singkat Saat Menulis Fitur Baru

Sebelum commit kode baru, periksa 5 hal ini:
1. Apakah semua variabel baru memakai **`camelCase`** dan jelas (tidak ada 1–2 huruf)?
2. Apakah tidak ada istilah Inggris glosarium yang **berdiri sendiri** (`$query`, `$config`, `$section`, `$bar`, `$buffer`, dll.)?
3. Apakah nama kolom DB, relasi Eloquent, field `name=""`, key validasi, key JSON API, route name, dan config key tetap **Bahasa Inggris** sesuai skema?
4. Jika membuat variabel di Controller lalu diteruskan ke Blade (atau state di JS lalu dipakai di Blade), apakah namanya **persis sama** di kedua sisi?
5. Jika menambah route baru dengan implicit model binding, gunakan placeholder Bahasa Indonesia yang konsisten (`{lagu}`, `{artis}`, `{kategori}`, `{pengguna}`, `{baris}`, `{penempatan}`) atau `{chord}` / `{section}`.
