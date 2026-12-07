# Fitur 4 — Timeline JSON & Algoritma *Beat Grid*

## Tujuan Pembelajaran

Setelah mempelajari modul ini, kamu mampu:

- Membedah algoritma **Beat Grid Berlapis** di `app/Services/BeatGridBuilder.php` (backend) dan `resources/js/alpine/beat-editor.js` (frontend) beserta aturan penomoran bar global.
- Memahami bagaimana `SongTimelineController::show()` menyusun payload JSON untuk Player (menggabungkan section, baris, placement lengkap/parsial, nada dasar, backing track, transpose, dan kesiapan audio).
- Menjelaskan perbedaan antara placement untuk tampilan lirik (`position !== null`) dan placement yang dijadwalkan di mesin audio (`start_beat !== null`).

## Prasyarat

- Memahami Simple & Beat Editor ([fitur/editor-lagu.md](editor-lagu.md)) dan relasi database ([Bab 05](../05-database-dan-relasi.md)).

---

## 1. Pengenalan Konsep: Bagaimana Garis Lirik Menjadi Kotak Ketukan?

> **Analogi Penggaris Baris Lagu:**
> Satu lagu terdiri dari banyak baris lirik, tetapi **ketukan musik (`start_beat`) terus berjalan berurutan dari ketukan ke-1 sampai selesai**, tidak direset ke 1 di setiap ganti baris lirik! Misalnya Baris 1 memakai ketukan 1–8 (Bar 1 dan Bar 2), maka Baris 2 melanjutkan mulai ketukan 9 (Bar 3), lalu selalu diberi **1 bar kosong ekstra di belakang** agar pengguna punya tempat baru untuk meletakkan chord di baris tersebut.

---

## 2. Peta Lokasi File

| Path | Peran |
|---|---|
| `app/Services/BeatGridBuilder.php` (L1–101) | Pembentuk grid birama di sisi server (untuk render awal Blade Beat Editor) |
| `resources/js/alpine/beat-editor.js` (L10–90) | Pembentuk grid birama identik di sisi JavaScript (agar reaktif tiap kali chord ditambah/dipindah tanpa reload!) |
| `app/Http/Controllers/SongTimelineController.php` (L1–201) | Penyedia endpoint JSON `GET /songs/{lagu}/timeline?transpose=N` |
| `tests/Feature/BeatEditorTest.php` & `tests/js/beat-grid.test.mjs` | Pengujian keselarasan algoritma `barOfBeat`/`buildForSections` (PHP) & `barDariBeat`/`bangunGridBeat` (JS) |

---

## 3. Bedah Kode Line-by-Line: `BeatGridBuilder::buildForSections()`

**File:** `app/Services/BeatGridBuilder.php`  
**Lokasi:** Baris 34–99

```php
    public function buildForSections(array $dataSection, int $beatPerBar): array
    {
        $beatPerBarAman = max(1, $beatPerBar);
        $barTertinggiTerpakai = 0;
        $petaGridBaris = [];

        foreach ($dataSection as $itemSection) {
            foreach ($itemSection['lines'] as $itemBaris) {
                $penempatanPerBeat = [];

                foreach ($itemBaris['placements'] as $itemPenempatan) {
                    if ($itemPenempatan['start_beat'] !== null) {
                        $angkaBeat = (int) $itemPenempatan['start_beat'];
                        $penempatanPerBeat[$angkaBeat] = $itemPenempatan;
                    }
                }

                if (count($penempatanPerBeat) > 0) {
                    $daftarKunciBeat = array_keys($penempatanPerBeat);
                    $beatMinimum = min($daftarKunciBeat);
                    $beatMaksimum = max($daftarKunciBeat);
                    $barAwal = $this->barOfBeat($beatMinimum, $beatPerBarAman);
                    $barAkhirTerpakai = $this->barOfBeat($beatMaksimum, $beatPerBarAman);
                } else {
                    $barAwal = $barTertinggiTerpakai + 1;
                    $barAkhirTerpakai = $barAwal - 1;
                }

                $daftarBar = [];
                $barAkhirTampil = $barAkhirTerpakai + 1;

                for ($barGlobal = $barAwal; $barGlobal <= $barAkhirTampil; $barGlobal++) {
                    $barLokal = $barGlobal - $barAwal + 1;
                    $daftarBeat = [];

                    for ($beatDalamBar = 1; $beatDalamBar <= $beatPerBarAman; $beatDalamBar++) {
                        $beatGlobal = ($barGlobal - 1) * $beatPerBarAman + $beatDalamBar;
                        $daftarBeat[] = [
                            'beat_global' => $beatGlobal,
                            'beat_in_bar' => $beatDalamBar,
                            'is_downbeat' => $beatDalamBar === 1,
                            'placement'   => $penempatanPerBeat[$beatGlobal] ?? null,
                        ];
                    }

                    $daftarBar[] = [
                        'bar_global'        => $barGlobal,
                        'bar_lokal'         => $barLokal,
                        'is_empty_trailing' => $barGlobal === $barAkhirTampil,
                        'beats'             => $daftarBeat,
                    ];
                }

                if ($barAkhirTerpakai > $barTertinggiTerpakai) {
                    $barTertinggiTerpakai = $barAkhirTerpakai;
                }
```

