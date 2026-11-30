# Fitur 2 — Manajemen Lagu & Katalog

## Tujuan Pembelajaran

Setelah mempelajari modul ini, kamu mampu:

- Menelusuri alur katalog lagu publik (`GET /`), filter pencarian berlapis (judul, artis, genre, mood, lokasi), dan halaman *My Songs* (`GET /my/songs`).
- Membedah proses pembuatan lagu (`SongController::store`), pembaruan metadata (`SongController::update`), penghapusan lagu (`SongController::destroy`), dan mekanisme kuota `song_limit`.
- Mengidentifikasi potensi *race condition* pada pengecekan kuota dan inkonsistensi paginasi terhadap spesifikasi.

## Prasyarat

- Memahami relasi `Song`, `Artist`, `Category`, dan `User` ([Bab 05](../05-database-dan-relasi.md)) serta `SongPolicy` ([Bab 07](../07-backend-dan-routing.md)).

---

## 1. Pengenalan Konsep & Alur *End-to-End*

> **Analogi Etalase & Gudang Pribadi:**
> Halaman utama (`/`) adalah **etalase toko** yang hanya memajang lagu berstatus `public`, lengkap dengan rak penyaring berdasarkan artis, genre, suasana (*mood*), dan lokasi. Halaman **My Songs** (`/my/songs`) adalah **rak kerja pribadi** milik pengguna yang sedang login — tempat kamu melihat lagu `public` maupun `private` milikmu sendiri, membuat lagu baru (selama kuota belum habis), atau membuka Editor.

### Telusur 16 Aspek (*End-to-End*) Pembuatan Lagu
1. **Tujuan:** Mengizinkan user terautentikasi membuat lagu baru sesuai batas `song_limit` (tanpa batas bagi Admin).
2. **Aksi pengguna:** Di `/my/songs`, klik tombol **Buat Lagu** → isi modal form → klik **Simpan**.
3. **Elemen Blade:** `resources/views/my-songs.blade.php` (`showCreateModal`) dan `resources/views/components/songs/create-song-modal.blade.php`.
4. **Event JS:** Alpine mengontrol buka/tutup modal dan toggle radio `visibility` (`x-data="{ visibility: 'public' }"`), lalu form melakukan submit standar HTTP `POST`.
5. **Request & Route:** `POST /songs` → `routes/web.php` baris 127 (`songs.store`).
6. **Middleware:** `auth` (memblokir Guest ke `/login`).
7. **Controller:** `SongController::store()` (`app/Http/Controllers/SongController.php` L62–118).
8. **Model & DB:** Membaca jumlah `Song::where('user_id', ...)`, memanggil `Artist::firstOrCreate()`, dan `Song::create()`.
9. **Response:** Redirect ke `route('my.songs')` dengan *flash message* `success` (atau `back()->with('error', ...)` bila kuota penuh).
10. **Pengujian:** `tests/Feature/SongManagementTest.php` dan `tests/Feature/FiltersTest.php`.

---

## 2. Peta Lokasi File

| Path | Peran |
|---|---|
| `routes/web.php` | Closure katalog publik `/` (L20–64), `/my/songs` (L91–117), dan resource action `/songs` (L127–132) |
| `app/Http/Controllers/SongController.php` | `show`, `store`, `editorSimple`, `editorBeat`, `update`, `destroy` |
| `app/Models/Song.php` & `Artist.php` | Model, relasi, `deleteWithFiles()` |
| `app/Policies/SongPolicy.php` | Otorisasi `view`, `update`, `delete` |
| `resources/views/welcome.blade.php` | Katalog publik + form GET filter otomatis |
| `resources/views/my-songs.blade.php` | Daftar lagu pribadi + filter `public`/`private` + pemicu modal buat lagu |
| `resources/views/components/songs/song-card.blade.php` | Kartu lagu seragam (Putar, Edit, Hapus, badge BPM/Birama/Kategori) |
| `resources/views/components/songs/create-song-modal.blade.php` | Modal tambah lagu (`bpm 40..240`, `time_signature`, `artist` datalist) |

