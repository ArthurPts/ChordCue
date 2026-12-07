# 13 — Latihan Praktik Bertingkat

## Tujuan Pembelajaran

Melalui latihan praktik ini, kamu mengasah kemampuan membaca kode asli, melacak alur eksekusi, mengubah logika secara aman, dan memverifikasi hasilnya dengan pengujian otomatis.

> **Cara Mengerjakan:** Cobalah jawab dan kerjakan terlebih dahulu di bagian **Soal Latihan** sebelum membuka **Kunci Jawaban & Pembahasan** di bagian bawah halaman ini. Jangan menjalankan perintah destruktif pada database utama yang berisi data penting.

---

## Soal Latihan (Tanpa Jawaban)

### Tingkat 1 — Dasar (Membaca Struktur & Lokasi Kode)

1. **Pelacakan Route ke View (`routes/web.php`):**  
   Buka `routes/web.php`. Temukan route yang menangani halaman `My Songs` (`/my/songs`), lalu catat: middleware apa yang melindungi route tersebut, berapa jumlah item per halaman pada paginasinya, dan file Blade mana yang di-render?
2. **Relasi Model (`app/Models/`):**  
   Buka `app/Models/Song.php` dan `app/Models/SongSection.php`. Jelaskan alur pemanggilan relasi dari satu objek `$lagu` hingga mendapatkan isi teks lirik pada baris pertama bagian pertama.
3. **Verifikasi Tes Tunggal:**  
   Jalankan hanya file tes `tests/Feature/ChordTest.php` menggunakan Artisan, lalu catat berapa total tes dan assertion yang lulus.

### Tingkat 2 — Menengah (Mengubah Nilai & Memahami Dampak)

4. **Mengamati Batas Validasi Judul (`app/Http/Controllers/SongController.php` & `tests/Feature/SongManagementTest.php`):**  
   Periksa baris 68 dan 325 di `SongController.php`. Uji secara mental (atau lewat feature test) apa yang terjadi bila pengguna mengirim judul sepanjang `121` karakter pada form buat lagu vs edit lagu.
5. **Menambahkan Pelafalan Kustom Sementara (`config/pronunciation.php`):**  
   Lihat bagian `'symbols'` di `config/pronunciation.php` (L70–99). Bagaimana jika dosen meminta agar simbol `'add'` tidak dibaca `"add"`, melainkan `"tambah"` (mis. `Cadd9` → `"C tambah sembilan"`)? Di file dan baris mana kamu harus mengubahnya, tanpa menyentuh file PHP mana pun?
6. **Mengamati Preload & Status Player via Chrome DevTools:**  
   Nyalakan `php artisan serve:all`, buka `/songs/1` di Chrome, lalu buka **DevTools (`F12`) → Network**. Amati request `GET /songs/1/timeline?transpose=0` dan catat nilai field `audio_ready`, `pending_chords`, dan `song.bpm`.

### Tingkat 3 — Lanjut (Mengubah Alur Suatu Fitur)

7. **Melacak Semua Pemanggil `ChordTransposer::transpose()`:**  
   Cari di seluruh folder `app/` dan `tests/` di mana saja method `transpose()` dipanggil, lalu jelaskan dampak jika parameter batas validasi `between:-11,11` di `SongTimelineController.php` dihapus.
8. **Simulasi Konflik Ganda Penempatan Chord (`ChordPlacementController.php`):**  
   Baca `app/Http/Controllers/ChordPlacementController.php` baris 72–128 (`store`). Bayangkan di `lyric_line_id = 10`, Placement A menempati `position = 0` (`start_beat = 5`) dan Placement B menempati `position = 10` (`start_beat = 1`). Sekarang user mengirim `POST /lines/10/placements` dengan `position = 0`, `start_beat = 1`, dan `force = true`. Telusuri bagaimana `$petaKonflik` bekerja, placement mana saja yang terhapus, dan apa respons jika `force = false`!

### Tingkat 4 — Tantangan (Melibatkan Beberapa File)

9. **Merancang Validasi Offset Minimum Satu Birama (Sesuai Spesifikasi §5.5):**  
   Spesifikasi mengharuskan `backing_track_offset` minimal **1 birama** ($\text{time\_signature\_numerator} \times 60 / \text{bpm}$ detik).  
   - File apa saja yang harus diperiksa dan diperbarui?  
   - Bagaimana rumus perhitungannya pada `SongAudioController::store()`, `SongAudioController::updateOffset()`, dan `SongController::update()` (saat BPM atau `time_signature` lagu berubah)?  
   - Test baru apa yang perlu ditambahkan di `tests/Feature/SongAudioOffsetTest.php`?

---

## Kunci Jawaban & Pembahasan