### Penjelasan Baris demi Baris

| Baris | Penjelasan |
|---|---|
| 36–37 | `$beatPerBarAman` memastikan jumlah ketukan per bar minimal `1` (mencegah pembagian dengan nol). `$barTertinggiTerpakai` melacak nomor bar tertinggi yang pernah terpakai hingga baris sebelumnya. |
| 44–49 | Mengumpulkan hanya placement pada baris ini yang sudah punya angka `start_beat` ke dalam peta `[$angkaBeat => $itemPenempatan]`. |
| 51–56 | **Jika baris punya chord ber-beat:** Cari beat terkecil (`$beatMinimum`) dan terbesar (`$beatMaksimum`), lalu hitung `barAwal = ceil(beatMinimum / B)` dan `barAkhirTerpakai = ceil(beatMaksimum / B)`. |
| 57–60 | **Jika baris belum punya chord ber-beat:** Baris otomatis dimulai pada bar berikutnya (`$barTertinggiTerpakai + 1`), dan `$barAkhirTerpakai = $barAwal - 1` sehingga `barAkhirTampil = barAwal` (menampilkan tepat 1 bar kosong awal!). |
| 63 | **Selalu tambah 1 bar kosong di akhir** (`$barAkhirTampil = $barAkhirTerpakai + 1`), ditandai `'is_empty_trailing' => true`, agar user selalu bisa menggeser lagu maju tanpa tombol "Tambah Bar" manual. |
| 70 | **Rumus Beat Global:** `($barGlobal - 1) * $beatPerBarAman + $beatDalamBar`. Contoh pada 4/4 untuk Bar Global 3 Beat 2: `(3 - 1) * 4 + 2 = 10`. |
| 87–89 | Memperbarui `$barTertinggiTerpakai` sehingga baris berikutnya selalu berlanjut setelah bar terakhir yang terisi. |

*(Catatan: Logika yang persis sama juga ditulis ulang di `resources/js/alpine/beat-editor.js` L23–90 agar browser langsung menghitung ulang grid saat user drop/hapus chord tanpa perlu me-reload halaman dari server!)*

---

## 4. Bedah Kode Endpoint Timeline (`app/Http/Controllers/SongTimelineController.php` L55–68)

Endpoint `GET /songs/{lagu}/timeline?transpose=N` menyiapkan JSON yang dikonsumsi langsung oleh `player.js`:

```php
        $lagu->loadMissing(['artist', 'sections' => function ($querySection) {
            $querySection->orderBy('sequence');
            $querySection->with(['lines' => function ($queryBaris) {
                $queryBaris->orderBy('line_number');
                $queryBaris->with(['placements' => function ($queryPenempatan) {
                    // Tampilkan semua placement yang sudah memiliki position di lirik (walau start_beat belum diatur)
                    $queryPenempatan->whereNotNull('position')
                        ->orderBy('position')
                        ->orderByRaw('CASE WHEN start_beat IS NULL THEN 1 ELSE 0 END')
                        ->orderBy('start_beat')
                        ->with('chord');
                }]);
            }]);
        }]);
```

- **Perhatikan detail aktual (berbeda dari catatan lama di spec):**
  1. Di baris 61, controller memuat semua placement dengan `whereNotNull('position')` — jadi chord yang baru ditaruh di Simple Editor (`position` terisi, `start_beat = null`) **tetap ikut ditampilkan di sheet Player**.
  2. Namun pada baris 141 (`if ($chordTerresolusi && $itemPenempatan->start_beat !== null)`), controller **hanya menghitung `audio_ready` dan `pending_chords` untuk placement yang memiliki `start_beat`**, karena hanya chord ber-`start_beat` yang dijadwalkan untuk dibacakan oleh `MesinAudio`!
  3. Di baris 180–198, JSON yang dikembalikan berbentuk:
     - `song`: `{ id, title, artist, key, bpm, time_signature: { numerator, denominator }, backing_track, backing_track_offset }`
     - `transpose`: integer `-11..11`
     - `audio_ready`: boolean (`$apakahAudioSiap = ($jumlahChordTertunda === 0)`)
     - `pending_chords`: jumlah chord unik ber-`start_beat` yang `audio_url`-nya masih `null`
     - `sections`: array `name` + `lines` (`id`, `content`, `placements`)

