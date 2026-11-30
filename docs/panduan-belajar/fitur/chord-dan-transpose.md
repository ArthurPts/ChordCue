# Fitur 5 — Chord, Pustaka Chord & Algoritma Transpose

## Tujuan Pembelajaran

Setelah mempelajari modul ini, kamu mampu:

- Menelusuri halaman **Pustaka Chord** (`/chords`), pengelolaan CRUD Chord & Diagram oleh Admin (`ChordController`), dan pembersihan file lama lewat `deleteWithFiles()`.
- Membedah algoritma **ChordTransposer** (`app/Services/ChordTransposer.php`) baris demi baris: penguraian `root`, `suffix`, dan `bass`, pergeseran modular 12 semitone, serta pemilihan skala *sharp* (`#`) vs *flat* (`b`).
- Memahami bagaimana `SongTimelineController::show()` menggeser nada secara *read-only* dan otomatis membuat record chord baru (*on-demand*) beserta job audio TTS-nya.

## Prasyarat

- Memahami model `Chord` dan `ChordDiagram` ([Bab 05](../05-database-dan-relasi.md)) serta timeline JSON ([fitur/timeline-dan-beat.md](timeline-dan-beat.md)).

---

## 1. Pengenalan Konsep: Anatomi Simbol Chord & Transpose 12 Semitone

> **Analogi Tangga Nada Melingkar:**
> Dalam musik Barat ada **12 langkah nada** (*semitone*) yang berulang melingkar seperti angka jam 12:
> `0:C → 1:C#/Db → 2:D → 3:D#/Eb → 4:E → 5:F → 6:F#/Gb → 7:G → 8:G#/Ab → 9:A → 10:A#/Bb → 11:B → (kembali ke 0:C)`.
> Saat kamu menekan **Transpose +2** pada chord `F#m7/C#`:
> 1. **Root** (`F#`, posisi `6`) digeser `+2` menjadi `7+1 = 8` → `G#`.
> 2. **Suffix** (`m7` — jenis/warna chord) **tidak berubah**.
> 3. **Bass** (`C#`, posisi `1`) digeser `+2` menjadi `3` → `D#`.
> Hasilnya menjadi **`G#m7/D#`** — tanpa mengubah data lagu di database!

---

## 2. Peta Lokasi File

| Path | Baris Kunci | Fungsi |
|---|---|---|
| `app/Services/ChordTransposer.php` | L21–205 | Pemecah notasi chord, pergeser semitone mod 12, ekstraksi root |
| `app/Http/Controllers/ChordController.php` | L18–169 | Halaman `/chords` (25/hal), tambah/ubah/hapus chord & diagram oleh Admin |
| `app/Http/Controllers/SongTimelineController.php` | L70–135 | Transpose `default_key`, transpose tiap placement, buat chord *on-demand* & dispatch TTS |
| `app/Models/Chord.php` & `ChordDiagram.php` | L47–103 & L40–51 | Accessor `audio_url`, `diagram_url`, serta `deleteWithFiles()` |
| `resources/views/chords/index.blade.php` | L1–208 | Grid 5 kolom (25/hal), search bar `q`, panel preview sticky kanan |
| `resources/views/components/chords/*.blade.php` | 4 komponen | `chord-card`, `chord-diagram`, `create-chord-modal`, `edit-chord-modal` |

---

## 3. Bedah Kode Line-by-Line: `ChordTransposer`

**File:** `app/Services/ChordTransposer.php`  
**Lokasi:** Baris 90–204

```php
    public function transpose(string $chordName, int $semitones): string
    {
        $trimmedName = trim($chordName);
        if ($trimmedName === '' || $semitones === 0) {
            return $trimmedName;
        }

        $parsed = $this->parseChord($trimmedName);
        if ($parsed === null) {
            return $trimmedName;
        }

        $transposedRoot = $this->shiftNote($parsed['root'], $semitones);

        $result = $transposedRoot . $parsed['suffix'];

        if ($parsed['bass'] !== null) {
            $transposedBass = $this->shiftNote($parsed['bass'], $semitones);
            $result .= '/' . $transposedBass;
        }

        return $result;
    }
```

### Membedah `parseChord()` (L146–179) dan `shiftNote()` (L188–204)