### Pembahasan Tingkat 1 — Dasar
1. **Lokasi:** `routes/web.php` baris 91–117 (`name('my.songs')`).  
   - Middleware: berada di dalam grup `Route::middleware('auth')` (baris 79).  
   - Paginasi: `->paginate(6)` (baris 112).  
   - View: `resources/views/my-songs.blade.php` (baris 116).
2. **Alur relasi:** `$lagu->sections` (relasi `hasMany` di `Song.php` L82–85) mengambil daftar `SongSection`, lalu `$lagu->sections->first()->lines` (relasi `hasMany` di `SongSection.php` L40–43) mengambil daftar `LyricLine`, dan properti `->first()->content` mengambil teks lirik baris pertama.
3. **Verifikasi:** Jalankan `php artisan test tests/Feature/ChordTest.php` di terminal (memakai database SQLite in-memory sehingga aman terhadap data lokal).

### Pembahasan Tingkat 2 — Menengah
4. Keduanya (`store` L68 dan `update` L325) kini sama-sama menegakkan `'max:120'`, sehingga judul `121` karakter ditolak dengan status validasi `422`/redirect error (diverifikasi oleh `SongManagementTest.php`).
5. Ubah `'add' => 'add'` di `config/pronunciation.php` baris 95 menjadi `'add' => 'tambah'`, lalu jalankan `php artisan chords:regenerate-pronunciation` untuk pratinjau (`--apply` untuk menyimpan) dan `php artisan chords:generate-audio --force` untuk membuat ulang MP3. Tidak perlu mengubah satu baris pun di `PronunciationGenerator.php`!
6. Pada `GET /songs/1/timeline?transpose=0`, respons JSON menampilkan `"audio_ready": true`, `"pending_chords": 0`, dan `"song": { ..., "bpm": 80 }`.

### Pembahasan Tingkat 3 — Lanjut
7. Di kode produksi `app/`, `ChordTransposer::transpose()` hanya dipanggil di `app/Http/Controllers/SongTimelineController.php` baris 75 (`default_key` → `$kunciTranspose`) dan baris 103 (`$namaChordTarget`). Jika `between:-11,11` dihapus, `shiftNote()` sebenarnya masih bisa menghitung nilai modulo 12 (`24 % 12 = 0`), tetapi nilai transpose di luar satu oktaf tidak konsisten dengan kontrol UI `-11..+11` dan parameter query berpotensi disalahgunakan.
8. Perhatikan baris 72–128 di `ChordPlacementController.php`:
   - Baris 77–86 mengecek konflik `position = 0` (`$posisiKarakter`), menemukan **Placement A**, lalu menyimpannya ke `$petaKonflik[$konflikPosisi->id]`.
   - Baris 88–99 tetap mengecek secara independen konflik `start_beat = 1` (`$beatAwal`), menemukan **Placement B**, lalu menyimpannya ke `$petaKonflik[$konflikBeat->id]` (tanpa melewati pengecekan kedua).
   - Jika `force = false` (`!$paksaTimpa`), server mengembalikan HTTP `409` dengan kedua konflik di field `conflicts`.
   - Jika `force = true` (baris 110–114), loop `foreach ($daftarKonflik as $penempatanKonflik)` menghapus **Placement A dan Placement B keduanya secara atomik** sebelum membuat placement baru, sehingga tidak terjadi duplikasi `start_beat` (teruji di `tests/Feature/SimpleEditorTest.php` L588–632).

### Pembahasan Tingkat 4 — Tantangan
9. **Rancangan lengkap:**
   - **File target:** `app/Http/Controllers/SongAudioController.php` (`store` dan `updateOffset`) serta `app/Http/Controllers/SongController.php` (`update`, ketika lagu sudah punya `backing_track_path` lalu user mengecilkan `bpm` atau menaikkan `time_signature_numerator`).
   - **Rumus minimum (detik):** `$offsetMinimum = round(($lagu->time_signature_numerator * 60) / $lagu->bpm, 3);`.
   - **Validasi:** Cek bila `(float) $inputTervalidasi['offset'] < $offsetMinimum`, kembalikan respons `422` dengan pesan jelas batas minimalnya.
   - **Verifikasi:** Tambahkan feature test di `tests/Feature/SongAudioOffsetTest.php` untuk lagu `4/4` `80 BPM` (1 birama = `3.000` detik): uji `offset = 2.500` ditolak (`422`), sedangkan `offset = 3.000` diterima (`200`). *(Catatan: pastikan terlebih dahulu apakah perubahan perilaku bisnis ini diinginkan sebelum mengubah kode dan tes lama yang menguji offset `>= 0`.)*

---

## Rangkuman & Checklist

- [ ] Saya sudah mencoba menjawab soal Tingkat 1–4 sebelum membuka pembahasannya.
- [ ] Saya memahami penanganan atomik kasus *dual conflict* di `ChordPlacementController` dan cara merancang validasi minimum birama.