---

## 5. Simulasi Input & Output `BeatGridBuilder`

Misal birama `4/4` (`$beatPerBar = 4`):
- **Baris 1** punya chord pada `start_beat = 1` dan `start_beat = 7`:
  - `$barAwal = ceil(1/4) = 1`, `$barAkhirTerpakai = ceil(7/4) = 2`, `$barAkhirTampil = 3`.
  - Maka Baris 1 merender **Bar Global 1, 2, dan 3** (Bar 3 kosong sebagai *trailing bar*). `$barTertinggiTerpakai` menjadi `2`.
- **Baris 2** masih kosong (0 placement ber-beat):
  - `$barAwal = 2 + 1 = 3`, `$barAkhirTerpakai = 2`, `$barAkhirTampil = 3`.
  - Maka Baris 2 merender **1 bar kosong mulai dari Bar Global 3** (Beat 9–12).
- Begitu user mengisi Beat 11 pada Baris 2, `$barAkhirTerpakai` Baris 2 naik jadi `3` sehingga otomatis muncul Bar Global 4 kosong di ujung Baris 2, dan Baris 3 bergeser ke Bar Global 4!

---

## 6. Error & Debugging

- **Bar di Beat Editor tidak bergeser setelah drop chord:** Periksa apakah `this.daftarSection` di Alpine `editorBeat` diperbarui dengan struktur object placement yang punya `start_beat` integer (bukan string atau `undefined`), agar getter `petaGridBeat` terpicu ulang.
- **Lagu dengan lirik tampil di Player tetapi tidak membunyikan aba-aba chord:** Cek respons JSON `/songs/{lagu}/timeline` pada field `placements` — pastikan `start_beat` tidak `null` (artinya belum ditempatkan di Beat Editor).

---

## 7. Latihan & Kuis

### Latihan
1. **Dasar:** Buka `tests/js/beat-grid.test.mjs` dan jalankan hanya file tes tersebut dengan `node --test tests/js/beat-grid.test.mjs`.
2. **Menengah:** Hitung manual dengan rumus `($barGlobal - 1) * $beatPerBarAman + $beatDalamBar`: pada birama `3/4` (`$beatPerBarAman = 3`), berapa nilai `beat_global` untuk Bar Global 4, Beat ke-2?

### Kuis
1. Mengapa `BeatGridBuilder` harus ada di PHP (`BeatGridBuilder.php`) **sekaligus** di JavaScript (`beat-editor.js`)?
2. Di `SongTimelineController::show()`, mengapa placement yang `start_beat`-nya `null` tidak dimasukkan ke perhitungan `pending_chords`?

#### Kunci Jawaban
- **Latihan 2:** `(4 - 1) * 3 + 2 = 11`.
- **Kuis 1:** Versi PHP merender HTML grid awal saat halaman Beat Editor pertama kali dimuat dari server, sedangkan versi JavaScript (`petaGridBeat`) menghitung ulang kotak-kotak birama secara instan di browser setiap kali pengguna melakukan drag/drop atau release chord tanpa reload halaman.
- **Kuis 2:** Karena `MesinAudio` hanya menjadwalkan bunyi aba-aba TTS untuk placement yang memiliki `start_beat`. Chord yang baru memiliki `position` hanya ditampilkan secara visual di atas lirik.

---

## Rangkuman & Checklist

- `BeatGridBuilder` memelihara kesinambungan nomor beat global lintas baris lirik dan selalu menyisakan 1 *empty trailing bar*.
- `SongTimelineController::show()` menyusun payload JSON lengkap untuk Player termasuk transpose dan status kesiapan audio.

- [ ] Saya dapat menghitung `barOfBeat` dan `beat_global` pada berbagai birama (`4/4`, `3/4`, `6/8`).
- [ ] Saya mengerti mengapa `SongTimelineController` membedakan `position !== null` (tampil) dan `start_beat !== null` (diputar & dicek `audio_ready`).
