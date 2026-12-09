# Fitur 3 — Editor Lagu (*Simple Editor*, *Beat Editor*, dan *Audio Referensi*)

## Tujuan Pembelajaran

Setelah mempelajari modul ini, kamu mampu:

- Menjelaskan perbedaan fungsi **Simple Editor** (berbasis indeks karakter `position`) dan **Beat Editor** (berbasis ketukan global `start_beat`) beserta independensi keduanya.
- Menelusuri operasi AJAX CRUD Section, Baris Lirik, dan Penempatan Chord (termasuk kasus teks lirik memendek dan *conflict `409`* dengan opsi `force: true`).
- Memahami alur unggah/hapus *backing track* MP3, pratinjau `<audio>`, serta penyimpanan *offset* milidetik (`0.000` detik) di `SongAudioController` dan `editor-shared.js`.

## Prasyarat

- Memahami model `SongSection`, `LyricLine`, `ChordPlacement` ([Bab 05](../05-database-dan-relasi.md)) dan mixin `editor-shared.js` ([Bab 08](../08-frontend-dan-interaksi.md)).

---

## 1. Pengenalan Konsep: Mengapa Ada Dua Mode Editor?

> **Analogi Naskah Kertas vs Kertas Ketukan:**
> - **Simple Editor** seperti menaruh stiker nama chord tepat di atas **huruf tertentu** pada lirik (misalnya chord `Am` di atas huruf `'K'` indeks `0`). Ini berguna agar tampilan chord sheet di layar rapi mengikuti teks lirik.
> - **Beat Editor** seperti menaruh chord pada **kotak ketukan musik** (misalnya ketukan ke-`5` = Bar 2 Beat 1). Mesin audio Player membutuhkan angka ketukan ini agar tahu kapan harus membunyikan aba-aba TTS.
> Kedua koordinat tersebut (`position` dan `start_beat`) disimpan di satu baris tabel `chord_placements`, tetapi **dapat diatur dan dihapus secara terpisah**!

---

## 2. Peta Lokasi File

| Lapisan | File & Baris Kunci | Fungsi |
|---|---|---|
| **Blade** | `resources/views/songs/editor-simple.blade.php` (L1–320) | Tampilan drag-and-drop ke huruf, inline edit section & lirik |
| **Blade** | `resources/views/songs/editor-beat.blade.php` (L1–210) | Tampilan grid birama per baris + slot beat interaktif |
| **Blade Partial** | `resources/views/songs/partials/editor-top-panel.blade.php` (L1–499) | Panel metadata lagu, upload & preview MP3, kontrol offset & switch mode |
| **Blade Partial** | `resources/views/songs/partials/editor-chord-sidebar.blade.php` (L1–84) | Daftar chord library draggable + panel *unused placements* |
| **Alpine JS** | `resources/js/alpine/simple-editor.js` (L1–410) | Drag/drop huruf (`position`), CRUD section & line |
| **Alpine JS** | `resources/js/alpine/beat-editor.js` (L1–388) | Grid birama (`bangunGridBeat`), drag/drop beat (`start_beat`), `lepasBeat()` |
| **Alpine JS** | `resources/js/alpine/editor-shared.js` (L1–455) | State bersama metadata, `simpanMetadata()`, `ubahPratinjauAudio()`, `simpanOffset()` |
| **Controller** | `app/Http/Controllers/ChordPlacementController.php` (L1–396) | `store`, `update`, `release`, `destroy` dengan transaksi terkunci |
| **Controller** | `app/Http/Controllers/SongSectionController.php` & `LyricLineController.php` | CRUD Section & Line + perapian nomor urut + penanganan placement terpotong |
| **Controller** | `app/Http/Controllers/SongAudioController.php` (L1–159) | Upload MP3, hapus MP3, update `backing_track_offset` |

---

## 3. Diagram Alur Drop Chord & Penanganan Konflik

```mermaid
flowchart TD
    A["User drag chord dari Sidebar atau slot lain"] --> B{"Mode Editor?"}
    B -->|"Simple Editor"| C["Drop di slot huruf charIndex -> target position"]
    B -->|"Beat Editor"| D["Drop di kotak beatGlobal -> target start_beat"]
    C --> E["AJAX POST /lines/{baris}/placements atau PATCH /placements/{penempatan}"]
    D --> E
    E --> F["ChordPlacementController::store/update dalam DB::transaction(lockForUpdate)"]
    F -->|"Bentrok tanpa force=true"| G["HTTP 409 Conflict -> Tampilkan modal konfirmasi"]
    G -->|"User klik Timpa"| H["Kirim ulang request dengan force: true"]
    H --> I["Hapus placement lama + simpan yang baru -> 200/201 JSON"]
    F -->|"Aman / tidak bentrok"| I
    I --> J["Alpine perbarui array daftarSection & placements secara reaktif"]
```

