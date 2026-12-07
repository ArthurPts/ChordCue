# 06 — Alur Kerja Aplikasi (*Request Lifecycle*)

## Tujuan Pembelajaran

Setelah mempelajari bab ini, kamu mampu:

- Menelusuri perjalanan lengkap sebuah permintaan (*request*) sejak pengguna mengklik tombol di browser hingga respons HTML atau JSON kembali ke layar.
- Membedakan dua pola utama di ChordCue: **Navigasi Halaman Penuh (Blade HTML)** vs **Permintaan Data Asinkron (AJAX `fetch()` JSON)**.
- Memahami alur penguncian transaksi (`DB::transaction` + `lockForUpdate()`) saat menempatkan chord dan antrean background (`GenerateChordAudio::dispatch`) saat memuat timeline.

## Prasyarat

- Memahami struktur arsitektur ([Bab 04](04-arsitektur-dan-struktur-proyek.md)) dan relasi tabel database ([Bab 05](05-database-dan-relasi.md)).

---

## 1. Pengenalan Konsep: Dua Jenis Perjalanan di ChordCue

> **Analogi Mengunjungi Kantor Pelayanan:**
> 1. **Navigasi Halaman (Blade):** Seperti datang ke gedung baru atau pindah ruangan. Browser memuat ulang seluruh tampilan HTML halaman baru (mis. dari katalog `/` masuk ke halaman Player `/songs/1`).
> 2. **AJAX `fetch()` (JSON):** Seperti memesan tambahan saus lewat bel meja tanpa meninggalkan kursimu. Browser diam-diam mengirim permintaan ringan ke server di belakang layar (mis. `GET /songs/1/timeline?transpose=1` atau `POST /lines/3/placements`), server membalas data JSON terstruktur, lalu Alpine.js memperbarui bagian layar tertentu tanpa *reload* halaman!

---

## 2. Diagram Alur Lengkap: Membuka Player & Menjalankan Transpose

```mermaid
sequenceDiagram
    actor User as Pengguna (Browser)
    participant Blade as songs/player.blade.php + player.js
    participant Route as routes/web.php
    participant Policy as SongPolicy::view
    participant SongCtrl as SongController::show
    participant TimelineCtrl as SongTimelineController::show
    participant Service as ChordTransposer & PronunciationGenerator
    participant Queue as Laravel Queue (jobs / worker)
    participant DB as Database MySQL

    User->>Route: GET /songs/1
    Route->>SongCtrl: show(Song $lagu)
    SongCtrl->>Policy: Gate::authorize('view', $lagu)
    Policy-->>SongCtrl: true (public atau owner/admin)
    SongCtrl->>DB: loadMissing(artist, categories, sections.lines.placements.chord)
    DB-->>SongCtrl: Model Song lengkap
    SongCtrl-->>User: HTML Blade (songs.player) + Alpine x-data

    Note over Blade: Alpine init() otomatis memanggil ambilTimeline()
    Blade->>Route: GET /songs/1/timeline?transpose=0
    Route->>TimelineCtrl: show(Request, Song $lagu)
    TimelineCtrl->>Policy: Gate::authorize('view', $lagu)
    TimelineCtrl->>DB: Query section, baris, placement berposisi
    TimelineCtrl-->>Blade: JSON { song, transpose, audio_ready, pending_chords, sections }

    User->>Blade: Klik tombol Transpose "+1"
    Blade->>TimelineCtrl: GET /songs/1/timeline?transpose=1
    TimelineCtrl->>Service: transpose(chord, +1) & generate(pronunciation)
    TimelineCtrl->>DB: Cek / buat Chord baru (file_path = null)
    TimelineCtrl->>Queue: GenerateChordAudio::dispatch($modelChord->id)
    TimelineCtrl-->>Blade: JSON (jika audio belum siap: audio_ready=false, pending_chords=N)
    loop Polling tiap 3 dtk (maks 60 dtk)
        Blade->>TimelineCtrl: GET /songs/1/timeline?transpose=1
    end
    Queue-->>DB: Worker selesai generate MP3 -> isi chords.file_path
    TimelineCtrl-->>Blade: JSON (audio_ready=true, audio_url="/storage/...")
    Blade->>Blade: MesinAudio preload MP3 -> Status "Siap diputar"
```

---

## 3. Peta Lokasi File Jalur Eksekusi