---

## 3. Bedah Kode Line-by-Line

### A. Filter Katalog Publik (`routes/web.php` L26–63)

```php
    $query = Song::with(['artist', 'categories'])
        ->where('visibility', 'public');

    if ($request->filled('q')) {
        $search = $request->input('q');
        $query->where(function ($q) use ($search) {
            $q->where('title', 'like', "%{$search}%")
                ->orWhereHas('artist', function ($artistQ) use ($search) {
                    $artistQ->where('name', 'like', "%{$search}%");
                });
        });
    }

    if ($request->filled('artist_id')) {
        $query->where('artist_id', $request->input('artist_id'));
    }

    if ($request->filled('genre')) {
        $query->whereHas('categories', function ($catQ) use ($request) {
            $catQ->where('categories.id', $request->input('genre'));
        });
    }
    // ... filter mood & location dengan pola yang sama (L49-59)

    $songs = $query->latest('id')->paginate(6)->withQueryString();
```

| Baris | Penjelasan |
|---|---|
| 26–27 | `Song::with(['artist', 'categories'])` melakukan *eager loading* agar saat menampilkan 6 kartu lagu tidak terjadi *N+1 query problem*. Hanya lagu `visibility = 'public'` yang diambil. |
| 31–37 | **Grouping `where(function ($q) ...)` sangat krusial!** Tanda kurung SQL menjaga agar kondisi `title LIKE ... OR artist.name LIKE ...` tetap terikat dengan `visibility = 'public'`. Tanpa pembungkus closure ini, klausa `OR` bisa membocorkan lagu `private`! |
| 61 | `latest('id')->paginate(6)` mengambil 6 lagu per halaman (terbaru di atas); `withQueryString()` menjaga agar parameter `?q=...&genre=...` tidak hilang saat user menekan halaman 2 di `<x-pagination>`. |

### B. Pembaruan Metadata, Kategori & Backing Track (`SongController.php` L296–411)

```php
        $validated = $request->validate([
            'title' => 'required|string|max:120',
            'artist' => ['nullable', 'string', 'max:255'],
            'default_key' => ['nullable', 'string', 'max:45'],
            'bpm' => 'required|integer|min:40|max:240',
            'time_signature' => 'required|in:4/4,3/4,2/4,6/8',
            'visibility' => 'required|in:public,private',
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'backing_track' => ['nullable', 'file', 'mimes:mp3', 'max:' . $maxKb],
        ]);
```

- Setelah lolos validasi, `SongController::update()` mengurus:
  1. **Artis bebas ketik:** Jika user mengisi teks artis, `Artist::firstOrCreate` mencari atau membuat artis baru; jika dikosongkan, `artist_id = null` (L335–343).
  2. **Backing track MP3 opsional:** Jika ada file baru, file lama di disk `public` dihapus dulu lalu file baru disimpan ke `backing-tracks/` (L356–367).
  3. **Kategori (`sync`):** Jika `sync_categories` atau `category_ids` dikirim, `$song->categories()->sync($categoryIds)` memperbarui tabel pivot `category_song` (L371–377).
  4. **Dual response:** Jika dikirim lewat AJAX Alpine (`$request->expectsJson()`), membalas JSON lengkap agar UI editor langsung diperbarui tanpa reload; jika form biasa, redirect ke `songs.editor.simple` (L390–410).

---

## 4. Simulasi Nyata & Temuan Audit

### Contoh Perhitungan Kuota Lagu
Misalnya user `tamu@chordcue.test` memiliki `song_limit = 1` dan sudah punya 1 lagu di tabel `songs`:
1. Saat `tamu` mengisi form `create-song-modal` dan mengirim `POST /songs`, baris 84–88 di `SongController.php` menghitung `$songCount = 1 >= 1`.
2. Controller langsung melakukan `return back()->with('error', 'Kuota lagu Anda telah penuh (Maksimal 1 lagu).');`.
3. Jika user menghapus 1 lagu miliknya (`DELETE /songs/{id}`), `$songCount` menjadi `0`, dan slot kuota otomatis tersedia kembali (diverifikasi di `SongManagementTest.php`).