```php
    public function parseChord(string $chordName): ?array
    {
        if ($chordName === '') {
            return null;
        }

        // Cek pemisah bass slash chord '/'
        $parts = explode('/', $chordName, 2);
        $mainChord = $parts[0];
        $bassPart = isset($parts[1]) && trim($parts[1]) !== '' ? trim($parts[1]) : null;

        // Cocokkan nada akar: Huruf A-G diikuti opsional # atau b
        if (!preg_match('/^([A-G][#b]?)(.*)$/', $mainChord, $matches)) {
            return null;
        }

        $root = $matches[1];
        $suffix = $matches[2];

        // Validasi bass jika ada
        $bass = null;
        if ($bassPart !== null) {
            if (!preg_match('/^([A-G][#b]?)$/', $bassPart, $bassMatches)) {
                return null;
            }
            $bass = $bassMatches[1];
        }

        return [
            'root'   => $root,
            'suffix' => $suffix,
            'bass'   => $bass,
        ];
    }

    private function shiftNote(string $note, int $semitones): string
    {
        if (!isset($this->noteIndices[$note])) {
            return $note;
        }

        $currentIndex = $this->noteIndices[$note];
        $newIndex = ($currentIndex + ($semitones % 12) + 12) % 12;

        $useFlat = str_contains($note, 'b');
        $scale = $useFlat ? $this->flatScale : $this->sharpScale;

        return $scale[$newIndex];
    }
```

| Baris | Penjelasan Pemula |
|---|---|
| 153 | `explode('/', $chordName, 2)` membagi teks maksimal menjadi 2 bagian di garis miring pertama: bagian kiri chord utama, bagian kanan nada bass. |
| 158 | Regex `/^([A-G][#b]?)(.*)$/` menangkap grup 1 (`root`: huruf kapital A–G + opsional `#` atau `b`) dan grup 2 (`suffix`: semua karakter sisanya seperti `m7`, `maj9`, `7#5`). Jika chord diawali huruf kecil atau angka tidak dikenal, ia mengembalikan `null` sehingga `transpose()` membiarkannya apa adanya. |
| 168 | Memastikan bagian kanan `/` benar-benar nada tunggal `[A-G][#b]?` (bukan angka seperti `6/9`). Bila tidak valid, `parseChord` mengembalikan `null`. |
| 197 | **Rumus aman modulo negatif:** `($currentIndex + ($semitones % 12) + 12) % 12`. Mengapa ditambah `+ 12` sebelum `% 12`? Karena di PHP hasil `-2 % 12` adalah `-2` (bukan `10`!). Penambahan `+ 12` menjamin hasil selalu `0..11`. |
| 200–201 | Jika nada asal mengandung `'b'` (seperti `Bb`, `Eb`), hasilnya memilih `$flatScale` (`Bb + 2 = C`, `F` menjadi `G`, `C - 1` dari `Db` menjadi `C`, `Eb + 1` menjadi `E`, `Bb + 1` menjadi `B`, `C` dari `Bb` tetap memakai tangga yang sesuai). |

---

## 4. Bedah Kode: Pustaka Chord & Penggantian Diagram (`ChordController.php`)

- **Validasi Create & Update (`ChordController.php` L51–119):**
  - `name`: wajib unik di tabel `chords` (pada `update()`, memakai `Rule::unique('chords', 'name')->ignore($chord->id)`).
  - `pronunciation`: wajib diisi dan dibatasi regex `/^[A-Za-z0-9 ]+$/` (hanya huruf, angka, spasi tanpa tanda baca agar dibaca alami oleh TTS).
  - `diagram`: opsional (`nullable`), tipe `image`, ekstensi `jpeg,png,jpg,svg`, maksimal ukuran diambil dari `config('chordcue.chord_diagram_max_mb', 2)` (`2048` KB).
- **Saat Admin mengganti gambar diagram (`ChordController.php` L138–147):**
  ```php
  if ($request->hasFile('diagram')) {
      $path = $request->file('diagram')->store('chords/diagrams', 'public');
      foreach ($chord->diagrams as $oldDiagram) {
          $oldDiagram->deleteWithFiles();
      }
      ChordDiagram::create([
          'chord_id' => $chord->id,
          'file_path' => $path,
      ]);
  }
  ```
  File diagram baru disimpan dulu, lalu semua diagram lama dihapus lewat `deleteWithFiles()` (yang menjaga agar file placeholder default `No_Image_Available.jpg` tidak ikut terhapus dari disk!).
- **Saat Admin mengubah `name` atau `pronunciation` (L114–136):**
  File audio MP3 lama dihapus, `chords.file_path` di-reset ke `null`, dan `GenerateChordAudio::dispatch($chord->id, true)` dijalankan ulang.