| Tahap | File | Lokasi Kode Kunci |
|---|---|---|
| Entrypoint web Laravel | `public/index.php` & `bootstrap/app.php` | Mendaftarkan routing `web.php` dan middleware `'admin'` |
| Penerima rute | `routes/web.php` | Baris 74 (`songs.timeline`), baris 77 (`songs.show`), baris 143–146 (`placements.*`) |
| Otorisasi lagu | `app/Policies/SongPolicy.php` | `view()` (L30–43), `update()` (L53–56), `delete()` (L66–69) |
| Penyedia timeline JSON | `app/Http/Controllers/SongTimelineController.php` | `show()` (L40–199) |
| Penyimpan placement atomik | `app/Http/Controllers/ChordPlacementController.php` | `store()` (L27–166), `update()` (L177–319) |
| Pengelola UI Player | `resources/js/alpine/player.js` | `init()` (L80–163), `ambilTimeline()` (L338–403), `mulaiPollingAudio()` (L408–468) |

---

## 4. Bedah Kode Line-by-Line: Alur Menyimpan Placement Atomik

Saat user menyeret (*drag and drop*) chord ke atas lirik di Simple Editor atau ke kotak beat di Beat Editor, browser mengirim AJAX `POST /lines/{baris}/placements`. Lihat bagaimana backend memprosesnya baris demi baris:

**File:** `app/Http/Controllers/ChordPlacementController.php`  
**Lokasi:** Baris 72–121

```php
        $hasilTransaksi = DB::transaction(function () use ($laguInduk, $baris, $inputTervalidasi, $posisiKarakter, $beatAwal, $paksaTimpa) {
            Song::where('id', $laguInduk->id)->lockForUpdate()->first();

            $petaKonflik = [];

            if ($posisiKarakter !== null) {
                $konflikPosisi = ChordPlacement::where('lyric_line_id', $baris->id)
                    ->where('position', $posisiKarakter)
                    ->with('chord')
                    ->first();

                if ($konflikPosisi !== null) {
                    $petaKonflik[$konflikPosisi->id] = $konflikPosisi;
                }
            }

            if ($beatAwal !== null) {
                $konflikBeat = ChordPlacement::where('start_beat', $beatAwal)
                    ->whereHas('lyricLine.section', function ($querySection) use ($laguInduk) {
                        $querySection->where('song_id', $laguInduk->id);
                    })
                    ->with('chord')
                    ->first();

                if ($konflikBeat !== null) {
                    $petaKonflik[$konflikBeat->id] = $konflikBeat;
                }
            }

            $daftarKonflik = array_values($petaKonflik);

            if ($daftarKonflik !== [] && !$paksaTimpa) {
                return [
                    'status'    => 409,
                    'conflicts' => $daftarKonflik,
                ];
            }

            if ($daftarKonflik !== [] && $paksaTimpa) {
                foreach ($daftarKonflik as $penempatanKonflik) {
                    $penempatanKonflik->delete();
                }
            }

            $penempatanBaru = ChordPlacement::create([
                'lyric_line_id' => $baris->id,
                'chord_id'      => (int) $inputTervalidasi['chord_id'],
                'position'      => $posisiKarakter,
                'start_beat'    => $beatAwal,
            ]);
```

| Baris | Kode Asli | Penjelasan Pemula |
|---|---|---|
| 72 | `DB::transaction(function () use (...) {` | Membungkus semua query di dalamnya dalam **satu transaksi atomik**: jika satu langkah gagal, semua perubahan dibatalkan (*rollback*) agar data tidak setengah jadi. |
| 73 | `Song::where('id', $laguInduk->id)->lockForUpdate()->first();` | Mengunci baris lagu di database selama transaksi berjalan. Jika dua tab browser mencoba menaruh chord di beat yang sama bersamaan, tab kedua harus mengantre sampai tab pertama selesai! |
| 77–86 | `if ($posisiKarakter !== null) { ... $petaKonflik[$konflikPosisi->id] = ... }` | Mengecek apakah sudah ada chord lain di **indeks huruf** (`position`) yang sama pada baris ini, lalu menyimpannya ke peta `$petaKonflik` berdasarkan ID. |
| 88–99 | `if ($beatAwal !== null) { ... $petaKonflik[$konflikBeat->id] = ... }` | Tetap mengecek secara **independen** apakah sudah ada chord lain di **ketukan (`start_beat`) yang sama di seluruh lagu**, agar tabrakan dua koordinat sekaligus tidak terlewat. |
| 103–108 | `if ($daftarKonflik !== [] && !$paksaTimpa)` | Jika ada satu atau lebih tabrakan dan user belum menyetujui timpa (`force=false`), transaksi mengembalikan sinyal HTTP **`409 Conflict`** agar UI memunculkan modal konfirmasi *"Timpa chord?"*. |
| 110–121 | `foreach ($daftarKonflik as $penempatanKonflik) { $penempatanKonflik->delete(); } ... create(...)` | Jika user menekan **Timpa**, seluruh placement yang bertabrakan dihapus secara atomik dan placement baru dibuat dalam satu transaksi yang aman. |

---

## 5. Simulasi Eksekusi Konkret (Dari Klik hingga Layar Berubah)