---

## 4. Bedah Kode Line-by-Line

### A. Menangani Teks Lirik yang Memendek (`LyricLineController.php` L129–142)

Bayangkan sebuah baris `"Kau begitu sempurna"` memiliki chord `G` pada `position = 15`. Lalu user mengedit liriknya menjadi `"Kau"` (panjang hanya 3 karakter, indeks `0..2`). Posisi `15` sekarang berada di luar teks! Lihat cara backend menanganinya:

**File:** `app/Http/Controllers/LyricLineController.php`  
**Lokasi:** Baris 129–142

```php
            if (array_key_exists('content', $inputTervalidasi)) {
                $panjangBaru = mb_strlen($baris->content, 'UTF-8');
                $daftarPenempatan = $baris->placements()->get();

                foreach ($daftarPenempatan as $itemPenempatan) {
                    if ($itemPenempatan->position !== null && (int) $itemPenempatan->position >= $panjangBaru) {
                        if ($itemPenempatan->start_beat === null) {
                            $itemPenempatan->delete();
                        } else {
                            $itemPenempatan->update(['position' => null]);
                        }
                    }
                }
            }
```

| Baris | Penjelasan |
|---|---|
| 130 | `mb_strlen(..., 'UTF-8')` menghitung panjang karakter secara akurat (termasuk karakter multi-byte UTF-8, lebih aman daripada `strlen`). |
| 131–134 | Memeriksa seluruh placement di baris tersebut untuk mencari chord yang indeks hurufnya (`position`) berada di luar panjang teks baru (`>= $panjangBaru`). |
| 135–140 | **Aturan cerdas:** Jika chord itu **belum punya `start_beat`**, ia tidak berguna lagi sehingga dihapus total. Sebaliknya jika chord itu **sudah punya `start_beat`**, server hanya mengosongkan `position = null` agar waktu ketukannya di Beat Editor tidak hilang! Placement tersebut lalu muncul di daftar *Unused Placements* sidebar agar bisa ditaruh kembali ke huruf. |

### B. Melepas Koordinat secara Independen (`ChordPlacementController.php` L328–371)

```php
    public function release(Request $request, ChordPlacement $penempatan): JsonResponse
    {
        $penempatan->loadMissing('lyricLine.section.song');
        Gate::authorize('update', $penempatan->lyricLine->section->song);

        $inputTervalidasi = $request->validate([
            'coordinate' => ['required', 'in:position,start_beat'],
        ]);

        $koordinatDilepas = $inputTervalidasi['coordinate'];
        $penempatan->load('chord');
        $penempatan->{$koordinatDilepas} = null;

        $apakahDihapus = ($penempatan->position === null && $penempatan->start_beat === null);
        if ($apakahDihapus) {
            $penempatan->delete();
        } else {
            $penempatan->save();
        }
```

- Pada Beat Editor (`beat-editor.js` L355–376), saat user melepas chord dari grid beat, browser memanggil `POST /placements/{penempatan}/release` dengan `{ coordinate: 'start_beat' }`. Baris 344 memakai properti dinamis `$penempatan->{$koordinatDilepas} = null;` sehingga `start_beat` menjadi `NULL` sedangkan `position`-nya tetap utuh di Simple Editor; bila kedua koordinat menjadi `null`, record *orphan* langsung dihapus (`'deleted' => true`).

### C. Validasi Upload MP3 & Offset Audio (`SongAudioController.php` L33–47 & L128–146)

```php
        $inputTervalidasi = $request->validate([
            'backing_track' => [
                'required',
                'file',
                'mimes:mp3',
                'max:' . $maksUkuranKb,
            ],
            'offset' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999.999',
                'regex:/^\d+(\.\d{1,3})?$/',
            ],
        ]);
```

- **Fakta penting audit:**
  1. Validasi menerima `mimes:mp3` dengan batas dari `config('chordcue.backing_track_max_mb', 15)` (15 MB = `15360` KB), selaras dengan `SPESIFIKASI_SISTEM_ChordCue.md` §5.5.
  2. Validasi offset menerima `numeric`, `min:0`, `max:999.999` (sesuai presisi `DECIMAL(6,3)`), dan `regex:/^\d+(\.\d{1,3})?$/` (maksimal 3 desimal milidetik), lalu disimpan dengan `round((float) $inputTervalidasi['offset'], 3)`.