---

## 5. Simulasi Nyata: Transpose ke Chord Baru di Player (`SongTimelineController::show` L105–134)

1. Lagu memakai chord `A` (`C` di transpose `+1` → tidak, mis. `A` di transpose `+2` → `B`, atau `Cadd9` di transpose `+2` → **`Dadd9`**).
2. Di `SongTimelineController::show()` (L110): `Chord::where('name', 'Dadd9')->first()` menghasilkan `null` (belum ada di tabel `chords`).
3. Baris 113–118: `PronunciationGenerator::generate('Dadd9')` menghasilkan `"D add sembilan"`, lalu sistem langsung membuat baris baru di tabel `chords` (`name='Dadd9'`, `pronunciation='D add sembilan'`, `file_path=null`).
4. Baris 126: `GenerateChordAudio::dispatch($chordModel->id)` mengirim tugas ke tabel `jobs`.
5. Jika worker belum selesai saat response dikembalikan, JSON berisi `'audio_ready' => false` dan `'pending_chords' => N` sehingga Player masuk ke mode *polling*.

---

## 6. Error & Debugging

- **Menghapus chord yang masih dipakai lagu:** `Chord::deleteWithFiles()` melempar `DomainException` yang ditangkap `ChordController::destroy()` (L164–166) dan menampilkan flash error tanpa menghapus record.
- **Pencarian huruf kecil/simbol aneh pada `pronunciation`:** Modal Tambah/Edit (`create-chord-modal.blade.php` & `edit-chord-modal.blade.php`) memfilter input di UI sambil server memvalidasi `regex:/^[A-Za-z0-9 ]+$/`.
- **Perbedaan dengan Spesifikasi:** Fitur filter chord dasar di Pustaka Chord (`?root=...` memakai `ChordTransposer::extractRoot()`) baru tersedia sebagai method service & unit test (`MusicServicesTest`), belum dipasang di query filter `ChordController::index()`.

---

## 7. Latihan & Kuis

### Latihan
1. **Dasar:** Hitung hasil `ChordTransposer::transpose('G/B', -2)` dengan menelusuri indeks `$noteIndices`.
2. **Menengah:** Buka `app/Http/Controllers/ChordController.php` L18–43 dan cek bagaimana chord yang terpilih (`?selected=...`) ditentukan jika parameter tidak dikirim.

### Kuis
1. Mengapa rumus `shiftNote()` di `ChordTransposer.php` L197 menulis `($currentIndex + ($semitones % 12) + 12) % 12` dan bukan `$currentIndex + $semitones` saja?
2. Bagaimana `SongTimelineController::show()` mencegah pembuatan chord duplikat atau query berulang ketika chord `Am` muncul 15 kali di satu lagu?

#### Kunci Jawaban
1. **Latihan 1:** `G` (`7`) `- 2 = 5` (`F`), `B` (`11`) `- 2 = 9` (`A`) → **`F/A`**.
2. **Latihan 2:** Controller mengecek apakah `?selected` ada di koleksi hasil paginasi atau DB; jika tidak, ia memilih item pertama pada halaman saat ini (`$chords->first()`).
3. **Kuis 1:** Untuk membungkus angka secara melingkar `0..11` baik untuk pergeseran positif (`+1..+11`) maupun negatif (`-1..-11`), karena operator `%` PHP dapat menghasilkan angka negatif tanpa penambahan `+ 12`.
4. **Kuis 2:** Controller memakai array `$chordCache[$targetChordName]` (L87, L105, L133) selama iterasi semua section/line/placement.

---

## Rangkuman & Checklist

- `ChordTransposer` mengurai chord jadi `root + suffix + bass` dan menggeser dalam skala 12 semitone secara *read-only* tanpa mengubah lagu asli.
- `ChordController` mengelola Pustaka Chord (25/hal), validasi ukuran diagram (`chord_diagram_max_mb`), dan pembersihan file melalui `deleteWithFiles()`.

- [ ] Saya dapat menjelaskan algoritma `parseChord()` dan `shiftNote()` di `ChordTransposer`.
- [ ] Saya mengerti bagaimana chord hasil transpose dibuat otomatis *on-demand* dan masuk antrean TTS.
- [ ] Saya mengetahui mengapa `Chord::deleteWithFiles()` menolak penghapusan chord yang sedang dipakai.