**Skenario:** User membuka Simple Editor lagu `id=1` dan menyeret chord `Am` (`chord_id=2`) ke huruf indeks `0` baris lirik `id=10` (`"Kau begitu sempurna"`), di mana pada posisi `0` sudah ada chord `C`.

1. **Input & Event:** User melepaskan mouse di slot huruf 0 → memicu `@drop="saatJatuhDiSlot($event, itemBaris, 0)"` di `editor-simple.blade.php`.
2. **Fungsi Frontend:** `saatJatuhDiSlot()` (`simple-editor.js` L277) memanggil `kirimBuatPenempatan(itemBaris, 2, 'Am', 0, false)`.
3. **Request HTTP:** `editor-shared.js` (`kirimPermintaanJson()`, L141) mengirim `POST /lines/10/placements` dengan header `X-CSRF-TOKEN` dan JSON `{"chord_id": 2, "position": 0, "force": false}`.
4. **Otorisasi & Validasi:** `ChordPlacementController::store()` memanggil `Gate::authorize('update', $laguInduk)` → lolos → memeriksa `0 < mb_strlen("Kau begitu sempurna")`.
5. **Database & Conflict:** `DB::transaction` menemukan chord `C` di `(lyric_line_id=10, position=0)` → mengembalikan HTTP `409` dengan JSON `{ "conflict": { "chord_name": "C" }, "conflicts": [...] }`.
6. **UI Modal Konfirmasi:** `kirimBuatPenempatan()` (`simple-editor.js` L305–317) membuka `modalKonflik` di layar: *"Posisi huruf ini sudah ditempati chord C. Apakah Anda ingin menimpanya dengan chord Am?"*.
7. **Konfirmasi Timpa:** User klik tombol **Timpa Chord** → `konfirmasiTimpaKonflik()` mengirim ulang `POST /lines/10/placements` dengan `force: true` → server menghapus `C`, membuat placement `Am`, membalas `201 Created` → UI langsung menampilkan badge `Am` di atas huruf `'K'`.

---

## 6. Error & Debugging Alur Kerja

- **Status `419 Page Expired` saat AJAX `fetch()`:** Token CSRF dari tag `<meta name="csrf-token">` di `layouts/app.blade.php` tidak terkirim atau sesi sudah kedaluwarsa. Periksa getter `tokenCsrf` di `editor-shared.js` L76–79.
- **Status `403 Forbidden`:** User bukan pemilik lagu dan bukan `admin` (ditolak oleh `SongPolicy` atau middleware `EnsureUserIsAdmin`).
- **Status `409 Conflict` saat edit placement:** Bukan bug — ini respons normal sistem saat posisi/beat sudah terisi dan menunggu konfirmasi `force=true`.

---

## 7. Latihan & Kuis

### Latihan
1. Buka `app/Http/Controllers/ChordPlacementController.php` baris 177–319 (`update`) dan bandingkan bagian mana yang berbeda dengan `store()`.
2. Buka Chrome DevTools tab **Network**, buka halaman Player `/songs/1`, lalu temukan dua request utama (`GET /songs/1` bertipe `document` dan `GET /songs/1/timeline?transpose=0` bertipe `fetch`).

### Kuis
1. Mengapa `SongController::show()` mengembalikan HTML Blade, sedangkan `SongTimelineController::show()` mengembalikan `JsonResponse`?
2. Apa kegunaan `Song::where('id', $laguInduk->id)->lockForUpdate()->first()` di dalam `DB::transaction`?

#### Kunci Jawaban
1. `SongController::show()` menyiapkan kerangka halaman web awal beserta markup Blade dan state Alpine; sedangkan `SongTimelineController::show()` adalah endpoint data agar Alpine bisa memuat ulang timeline + transpose tanpa me-reload seluruh halaman HTML.
2. Untuk mencegah *race condition*: dua permintaan bersamaan pada lagu yang sama dipaksa berjalan berurutan oleh database sehingga pengecekan tabrakan `position`/`start_beat` tetap valid.

---

## Rangkuman & Checklist

- ChordCue memadukan rendering Blade awal dengan komunikasi JSON `fetch()` untuk Editor dan Player.
- Operasi kritis seperti penempatan chord memakai transaksi terkunci (`lockForUpdate()`), sedangkan pembuatan audio TTS memakai job antrean asinkron.
- **Lanjut ke:** [07 — Backend dan Routing](07-backend-dan-routing.md).

- [ ] Saya dapat mengikuti alur request halaman penuh (Blade) maupun request JSON (AJAX).
- [ ] Saya memahami peran `DB::transaction` dan `409 Conflict` pada `ChordPlacementController`.
- [ ] Saya memahami mengapa Player dapat melakukan *polling* ke `/timeline` saat `audio_ready === false`.