---

## 5. Simulasi Nyata: Memindahkan Chord dari Beat 1 ke Beat 5

1. Di `/songs/1/editor/beat`, user menyeret chip chord `C` (`placement_id=12`, saat ini `position=0, start_beat=1`) dari kotak `Beat 1` ke kotak kosong `Beat 5`.
2. `@drop="saatJatuhDiBeat($event, itemBaris, selBeat.beatGlobal)"` di `editor-beat.blade.php` memanggil `saatJatuhDiBeat()` di `beat-editor.js` (L212–230) yang membaca `payloadSeret.tipe === 'beat-placement'`, lalu memanggil `kirimPindahPenempatanBeat(itemBaris, 12, 'C', 5, false)`.
3. Browser mengirim `PATCH /placements/12` dengan payload `{"start_beat": 5, "force": false}`.
4. `ChordPlacementController::update()` mengunci baris lagu → memastikan `start_beat = 5` tidak dipakai placement lain → mengupdate kolom `start_beat = 5` (membiarkan `position = 0` apa adanya!) → membalas `200 OK` JSON.
5. Alpine memperbarui array `daftarSection` lokal dan `petaGridBeat` otomatis menggambar ulang chord `C` di Beat 5 (Bar 2, ketukan ke-1).

---

## 6. Error & Debugging Editor

- **Error `422`: *"Posisi huruf melebihi panjang teks baris lirik"*** — Terjadi bila UI mencoba drop ke indeks karakter `>= mb_strlen($baris->content, 'UTF-8')`. Periksa `bisaJatuhDiBaris()` atau sinkronisasi state `itemBaris.content`.
- **Saat pindah chord ke posisi yang berbenturan di kedua koordinat (`position` dan `start_beat` sekaligus):** Pada `ChordPlacementController::store()` (L75–114) dan `update()` (L223–266), kedua konflik dikumpulkan secara independen ke `$petaKonflik`/`$daftarKonflik`, dikembalikan bersama lewat field `conflicts` saat HTTP `409`, dan keduanya dihapus secara atomik saat `force=true`.
- **Preview Audio di Editor tidak berbunyi:** Periksa `this.galatAudio` di `editor-shared.js` L303; pastikan `php artisan storage:link` aktif dan browser mengizinkan pemutaran audio setelah klik tombol.

---

## 7. Latihan & Kuis

### Latihan
1. Buka `app/Http/Controllers/SongSectionController.php` L148–175 (`destroy`) dan jelaskan mengapa kode tersebut mengurutkan ulang `sequence` section yang tersisa setelah satu section dihapus.
2. Buka `resources/js/alpine/editor-shared.js` L398–425 dan lihat bagaimana `saatInputOffsetDiketik()` memakai `setTimeout(..., 400)` (*debounce*) agar tidak membanjiri server dengan request setiap tombol keyboard ditekan.

### Kuis
1. Apa yang terjadi jika user menyeret chord yang **sudah punya `start_beat`** dari Baris 1 ke slot huruf di Baris 2 pada Simple Editor? (Cek `bisaJatuhDiBaris` di `simple-editor.js` L249–257!)
2. Mengapa method `ChordPlacementController::destroy()` menghapus placement secara penuh, berbeda dengan `release()`?

#### Kunci Jawaban
1. `bisaJatuhDiBaris(idBaris)` di `simple-editor.js` hanya mengizinkan pemindahan placement di **baris lirik yang sama** (`Number(this.payloadSeret.idBaris) === Number(idBaris)`), karena memindahkan ke baris lain berarti mengubah `lyric_line_id`.
2. `destroy()` menghapus seluruh baris record `chord_placements` (baik `position` maupun `start_beat` hilang), sedangkan `release()` hanya mengosongkan salah satu koordinat (`position = null` atau `start_beat = null`).

---

## Rangkuman & Checklist

- Simple Editor mengatur `position` (huruf); Beat Editor mengatur `start_beat` (ketukan); keduanya berbagi satu record `chord_placements` yang dikelola aman via transaksi terkunci.
- `editor-shared.js` menyatukan form metadata, upload/preview MP3, dan kontrol offset bagi kedua mode editor.

- [ ] Saya dapat menjelaskan fungsi kolom `position`, `start_beat`, dan status *unused placement*.
- [ ] Saya mengerti perbedaan alur `409 Conflict` vs `force: true` di `ChordPlacementController`.
- [ ] Saya mengetahui validasi aktual dan batasan yang berlaku pada `SongAudioController`.