### Catatan Audit Penting
1. **Perbaikan sudah diterapkan (29 Nov 2026):** Validasi `title` pada `SongController::store()` disamakan ke `max:120` (sebelumnya `255`), dibuktikan oleh test baru di `SongManagementTest.php` L482–493.
2. **Kelemahan tersisa (*Low/Medium*):** Pengecekan `Song::where('user_id', ...)->count()` di `store()` dilakukan di luar transaksi terkunci (`User::lockForUpdate`), sehingga secara teori dua request paralel dalam milidetik yang sama bisa lolos kuota bersamaan (*race condition*).
3. **Deviasi dari Spesifikasi:** Katalog memakai paginasi `6` per halaman (spesifikasi menyebut `12`), dan pilihan `time_signature` dibatasi ke `4/4, 3/4, 2/4, 6/8`.

---

## 5. Error & Debugging

- **Lagu privat muncul di pencarian:** Periksa apakah closure `$query->where(function ($q) ...)` di `routes/web.php` baris 31 terhapus atau tidak.
- **Filter halaman 2 mereset hasil pencarian:** Pastikan method `.withQueryString()` tetap dipanggil setelah `->paginate(6)`.

---

## 6. Latihan & Kuis

### Latihan
1. **Dasar:** Buka `routes/web.php` baris 91–117. Mengapa halaman `/my/songs` tidak menampilkan lagu milik user lain meskipun yang login adalah `admin`?
2. **Menengah:** Buka `app/Http/Controllers/SongController.php` L421–431 (`destroy`). Jelaskan urutan apa yang terjadi saat user menekan tombol Hapus pada kartu lagu.

### Kuis
1. Mengapa di form Buat Lagu, field `artist` bertipe teks bebas (`<input list="...">`) alih-alih wajib memilih dari dropdown ID saja?
2. Apa yang terjadi bila di halaman Editor user menghapus semua centang kategori lalu klik Simpan?

#### Kunci Jawaban
1. **Latihan 1:** Karena query pada baris 96 memfilter ketat `->where('user_id', auth()->id())` tanpa pengecualian admin. Admin melihat lagu seluruh user di halaman `/admin/songs` (L155–188).
2. **Latihan 2:** `Gate::authorize('delete', $song)` memeriksa `SongPolicy::delete()`, lalu `$song->deleteWithFiles()` menghapus file MP3 *backing track* di storage (bila ada) sebelum menghapus record lagu dari database, lalu redirect kembali dengan pesan sukses.
3. **Kuis 1:** Agar pengguna bisa langsung mengetik nama artis yang belum terdaftar, lalu server otomatis menanganinya via `Artist::firstOrCreate(['name' => $artistName])`.
4. **Kuis 2:** Selama form mengirim hidden field `sync_categories` (diperiksa di `SongController.php` L371), `$song->categories()->sync([])` mengosongkan seluruh relasi kategori lagu tersebut di tabel `category_song`.

---

## Rangkuman & Checklist

- Katalog `/` dan `/my/songs` menyediakan pencarian teks + filter bertaut dengan eager loading dan paginasi 6 kartu.
- Pembuatan lagu menegakkan `song_limit` bagi non-admin dan menyelaraskan batas judul `120` karakter.

- [ ] Saya memahami peran closure `where(function ...)` agar filter `OR` tidak membocorkan lagu privat.
- [ ] Saya dapat menjelaskan alur `Artist::firstOrCreate` dan `categories()->sync()`.
- [ ] Saya mengetahui penyebab potensi *quota race condition* pada `SongController::store()`.
