# **BAB 5**

# **IMPLEMENTASI SISTEM**

Bab ini membahas tahap implementasi sistem aplikasi web **ChordCue** yang dibangun berdasarkan rancangan basis data, arsitektur sistem, proses konversi *Text-to-Speech* (TTS), integrasi audio, serta desain antarmuka yang telah dijabarkan pada Bab 4. Implementasi dibagi menjadi tiga bagian utama, yaitu implementasi basis data relasional MySQL menggunakan migrasi Laravel, implementasi kode program pada sisi *backend* (Laravel PHP) dan *frontend* (JavaScript, Alpine.js, serta Web Audio API), serta implementasi tampilan antarmuka sistem berdasarkan peran akses pengguna umum (*guest*/*member*) dan administrator.

1. ## **Implementasi Basis Data**

Implementasi basis data pada sistem ChordCue menggunakan sistem manajemen basis data relasional MySQL yang skemanya dikelola secara terstruktur melalui berkas migrasi Laravel pada direktori `database/migrations/`. Seluruh entitas domain utama pada *Entity Relationship Diagram* (ERD) Bab 4 diimplementasikan menjadi 10 tabel domain, yaitu `users`, `songs`, `artists`, `categories`, `category_song`, `song_sections`, `lyric_lines`, `chord_placements`, `chords`, dan `chord_diagrams`. Selain kesepuluh tabel domain tersebut, Laravel turut menghasilkan tabel infrastruktur bawaan untuk kebutuhan manajemen sesi, token pengaturan ulang kata sandi, *cache*, dan antrean pekerjaan latar belakang (`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, dan `failed_jobs`) yang tidak dimodelkan sebagai entitas domain tersendiri.

1. ### **Tabel Users**

   Tabel `users` diimplementasikan melalui berkas migrasi `0001_01_01_000000_create_users_table.php` untuk menyimpan data akun pengguna terdaftar beserta hak akses dan batas kuota pembuatan lagu. Tabel ini memiliki kunci utama `id` (`BIGINT UNSIGNED AUTO_INCREMENT`), kolom `username` (`VARCHAR(120)`) dan `email` (`VARCHAR(255)`) yang masing-masing dilengkapi batasan keunikan (`UNIQUE`), serta kolom `password` (`VARCHAR(255)`) untuk menyimpan kata sandi terenkripsi (*hashed*). Pengaturan peran akses disimpan pada kolom `role` bertipe `ENUM('user', 'admin')` dengan nilai bawaan `'user'`, sedangkan batas kuota maksimal pembuatan lagu bagi pengguna biasa disimpan pada kolom `song_limit` bertipe `TINYINT UNSIGNED` dengan nilai bawaan `5` (rentang 0 hingga 255). Tabel ini juga dilengkapi kolom `remember_token` serta penanda waktu `created_at` dan `updated_at`. Secara relasional, tabel `users` berelasi *one-to-many* terhadap tabel `songs`. Struktur implementasi tabel `users` pada basis data MySQL ditunjukkan pada Gambar 5.1.

##### **Gambar 5.1** Struktur tabel users

2. ### **Tabel Songs**

   Tabel `songs` diimplementasikan melalui berkas migrasi `2026_10_14_000003_create_songs_table.php` untuk menyimpan metadata lagu, konfigurasi musikal, status visibilitas, serta referensi berkas *backing track*. Tabel ini memiliki kunci utama `id`, kunci asing `user_id` yang merujuk ke `users.id` dengan aturan `ON DELETE CASCADE` dan `ON UPDATE CASCADE`, serta kunci asing `artist_id` (bersifat *nullable*) yang merujuk ke `artists.id` dengan aturan `ON DELETE RESTRICT` dan `ON UPDATE CASCADE`. Atribut metadata dan musikal mencakup `title` (`VARCHAR(120)`), `default_key` (`VARCHAR(45)`, *nullable*), `bpm` (`SMALLINT UNSIGNED`, bawaan `80`), `time_signature_numerator` (`TINYINT UNSIGNED`, bawaan `4`), dan `time_signature_denominator` (`TINYINT UNSIGNED`, bawaan `4`). Untuk kebutuhan audio pengiring dan aksesibilitas, tersedia kolom `backing_track_path` (`VARCHAR(255)`, *nullable*), `backing_track_offset` (`DECIMAL(6,3)`, *nullable* dengan presisi milidetik), `visibility` (`ENUM('public', 'private')`, bawaan `'private'`), serta kolom `created_at` dan `updated_at`. Tabel `songs` berelasi *many-to-many* dengan `categories` melalui `category_song` serta *one-to-many* dengan `song_sections`. Struktur tabel `songs` ditunjukkan pada Gambar 5.2.

##### **Gambar 5.2** Struktur tabel songs

3. ### **Tabel Artists**

   Tabel `artists` diimplementasikan melalui berkas migrasi `2026_10_14_000001_create_artists_table.php` sebagai tabel master penyimpan daftar nama penyanyi atau grup musik. Tabel ini terdiri atas dua kolom inti tanpa *timestamps*, yaitu `id` sebagai kunci utama (`BIGINT UNSIGNED AUTO_INCREMENT`) dan `name` bertipe `VARCHAR(120)` dengan batasan `UNIQUE` agar tidak terjadi duplikasi nama artis. Tabel `artists` berelasi *one-to-many* terhadap tabel `songs` dengan aturan integritas referensial `ON DELETE RESTRICT` pada kunci asing `songs.artist_id`, sehingga data artis yang masih digunakan oleh satu atau lebih lagu tidak dapat dihapus sebelum relasinya dilepaskan. Struktur tabel `artists` ditunjukkan pada Gambar 5.3.

##### **Gambar 5.3** Struktur tabel artists

4. ### **Tabel Categories**

   Tabel `categories` diimplementasikan melalui berkas migrasi `2026_10_14_000002_create_categories_table.php` sebagai tabel master pengelompokan lagu berdasarkan tiga dimensi klasifikasi. Tabel ini memiliki kunci utama `id`, kolom `name` bertipe `VARCHAR(120)` dengan batasan `UNIQUE`, serta kolom `type` bertipe `ENUM('mood', 'location', 'genre')` tanpa kolom *timestamps*. Seluruh kategori dapat dihubungkan ke banyak lagu sekaligus melalui tabel perantara `category_song`. Struktur tabel `categories` ditunjukkan pada Gambar 5.4.

##### **Gambar 5.4** Struktur tabel categories

5. ### **Tabel Category\_Song**

   Tabel `category_song` diimplementasikan melalui berkas migrasi `2026_10_14_000004_create_category_song_table.php` sebagai tabel pivot yang menjembatani relasi *many-to-many* antara tabel `categories` dan tabel `songs`. Tabel ini terdiri atas dua kolom kunci asing, yaitu `category_id` yang merujuk ke `categories.id` dan `song_id` yang merujuk ke `songs.id`, keduanya menggunakan aturan `ON DELETE CASCADE`. Pasangan kolom `(category_id, song_id)` ditetapkan sebagai kunci utama komposit (*composite primary key*) sehingga satu kategori hanya dapat dipasangkan satu kali pada lagu yang sama tanpa memerlukan kolom `id` tambahan. Struktur tabel `category_song` ditunjukkan pada Gambar 5.5.

##### **Gambar 5.5** Struktur tabel category\_song

6. ### **Tabel Song\_Sections**

   Tabel `song_sections` diimplementasikan melalui berkas migrasi `2026_10_14_000006_create_song_sections_table.php` untuk menyimpan pembagian struktur bagian lagu seperti *Intro*, *Verse*, *Chorus*, *Bridge*, atau *Outro*. Tabel ini memuat kunci utama `id`, kunci asing `song_id` yang merujuk ke `songs.id` dengan aturan `ON DELETE CASCADE`, kolom `name` bertipe `VARCHAR(120)` untuk label bagian lagu, serta kolom `sequence` bertipe `INT` untuk menjaga urutan tampilan bagian secara berurutan mulai dari angka 1. Tabel ini berelasi *one-to-many* terhadap tabel `lyric_lines`. Struktur tabel `song_sections` ditunjukkan pada Gambar 5.6.

##### **Gambar 5.6** Struktur tabel song\_sections

7. ### **Tabel Lyric\_Lines**

   Tabel `lyric_lines` diimplementasikan melalui berkas migrasi `2026_10_14_000007_create_lyric_lines_table.php` untuk menyimpan daftar baris lirik pada setiap bagian lagu. Tabel ini memiliki kunci utama `id`, kunci asing `song_section_id` yang merujuk ke `song_sections.id` dengan aturan `ON DELETE CASCADE`, kolom `line_number` bertipe `INT` untuk menyimpan nomor urutan baris di dalam suatu *section*, serta kolom `content` bertipe `TEXT` untuk menyimpan isi teks lirik. Tabel `lyric_lines` berelasi *one-to-many* terhadap tabel `chord_placements`. Struktur tabel `lyric_lines` ditunjukkan pada Gambar 5.7.

##### **Gambar 5.7** Struktur tabel lyric\_lines

8. ### **Tabel Chord\_Placements**

   Tabel `chord_placements` diimplementasikan melalui berkas migrasi `2026_10_14_000008_create_chord_placements_table.php` untuk mencatat setiap titik penempatan *chord* pada baris lirik secara dua dimensi. Tabel ini memiliki kunci utama `id`, kunci asing `lyric_line_id` yang merujuk ke `lyric_lines.id` dengan aturan `ON DELETE CASCADE`, serta kunci asing `chord_id` yang merujuk ke `chords.id` dengan aturan `ON DELETE RESTRICT` sehingga master *chord* yang sedang digunakan pada lagu tidak dapat dihapus dari basis data. Koordinat visual penempatan *chord* di atas huruf lirik pada *Simple Editor* disimpan pada kolom `position` (`INT`, *nullable*, berbasis indeks karakter 0), sedangkan koordinat waktu ketukan global untuk penjadwalan audio TTS pada *Beat Editor* dan *Player* disimpan pada kolom `start_beat` (`INT`, *nullable*, dimulai dari ketukan ke-1). Pemisahan kedua kolom tersebut memungkinkan koordinat teks dan ketukan dikelola secara independen. Struktur tabel `chord_placements` ditunjukkan pada Gambar 5.8.

##### **Gambar 5.8** Struktur tabel chord\_placements

9. ### **Tabel Chords**

   Tabel `chords` diimplementasikan melalui berkas migrasi `2026_10_14_000005_create_chords_table.php` untuk menyimpan data master *chord* yang dikenali sistem beserta teks pelafalan Bahasa Indonesia dan lokasi berkas audio TTS. Tabel ini memuat kunci utama `id`, kolom `name` bertipe `VARCHAR(120)` dengan batasan `UNIQUE` untuk menyimpan simbol notasi *chord* (seperti `C`, `F#m7`, atau `E/G#`), kolom `pronunciation` bertipe `VARCHAR(120)` untuk menyimpan teks pelafalan ramah TTS tanpa simbol, serta kolom `file_path` bertipe `VARCHAR(255)` yang bersifat *nullable* untuk menyimpan jalur relatif berkas audio MP3 pada penyimpanan publik. Tabel `chords` berelasi *one-to-many* terhadap tabel `chord_placements` (`ON DELETE RESTRICT`) dan tabel `chord_diagrams` (`ON DELETE CASCADE`). Struktur tabel `chords` ditunjukkan pada Gambar 5.9.

##### **Gambar 5.9** Struktur tabel chords

10. ### **Tabel Chord\_Diagrams**

    Tabel `chord_diagrams` diimplementasikan melalui berkas migrasi `2026_10_14_000009_create_chord_diagrams_table.php` untuk menyimpan lokasi berkas gambar diagram posisi jari (*fretboard*) yang terhubung dengan master *chord*. Tabel ini terdiri atas kunci utama `id`, kunci asing `chord_id` yang merujuk ke `chords.id` dengan aturan `ON DELETE CASCADE`, serta kolom `file_path` bertipe `VARCHAR(255)` yang bersifat *nullable* untuk menyimpan alamat relatif berkas gambar diagram pada penyimpanan publik. Ketika data master *chord* yang belum dipakai pada lagu dihapus, seluruh rekaman diagram terkait pada tabel ini akan ikut terhapus secara otomatis. Struktur tabel `chord_diagrams` ditunjukkan pada Gambar 5.10.

##### **Gambar 5.10** Struktur tabel chord\_diagrams

2. ## **Implementasi Kode Program**

Implementasi kode program sistem ChordCue dibangun dengan memisahkan tanggung jawab sisi server (*backend*) dan sisi klien (*frontend*). Pada sisi *backend*, kerangka kerja Laravel digunakan untuk menangani perutean HTTP, validasi masukan, otorisasi berbasis kebijakan (*Policy*) dan *middleware*, logika bisnis terpisah dalam kelas *Service* (`BeatGridBuilder`, `PronunciationGenerator`, dan `ChordTransposer`), manipulasi data melalui model Eloquent, serta eksekusi sintesis audio *Text-to-Speech* secara asinkron melalui *background job* Laravel Queue (`GenerateChordAudio`). Pada sisi *frontend*, interaktivitas antarmuka dibangun menggunakan Alpine.js yang bekerja bersama modul JavaScript mandiri berbasis Web Audio API (`MesinAudio`) untuk penjadwalan presisi dan `requestAnimationFrame` (`PengendaliGulirOtomatis`) untuk fitur gulir otomatis (*auto-scroll*).

1. ### **Fitur Autentikasi, Hak Akses, dan Profil Pengguna**

   Implementasi autentikasi dan pengendalian hak akses mencakup pendaftaran akun baru, proses masuk (*login*), pembatasan rute khusus administrator, otorisasi kepemilikan lagu, serta pengelolaan profil pengguna. Pada proses registrasi, fungsi `store()` pada `RegisteredUserController` (Listing 5.1) memvalidasi keunikan `username` dan `email` serta kekuatan kata sandi, lalu menyimpan akun baru dengan peran bawaan `'user'` dan kuota `song_limit` sebesar `5` sebelum langsung membuka sesi login. Pada proses login, fungsi `store()` pada `AuthenticatedSessionController` (Listing 5.2) memverifikasi kredensial melalui `LoginRequest::authenticate()` dan meregenerasi ID sesi untuk mencegah serangan *session fixation*. Pembatasan rute panel admin diterapkan melalui *middleware* `EnsureUserIsAdmin` (Listing 5.3) yang mengembalikan status HTTP `403 Forbidden` apabila pengguna tidak memiliki peran `'admin'`. Sementara itu, hak akses baca, ubah, dan hapus pada sumber daya lagu diatur melalui `SongPolicy` (Listing 5.4) agar lagu publik dapat dilihat oleh siapa saja termasuk *guest*, sedangkan lagu privat serta aksi modifikasi hanya dapat dilakukan oleh pemilik lagu atau administrator. Pengelolaan akun mandiri ditangani oleh `ProfileController` (Listing 5.5) untuk memperbarui `username`/`email` maupun menghapus akun secara tuntas beserta seluruh lagu miliknya setelah konfirmasi kata sandi aktif.

###### **Listing 5.1** Fungsi store() pada RegisteredUserController

```php
public function store(Request $request): RedirectResponse
{
    // 1. Otorisasi & Validasi Input
    $inputTervalidasi = $request->validate([
        'username' => ['required', 'string', 'max:120', 'alpha_dash', 'unique:'.User::class],
        'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
        'password' => ['required', 'confirmed', Rules\Password::defaults()],
    ]);

    // 2. Query Database
    $penggunaBaru = User::create([
        'username' => $inputTervalidasi['username'],
        'email' => $inputTervalidasi['email'],
        'password' => Hash::make($inputTervalidasi['password']),
        'role' => 'user',
        'song_limit' => 5,
    ]);

    event(new Registered($penggunaBaru));

    Auth::login($penggunaBaru);

    // 3. Response / Render View
    return redirect()->intended(route('home', absolute: false));
}
```

<!-- sumber: app/Http/Controllers/Auth/RegisteredUserController.php::store -->

###### **Listing 5.2** Fungsi store() pada AuthenticatedSessionController

```php
public function store(LoginRequest $request): RedirectResponse
{
    // 1. Otorisasi & Validasi Input
    $request->authenticate();

    $request->session()->regenerate();

    // 2. Response / Render View
    return redirect()->intended(route('home', absolute: false));
}
```

<!-- sumber: app/Http/Controllers/Auth/AuthenticatedSessionController.php::store -->

###### **Listing 5.3** Fungsi handle() pada middleware EnsureUserIsAdmin

```php
public function handle(Request $request, Closure $next): Response
{
    if (! $request->user() || $request->user()->role !== 'admin') {
        abort(403, 'Akses khusus administrator.');
    }

    return $next($request);
}
```

<!-- sumber: app/Http/Middleware/EnsureUserIsAdmin.php::handle -->

###### **Listing 5.4** Fungsi view(), update(), dan delete() pada SongPolicy

```php
public function view(?User $pengguna, Song $lagu): bool
{
    // Lagu publik terbuka untuk semua orang (termasuk guest)
    if ($lagu->visibility === 'public') {
        return true;
    }

    // Lagu privat membutuhkan otentikasi
    if ($pengguna === null) {
        return false;
    }

    return $pengguna->id === $lagu->user_id || $pengguna->role === 'admin';
}

public function update(User $pengguna, Song $lagu): bool
{
    return $pengguna->id === $lagu->user_id || $pengguna->role === 'admin';
}

public function delete(User $pengguna, Song $lagu): bool
{
    return $pengguna->id === $lagu->user_id || $pengguna->role === 'admin';
}
```

<!-- sumber: app/Policies/SongPolicy.php::view -->

###### **Listing 5.5** Fungsi update() dan destroy() pada ProfileController

```php
public function update(ProfileUpdateRequest $request): RedirectResponse
{
    // 1. Otorisasi & Validasi Input
    $penggunaAktif = $request->user();
    $inputTervalidasi = $request->validated();

    // 2. Query Database
    $penggunaAktif->fill($inputTervalidasi);
    $penggunaAktif->save();

    // 3. Response / Render View
    return Redirect::route('profile.edit')->with('status', 'profile-updated');
}

public function destroy(Request $request): RedirectResponse
{
    // 1. Otorisasi & Validasi Input
    $request->validateWithBag('userDeletion', [
        'password' => ['required', 'current_password'],
    ]);

    $penggunaAktif = $request->user();

    // 2. Query Database & Bersihkan Relasi
    Auth::logout();

    $penggunaAktif->deleteWithSongs();

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    // 3. Response / Render View
    return Redirect::to('/');
}
```

<!-- sumber: app/Http/Controllers/ProfileController.php::update -->

2. ### **Fitur Katalog dan Pencarian Lagu serta Daftar Lagu Pengguna (My Songs)**

   Halaman katalog utama (`home`) dan halaman daftar lagu pribadi (`my.songs`) diimplementasikan pada berkas perutean `routes/web.php` menggunakan *eager loading* relasi `artist` dan `categories` untuk mencegah masalah *N+1 query*. Pada katalog publik (Listing 5.6), sistem hanya mengambil lagu dengan `visibility = 'public'`, lalu menerapkan filter opsional secara kumulatif berdasarkan kata kunci judul lagu atau nama artis (`q`), pilihan artis (`artist_id`), serta kategori `genre`, `mood`, dan `location` sebelum dipaginasi sebanyak 6 lagu per halaman dengan mempertahankan parameter kueri (`withQueryString()`). Pada halaman *My Songs* (Listing 5.7) yang berada di dalam grup *middleware* `auth`, kueri dibatasi pada `user_id = auth()->id()`, disertai pengecekan status keberadaan lagu milik pengguna (`$punyaLagu`), pencarian kata kunci, serta pengalihan tab filter visibilitas antara `'public'` dan `'private'`.

###### **Listing 5.6** Route handler katalog publik dan pemfilteran lagu pada routes/web.php

```php
Route::get('/', function (Request $request) {
    $daftarArtis = Artist::orderBy('name')->get();
    $daftarGenre = Category::where('type', 'genre')->orderBy('name')->get();
    $daftarMood = Category::where('type', 'mood')->orderBy('name')->get();
    $daftarLokasi = Category::where('type', 'location')->orderBy('name')->get();

    $queryLagu = Song::with(['artist', 'categories'])
        ->where('visibility', 'public');

    if ($request->filled('q')) {
        $kataKunciPencarian = $request->input('q');
        $queryLagu->where(function ($queryPencarian) use ($kataKunciPencarian) {
            $queryPencarian->where('title', 'like', "%{$kataKunciPencarian}%")
                ->orWhereHas('artist', function ($queryArtis) use ($kataKunciPencarian) {
                    $queryArtis->where('name', 'like', "%{$kataKunciPencarian}%");
                });
        });
    }

    if ($request->filled('artist_id')) {
        $queryLagu->where('artist_id', $request->input('artist_id'));
    }

    if ($request->filled('genre')) {
        $queryLagu->whereHas('categories', function ($queryKategori) use ($request) {
            $queryKategori->where('categories.id', $request->input('genre'));
        });
    }

    if ($request->filled('mood')) {
        $queryLagu->whereHas('categories', function ($queryKategori) use ($request) {
            $queryKategori->where('categories.id', $request->input('mood'));
        });
    }

    if ($request->filled('location')) {
        $queryLagu->whereHas('categories', function ($queryKategori) use ($request) {
            $queryKategori->where('categories.id', $request->input('location'));
        });
    }

    $daftarLagu = $queryLagu->latest('id')->paginate(6)->withQueryString();

    return view('welcome', compact('daftarLagu', 'daftarArtis', 'daftarGenre', 'daftarMood', 'daftarLokasi'));
})->name('home');
```

<!-- sumber: routes/web.php::home -->

###### **Listing 5.7** Route handler daftar lagu pribadi (My Songs) pada routes/web.php

```php
Route::get('/my/songs', function (Request $request) {
    $punyaLagu = Song::where('user_id', auth()->id())->exists();
    $visibilitasAktif = $request->input('visibility', 'public');

    $queryLagu = Song::with(['artist', 'categories'])
        ->where('user_id', auth()->id());

    if ($request->filled('q')) {
        $kataKunciPencarian = $request->input('q');
        $queryLagu->where(function ($queryPencarian) use ($kataKunciPencarian) {
            $queryPencarian->where('title', 'like', "%{$kataKunciPencarian}%")
                ->orWhereHas('artist', function ($queryArtis) use ($kataKunciPencarian) {
                    $queryArtis->where('name', 'like', "%{$kataKunciPencarian}%");
                });
        });
    }

    if ($visibilitasAktif && in_array($visibilitasAktif, ['public', 'private'])) {
        $queryLagu->where('visibility', $visibilitasAktif);
    }

    $daftarLagu = $queryLagu->latest('id')->paginate(6)->withQueryString();
    $daftarArtis = Artist::orderBy('name')->get();

    return view('my-songs', compact('daftarLagu', 'visibilitasAktif', 'punyaLagu', 'daftarArtis'));
})->name('my.songs');
```

<!-- sumber: routes/web.php::my.songs -->

3. ### **Fitur Pembuatan dan Pengelolaan Chord Sheet (Metadata, Section, dan Baris Lirik)**

   Pengelolaan *chord sheet* dimulai dari pembuatan lagu baru pada fungsi `store()` di `SongController` (Listing 5.8). Untuk mencegah *race condition* pada pemeriksaan batas kuota `song_limit` bagi pengguna non-administrator, fungsi ini menggunakan transaksi basis data dengan penguncian baris (`lockForUpdate()`) pada rekaman pengguna sebelum memeriksa jumlah lagu aktif dan membuat entri artis secara otomatis apabila belum terdaftar (`Artist::firstOrCreate()`). Pemuatan halaman *Simple Editor* dan *Beat Editor* ditangani oleh fungsi `editorSimple()` dan `editorBeat()` (Listing 5.9) yang sama-sama memvalidasi otorisasi `update` melalui `SongPolicy` serta menyiapkan struktur data terpadu; khusus pada *Beat Editor*, layanan `BeatGridBuilder` dipanggil untuk membangun struktur grid birama. Pembaruan metadata lagu, sinkronisasi kategori *many-to-many*, dan unggahan *backing track* opsional ditangani oleh `SongController::update()` (Listing 5.10), sedangkan penghapusan lagu dilakukan melalui `SongController::destroy()` yang mendelegasikan pembersihan berkas audio fisik ke `Song::deleteWithFiles()` (Listing 5.11). Untuk manipulasi struktur isi lagu secara asinkron (AJAX), operasi CRUD bagian lagu beserta normalisasi urutan `sequence` ditangani oleh `SongSectionController` (Listing 5.12), sedangkan pengelolaan baris lirik ditangani oleh `LyricLineController` (Listing 5.13), termasuk penyesuaian otomatis ketika teks lirik dipendekkan agar koordinat `position` yang melampaui panjang teks baru direset menjadi `null` atau dihapus bila belum memiliki `start_beat`.

###### **Listing 5.8** Fungsi store() pada SongController

```php
public function store(Request $request)
{
    // 1. Otorisasi & Validasi Input
    $inputTervalidasi = $request->validate([
        'title' => 'required|string|max:120',
        'artist' => ['nullable', 'string', 'max:255'],
        'default_key' => ['nullable', 'string', 'max:45'],
        'bpm' => 'required|integer|min:40|max:240',
        'time_signature' => 'required|string|in:4/4,3/4,2/4,6/8',
        'visibility' => 'required|in:public,private',
    ]);

    // 2. Query Database (Transaksi + lockForUpdate mencegah race condition kuota)
    $namaArtisBersih = isset($inputTervalidasi['artist']) ? trim($inputTervalidasi['artist']) : '';
    [$pembilangBar, $penyebutBar] = explode('/', $inputTervalidasi['time_signature']);
    $kunciDasarBersih = isset($inputTervalidasi['default_key']) ? trim($inputTervalidasi['default_key']) : '';

    $hasilPembuatan = DB::transaction(function () use ($inputTervalidasi, $namaArtisBersih, $pembilangBar, $penyebutBar, $kunciDasarBersih) {
        $penggunaTerkunci = User::where('id', auth()->id())->lockForUpdate()->firstOrFail();

        if ($penggunaTerkunci->role !== 'admin') {
            $jumlahLaguSaatIni = Song::where('user_id', $penggunaTerkunci->id)->count();
            if ($jumlahLaguSaatIni >= $penggunaTerkunci->song_limit) {
                return [
                    'quota_exceeded' => true,
                    'song_limit'     => $penggunaTerkunci->song_limit,
                    'song'           => null,
                ];
            }
        }

        $idArtis = null;
        if ($namaArtisBersih !== '') {
            $artisTerkait = Artist::firstOrCreate(['name' => $namaArtisBersih]);
            $idArtis = $artisTerkait->id;
        }

        $laguBaru = Song::create([
            'user_id'                    => $penggunaTerkunci->id,
            'title'                      => $inputTervalidasi['title'],
            'artist_id'                  => $idArtis,
            'default_key'                => $kunciDasarBersih !== '' ? $kunciDasarBersih : null,
            'bpm'                        => (int) $inputTervalidasi['bpm'],
            'time_signature_numerator'   => (int) $pembilangBar,
            'time_signature_denominator' => (int) $penyebutBar,
            'visibility'                 => $inputTervalidasi['visibility'],
        ]);

        return [
            'quota_exceeded' => false,
            'song_limit'     => $penggunaTerkunci->song_limit,
            'song'           => $laguBaru,
        ];
    });

    if ($hasilPembuatan['quota_exceeded']) {
        return back()->with('error', 'Batas kuota lagu (' . $hasilPembuatan['song_limit'] . ' lagu) telah tercapai. Hapus lagu lama untuk membuat lagu baru.');
    }

    $laguBaru = $hasilPembuatan['song'];

    // 3. Response / Render View
    return redirect()->route('my.songs')->with('status', 'Lagu "' . $laguBaru->title . '" berhasil dibuat.');
}
```

<!-- sumber: app/Http/Controllers/SongController.php::store -->

###### **Listing 5.9** Fungsi editorSimple() dan editorBeat() pada SongController

```php
public function editorSimple(Song $lagu): View
{
    // 1. Otorisasi & Validasi Input
    Gate::authorize('update', $lagu);

    // 2. Query Database
    $dataTampilan = $this->prepareEditorViewData($lagu, 'position');

    // 3. Response / Render View
    return view('songs.editor-simple', $dataTampilan);
}

public function editorBeat(Song $lagu, BeatGridBuilder $pembuatGridBeat): View
{
    // 1. Otorisasi & Validasi Input
    Gate::authorize('update', $lagu);

    // 2. Query Database
    $dataTampilan = $this->prepareEditorViewData($lagu, 'start_beat');
    $beatPerBar = max(1, (int) ($lagu->time_signature_numerator ?? 4));
    $dataTampilan['gridBeat'] = $pembuatGridBeat->buildForSections($dataTampilan['dataEditor']['sections'], $beatPerBar);

    // 3. Response / Render View
    return view('songs.editor-beat', $dataTampilan);
}
```

<!-- sumber: app/Http/Controllers/SongController.php::editorSimple -->

###### **Listing 5.10** Fungsi update() pada SongController

```php
public function update(Request $request, Song $lagu): JsonResponse|RedirectResponse
{
    // 1. Otorisasi & Validasi Input
    Gate::authorize('update', $lagu);

    $maksUkuranMb = (int) config('chordcue.backing_track_max_mb', 15);
    $maksUkuranKb = $maksUkuranMb * 1024;

    $inputTervalidasi = $request->validate([
        'title'           => ['required', 'string', 'max:120'],
        'artist'          => ['nullable', 'string', 'max:255'],
        'default_key'     => ['nullable', 'string', 'max:45'],
        'bpm'             => ['required', 'integer', 'min:40', 'max:240'],
        'time_signature'  => ['required', 'string', 'in:4/4,3/4,2/4,6/8'],
        'visibility'      => ['required', 'in:public,private'],
        'backing_track'   => ['nullable', 'file', 'mimes:mp3', 'max:' . $maksUkuranKb],
        'sync_categories' => ['nullable', 'boolean'],
        'category_ids'    => ['nullable', 'array'],
        'category_ids.*'  => ['integer', 'exists:categories,id'],
    ]);

    // 2. Query Database
    $namaArtisBersih = isset($inputTervalidasi['artist']) ? trim($inputTervalidasi['artist']) : '';
    $artisTerkait = $namaArtisBersih !== ''
        ? Artist::firstOrCreate(['name' => $namaArtisBersih])
        : null;

    [$pembilangBar, $penyebutBar] = explode('/', $inputTervalidasi['time_signature']);
    $kunciDasarBersih = isset($inputTervalidasi['default_key']) ? trim($inputTervalidasi['default_key']) : '';

    $dataPembaruan = [
        'title'                      => trim($inputTervalidasi['title']),
        'artist_id'                  => $artisTerkait ? $artisTerkait->id : null,
        'default_key'                => $kunciDasarBersih !== '' ? $kunciDasarBersih : null,
        'bpm'                        => (int) $inputTervalidasi['bpm'],
        'time_signature_numerator'   => (int) $pembilangBar,
        'time_signature_denominator' => (int) $penyebutBar,
        'visibility'                 => $inputTervalidasi['visibility'],
    ];

    if ($request->hasFile('backing_track')) {
        if ($lagu->backing_track_path && Storage::disk('public')->exists($lagu->backing_track_path)) {
            Storage::disk('public')->delete($lagu->backing_track_path);
        }

        $dataPembaruan['backing_track_path'] = $request->file('backing_track')->store('backing-tracks', 'public');
        if ($lagu->backing_track_offset === null) {
            $dataPembaruan['backing_track_offset'] = 0.000;
        }
    }

    $lagu->update($dataPembaruan);

    if ($request->boolean('sync_categories') || array_key_exists('category_ids', $inputTervalidasi)) {
        $daftarIdSinkron = array_map('intval', $inputTervalidasi['category_ids'] ?? []);
        $lagu->categories()->sync($daftarIdSinkron);
    }

    // 3. Response / Render View
    if ($request->expectsJson()) {
        $urlBackingTrack = ($lagu->backing_track_path && Storage::disk('public')->exists($lagu->backing_track_path))
            ? Storage::disk('public')->url($lagu->backing_track_path)
            : null;

        return response()->json([
            'success' => true,
            'message' => 'Perubahan lagu berhasil disimpan.',
            'song'    => [
                'id'                   => $lagu->id,
                'title'                => $lagu->title,
                'artist'               => $artisTerkait ? $artisTerkait->name : '',
                'default_key'          => $lagu->default_key ?? '',
                'bpm'                  => (int) $lagu->bpm,
                'time_signature'       => $lagu->time_signature_numerator . '/' . $lagu->time_signature_denominator,
                'visibility'           => $lagu->visibility,
                'category_ids'         => $lagu->categories()->pluck('categories.id')->map(fn ($id) => (int) $id)->all(),
                'backing_track_path'   => $lagu->backing_track_path,
                'backing_track_url'    => $urlBackingTrack,
                'backing_track_offset' => $lagu->backing_track_offset !== null ? (float) $lagu->backing_track_offset : 0.0,
            ],
        ]);
    }

    return redirect()->route('songs.editor.simple', $lagu)->with('status', 'Perubahan lagu berhasil disimpan.');
}
```

<!-- sumber: app/Http/Controllers/SongController.php::update -->

###### **Listing 5.11** Fungsi destroy() pada SongController dan deleteWithFiles() pada model Song

```php
// app/Http/Controllers/SongController.php
public function destroy(Song $lagu): RedirectResponse
{
    Gate::authorize('delete', $lagu);

    $lagu->deleteWithFiles();

    return back()->with('status', 'Lagu berhasil dihapus.');
}

// app/Models/Song.php
public function deleteWithFiles(): void
{
    if ($this->backing_track_path && Storage::disk('public')->exists($this->backing_track_path)) {
        Storage::disk('public')->delete($this->backing_track_path);
    }

    $this->delete();
}
```

<!-- sumber: app/Http/Controllers/SongController.php::destroy -->

###### **Listing 5.12** Fungsi store(), update(), dan destroy() pada SongSectionController

```php
public function store(Request $request, Song $lagu): JsonResponse
{
    Gate::authorize('update', $lagu);

    $inputTervalidasi = $request->validate([
        'name'     => ['required', 'string', 'max:120'],
        'sequence' => ['nullable', 'integer', 'min:1'],
    ]);

    $sectionTersimpan = DB::transaction(function () use ($lagu, $inputTervalidasi) {
        Song::where('id', $lagu->id)->lockForUpdate()->first();

        $daftarSectionAda = SongSection::where('song_id', $lagu->id)
            ->orderBy('sequence')->orderBy('id')->get()->all();

        $urutanDiminta = isset($inputTervalidasi['sequence'])
            ? (int) $inputTervalidasi['sequence']
            : count($daftarSectionAda) + 1;
        $urutanTarget = max(1, min($urutanDiminta, count($daftarSectionAda) + 1));

        $sectionBaru = SongSection::create([
            'song_id'  => $lagu->id,
            'name'     => trim($inputTervalidasi['name']),
            'sequence' => $urutanTarget,
        ]);

        array_splice($daftarSectionAda, $urutanTarget - 1, 0, [$sectionBaru]);
        $this->normalizeSectionSequences($daftarSectionAda);

        return $sectionBaru->fresh();
    });

    return response()->json([
        'success' => true,
        'message' => 'Section berhasil ditambahkan.',
        'section' => [
            'id'       => $sectionTersimpan->id,
            'song_id'  => $sectionTersimpan->song_id,
            'name'     => $sectionTersimpan->name,
            'sequence' => $sectionTersimpan->sequence,
            'lines'    => [],
        ],
    ], 201);
}

public function update(Request $request, SongSection $section): JsonResponse
{
    $section->loadMissing('song');
    Gate::authorize('update', $section->song);

    $inputTervalidasi = $request->validate([
        'name'     => ['sometimes', 'required', 'string', 'max:120'],
        'sequence' => ['sometimes', 'required', 'integer', 'min:1'],
    ]);

    $sectionDiperbarui = DB::transaction(function () use ($section, $inputTervalidasi) {
        Song::where('id', $section->song_id)->lockForUpdate()->first();

        if (array_key_exists('name', $inputTervalidasi)) {
            $section->update(['name' => trim($inputTervalidasi['name'])]);
        }

        if (array_key_exists('sequence', $inputTervalidasi)) {
            $daftarSectionLain = SongSection::where('song_id', $section->song_id)
                ->where('id', '!=', $section->id)
                ->orderBy('sequence')->orderBy('id')->get()->all();

            $urutanTarget = max(1, min((int) $inputTervalidasi['sequence'], count($daftarSectionLain) + 1));
            array_splice($daftarSectionLain, $urutanTarget - 1, 0, [$section]);
            $this->normalizeSectionSequences($daftarSectionLain);
        }

        return $section->fresh();
    });

    return response()->json([
        'success' => true,
        'message' => 'Section berhasil diperbarui.',
        'section' => [
            'id'       => $sectionDiperbarui->id,
            'song_id'  => $sectionDiperbarui->song_id,
            'name'     => $sectionDiperbarui->name,
            'sequence' => $sectionDiperbarui->sequence,
        ],
    ]);
}

public function destroy(SongSection $section): JsonResponse
{
    $section->loadMissing('song');
    Gate::authorize('update', $section->song);
    $idLagu = $section->song_id;

    DB::transaction(function () use ($section, $idLagu) {
        Song::where('id', $idLagu)->lockForUpdate()->first();
        $section->delete();

        $daftarSectionTersisa = SongSection::where('song_id', $idLagu)
            ->orderBy('sequence')->orderBy('id')->get()->all();

        $this->normalizeSectionSequences($daftarSectionTersisa);
    });

    return response()->json([
        'success' => true,
        'message' => 'Section berhasil dihapus.',
    ]);
}
```

<!-- sumber: app/Http/Controllers/SongSectionController.php::store -->

###### **Listing 5.13** Fungsi store(), update(), dan destroy() pada LyricLineController

```php
public function store(Request $request, SongSection $section): JsonResponse
{
    $section->loadMissing('song');
    Gate::authorize('update', $section->song);

    $inputTervalidasi = $request->validate([
        'content'     => ['required', 'string', 'max:2000'],
        'line_number' => ['nullable', 'integer', 'min:1'],
    ]);

    $barisTersimpan = DB::transaction(function () use ($section, $inputTervalidasi) {
        Song::where('id', $section->song_id)->lockForUpdate()->first();

        $daftarBarisAda = LyricLine::where('song_section_id', $section->id)
            ->orderBy('line_number')->orderBy('id')->get()->all();

        $nomorBarisDiminta = isset($inputTervalidasi['line_number'])
            ? (int) $inputTervalidasi['line_number']
            : count($daftarBarisAda) + 1;
        $nomorBarisTarget = max(1, min($nomorBarisDiminta, count($daftarBarisAda) + 1));

        $barisBaru = LyricLine::create([
            'song_section_id' => $section->id,
            'line_number'     => $nomorBarisTarget,
            'content'         => $inputTervalidasi['content'],
        ]);

        array_splice($daftarBarisAda, $nomorBarisTarget - 1, 0, [$barisBaru]);
        $this->normalizeLineNumbers($daftarBarisAda);

        return $barisBaru->fresh();
    });

    return response()->json([
        'success' => true,
        'message' => 'Baris lirik berhasil ditambahkan.',
        'line'    => [
            'id'              => $barisTersimpan->id,
            'song_section_id' => $barisTersimpan->song_section_id,
            'line_number'     => $barisTersimpan->line_number,
            'content'         => $barisTersimpan->content,
            'placements'      => [],
        ],
    ], 201);
}

public function update(Request $request, LyricLine $baris): JsonResponse
{
    $baris->loadMissing('section.song');
    Gate::authorize('update', $baris->section->song);

    $inputTervalidasi = $request->validate([
        'content'     => ['sometimes', 'required', 'string', 'max:2000'],
        'line_number' => ['sometimes', 'required', 'integer', 'min:1'],
    ]);

    $barisDiperbarui = DB::transaction(function () use ($baris, $inputTervalidasi) {
        Song::where('id', $baris->section->song_id)->lockForUpdate()->first();

        if (array_key_exists('content', $inputTervalidasi)) {
            $baris->update(['content' => $inputTervalidasi['content']]);
        }

        if (array_key_exists('line_number', $inputTervalidasi)) {
            $daftarBarisLain = LyricLine::where('song_section_id', $baris->song_section_id)
                ->where('id', '!=', $baris->id)
                ->orderBy('line_number')->orderBy('id')->get()->all();

            $nomorBarisTarget = max(1, min((int) $inputTervalidasi['line_number'], count($daftarBarisLain) + 1));
            array_splice($daftarBarisLain, $nomorBarisTarget - 1, 0, [$baris]);
            $this->normalizeLineNumbers($daftarBarisLain);
        }

        // Bersihkan posisi huruf chord jika teks lirik dipendekkan
        if (array_key_exists('content', $inputTervalidasi)) {
            $panjangBaru = mb_strlen($baris->content, 'UTF-8');
            foreach ($baris->placements()->get() as $itemPenempatan) {
                if ($itemPenempatan->position !== null && (int) $itemPenempatan->position >= $panjangBaru) {
                    if ($itemPenempatan->start_beat === null) {
                        $itemPenempatan->delete();
                    } else {
                        $itemPenempatan->update(['position' => null]);
                    }
                }
            }
        }

        return $baris->fresh(['placements.chord']);
    });

    return response()->json([
        'success' => true,
        'message' => 'Baris lirik berhasil diperbarui.',
        'line'    => $barisDiperbarui,
    ]);
}

public function destroy(LyricLine $baris): JsonResponse
{
    $baris->loadMissing('section.song');
    Gate::authorize('update', $baris->section->song);
    $idSection = $baris->song_section_id;
    $idLagu = $baris->section->song_id;

    DB::transaction(function () use ($baris, $idSection, $idLagu) {
        Song::where('id', $idLagu)->lockForUpdate()->first();
        $baris->delete();

        $daftarBarisTersisa = LyricLine::where('song_section_id', $idSection)
            ->orderBy('line_number')->orderBy('id')->get()->all();

        $this->normalizeLineNumbers($daftarBarisTersisa);
    });

    return response()->json([
        'success' => true,
        'message' => 'Baris lirik berhasil dihapus.',
    ]);
}
```

<!-- sumber: app/Http/Controllers/LyricLineController.php::update -->

4. ### **Fitur Penempatan Chord dan Pembentukan Grid Birama**

   Pembentukan struktur grid birama pada *Beat Editor* dilakukan oleh layanan `BeatGridBuilder::buildForSections()` (Listing 5.14). Algoritma ini memetakan seluruh penempatan *chord* ber-`start_beat` pada setiap baris lirik menjadi rangkaian birama lokal dan global berdasarkan pembilang tanda birama (`time_signature_numerator`), dengan menambahkan satu birama kosong tambahan di ujung setiap baris (`is_empty_trailing`) agar pengguna selalu memiliki ruang untuk memperluas ketukan secara dinamis. Pada sisi penyimpanan, `ChordPlacementController::store()` (Listing 5.15) dan `update()` (Listing 5.16) menggunakan penguncian baris pada lagu induk di dalam transaksi untuk menjamin keunikan koordinat `position` (dalam satu baris lirik) serta keunikan `start_beat` (secara global dalam satu lagu). Apabila target koordinat telah ditempati *chord* lain dan bendera `force` bernilai `false`, server mengembalikan respons HTTP `409 Conflict` beserta detail *chord* pemicu konflik agar antarmuka menampilkan dialog konfirmasi penimpaan. Sementara itu, fungsi `release()` memungkinkan pelepasan salah satu koordinat (`position` atau `start_beat`) secara independen tanpa mengganggu pasangan koordinatnya, sedangkan `destroy()` menghapus entri penempatan *chord* secara penuh dari kedua editor (Listing 5.17).

###### **Listing 5.14** Fungsi buildForSections() pada BeatGridBuilder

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
                $barAwal = $this->barOfBeat(min($daftarKunciBeat), $beatPerBarAman);
                $barAkhirTerpakai = $this->barOfBeat(max($daftarKunciBeat), $beatPerBarAman);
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

            $petaGridBaris[(int) $itemBaris['id']] = [
                'bar_awal'           => $barAwal,
                'bar_akhir_terpakai' => $barAkhirTerpakai,
                'bars'               => $daftarBar,
            ];
        }
    }

    return $petaGridBaris;
}
```

<!-- sumber: app/Services/BeatGridBuilder.php::buildForSections -->

###### **Listing 5.15** Fungsi store() pada ChordPlacementController

```php
public function store(Request $request, LyricLine $baris): JsonResponse
{
    $baris->loadMissing('section.song');
    $laguInduk = $baris->section->song;
    Gate::authorize('update', $laguInduk);

    $inputTervalidasi = $request->validate([
        'chord_id'   => ['required', 'integer', 'exists:chords,id'],
        'position'   => ['nullable', 'integer', 'min:0'],
        'start_beat' => ['nullable', 'integer', 'min:1'],
        'force'      => ['sometimes', 'boolean'],
    ]);

    $posisiKarakter = isset($inputTervalidasi['position']) ? (int) $inputTervalidasi['position'] : null;
    $beatAwal = isset($inputTervalidasi['start_beat']) ? (int) $inputTervalidasi['start_beat'] : null;
    $paksaTimpa = (bool) ($inputTervalidasi['force'] ?? false);

    if ($posisiKarakter === null && $beatAwal === null) {
        return response()->json(['message' => 'Minimal satu koordinat (position atau start_beat) wajib diisi.'], 422);
    }

    if ($posisiKarakter !== null && $posisiKarakter >= mb_strlen($baris->content, 'UTF-8')) {
        return response()->json(['message' => 'Posisi huruf melebihi panjang teks baris lirik.'], 422);
    }

    $hasilTransaksi = DB::transaction(function () use ($laguInduk, $baris, $inputTervalidasi, $posisiKarakter, $beatAwal, $paksaTimpa) {
        Song::where('id', $laguInduk->id)->lockForUpdate()->first();
        $petaKonflik = [];

        if ($posisiKarakter !== null) {
            $konflikPosisi = ChordPlacement::where('lyric_line_id', $baris->id)
                ->where('position', $posisiKarakter)->with('chord')->first();
            if ($konflikPosisi !== null) {
                $petaKonflik[$konflikPosisi->id] = $konflikPosisi;
            }
        }

        if ($beatAwal !== null) {
            $konflikBeat = ChordPlacement::where('start_beat', $beatAwal)
                ->whereHas('lyricLine.section', fn ($q) => $q->where('song_id', $laguInduk->id))
                ->with('chord')->first();
            if ($konflikBeat !== null) {
                $petaKonflik[$konflikBeat->id] = $konflikBeat;
            }
        }

        $daftarKonflik = array_values($petaKonflik);
        if ($daftarKonflik !== [] && !$paksaTimpa) {
            return ['status' => 409, 'conflicts' => $daftarKonflik];
        }

        foreach ($daftarKonflik as $penempatanKonflik) {
            $penempatanKonflik->delete();
        }

        $penempatanBaru = ChordPlacement::create([
            'lyric_line_id' => $baris->id,
            'chord_id'      => (int) $inputTervalidasi['chord_id'],
            'position'      => $posisiKarakter,
            'start_beat'    => $beatAwal,
        ]);
        $penempatanBaru->load('chord');

        return ['status' => 201, 'placement' => $penempatanBaru];
    });

    if ($hasilTransaksi['status'] === 409) {
        return response()->json([
            'message'   => 'Koordinat target sudah digunakan oleh chord lain.',
            'conflict'  => $hasilTransaksi['conflicts'][0],
            'conflicts' => $hasilTransaksi['conflicts'],
        ], 409);
    }

    return response()->json([
        'success'   => true,
        'message'   => 'Chord berhasil ditempatkan.',
        'placement' => $hasilTransaksi['placement'],
    ], 201);
}
```

<!-- sumber: app/Http/Controllers/ChordPlacementController.php::store -->

###### **Listing 5.16** Fungsi update() pada ChordPlacementController

```php
public function update(Request $request, ChordPlacement $penempatan): JsonResponse
{
    $penempatan->loadMissing('lyricLine.section.song');
    $barisInduk = $penempatan->lyricLine;
    $laguInduk = $barisInduk->section->song;
    Gate::authorize('update', $laguInduk);

    $inputTervalidasi = $request->validate([
        'position'   => ['sometimes', 'required', 'integer', 'min:0'],
        'start_beat' => ['sometimes', 'required', 'integer', 'min:1'],
        'force'      => ['sometimes', 'boolean'],
    ]);

    $adaPosisi = array_key_exists('position', $inputTervalidasi);
    $adaBeatAwal = array_key_exists('start_beat', $inputTervalidasi);

    if (!$adaPosisi && !$adaBeatAwal) {
        return response()->json(['message' => 'Koordinat position atau start_beat wajib dikirim.'], 422);
    }

    if ($adaPosisi && (int) $inputTervalidasi['position'] >= mb_strlen($barisInduk->content, 'UTF-8')) {
        return response()->json(['message' => 'Posisi huruf melebihi panjang teks baris lirik.'], 422);
    }

    $paksaTimpa = (bool) ($inputTervalidasi['force'] ?? false);

    $hasilTransaksi = DB::transaction(function () use ($laguInduk, $barisInduk, $penempatan, $inputTervalidasi, $adaPosisi, $adaBeatAwal, $paksaTimpa) {
        Song::where('id', $laguInduk->id)->lockForUpdate()->first();
        $petaKonflik = [];

        if ($adaPosisi) {
            $konflikPosisi = ChordPlacement::where('lyric_line_id', $barisInduk->id)
                ->where('position', (int) $inputTervalidasi['position'])
                ->where('id', '!=', $penempatan->id)->with('chord')->first();
            if ($konflikPosisi !== null) {
                $petaKonflik[$konflikPosisi->id] = $konflikPosisi;
            }
        }

        if ($adaBeatAwal) {
            $konflikBeat = ChordPlacement::where('start_beat', (int) $inputTervalidasi['start_beat'])
                ->where('id', '!=', $penempatan->id)
                ->whereHas('lyricLine.section', fn ($q) => $q->where('song_id', $laguInduk->id))
                ->with('chord')->first();
            if ($konflikBeat !== null) {
                $petaKonflik[$konflikBeat->id] = $konflikBeat;
            }
        }

        $daftarKonflik = array_values($petaKonflik);
        if ($daftarKonflik !== [] && !$paksaTimpa) {
            return ['status' => 409, 'conflicts' => $daftarKonflik];
        }

        foreach ($daftarKonflik as $penempatanKonflik) {
            $penempatanKonflik->delete();
        }

        if ($adaPosisi) {
            $penempatan->position = (int) $inputTervalidasi['position'];
        }
        if ($adaBeatAwal) {
            $penempatan->start_beat = (int) $inputTervalidasi['start_beat'];
        }
        $penempatan->save();
        $penempatan->load('chord');

        return ['status' => 200, 'placement' => $penempatan];
    });

    if ($hasilTransaksi['status'] === 409) {
        return response()->json([
            'message'   => 'Koordinat target sudah digunakan oleh chord lain.',
            'conflict'  => $hasilTransaksi['conflicts'][0],
            'conflicts' => $hasilTransaksi['conflicts'],
        ], 409);
    }

    return response()->json([
        'success'   => true,
        'message'   => 'Posisi chord berhasil diperbarui.',
        'placement' => $hasilTransaksi['placement'],
    ]);
}
```

<!-- sumber: app/Http/Controllers/ChordPlacementController.php::update -->

###### **Listing 5.17** Fungsi release() dan destroy() pada ChordPlacementController

```php
public function release(Request $request, ChordPlacement $penempatan): JsonResponse
{
    $penempatan->loadMissing('lyricLine.section.song');
    Gate::authorize('update', $penempatan->lyricLine->section->song);

    $inputTervalidasi = $request->validate([
        'coordinate' => ['required', 'in:position,start_beat'],
    ]);

    $koordinatDilepas = $inputTervalidasi['coordinate'];
    $penempatan->{$koordinatDilepas} = null;
    $penempatan->save();
    $penempatan->load('chord');

    return response()->json([
        'success'   => true,
        'message'   => 'Koordinat placement berhasil dilepas.',
        'placement' => $penempatan,
    ]);
}

public function destroy(ChordPlacement $penempatan): JsonResponse
{
    $penempatan->loadMissing('lyricLine.section.song');
    Gate::authorize('update', $penempatan->lyricLine->section->song);

    $penempatan->delete();

    return response()->json([
        'success' => true,
        'message' => 'Chord berhasil dihapus dari baris lirik.',
    ]);
}
```

<!-- sumber: app/Http/Controllers/ChordPlacementController.php::release -->

5. ### **Fitur Pembentukan Pelafalan dan Konversi Audio Text-to-Speech (TTS)**

   Pembentukan teks pelafalan Bahasa Indonesia dari simbol notasi *chord* diimplementasikan pada kelas layanan `PronunciationGenerator` dengan aturan terpusat pada `config/pronunciation.php`. Fungsi `generate()` (Listing 5.18) memisahkan *slash bass chord* (misalnya `E/G#` menjadi `E` dan `G#`), mengurai nada akar (*root note*), lalu menggabungkan hasil tokenisasi kualitas, ekstensi, dan angka. Pembentukan token nada tunggal ditangani oleh `buildNoteToken()`, sedangkan penguraian akhiran (*suffix*) menggunakan metode *greedy longest-match* pada `tokenizeSuffix()` (Listing 5.19) agar simbol majemuk seperti `maj7`, `sus4`, `add`, atau `6/9` dicocokkan lebih dahulu dibanding simbol tunggal, serta membedakan tanda minus `-` setelah angka sebagai `mol` (misalnya `C7-5`) dan di posisi lain sebagai `minor`. Sebelum dikirim ke mesin TTS, lapisan opsional `applyTtsRespelling()` (Listing 5.20) dapat menyesuaikan ejaan fonetik tanpa mengubah data `pronunciation` di basis data.

   Tahap konversi teks menjadi berkas audio MP3 dijalankan secara asinkron oleh *background job* `GenerateChordAudio` melalui antrean Laravel Queue (Listing 5.21). Kelas ini mengimplementasikan antarmuka `ShouldQueue` sekaligus `ShouldBeUnique` dengan metode `uniqueId()` untuk mencegah duplikasi antrean *job* ketika *player* melakukan *polling* berkala, sembari tetap mengizinkan regenerasi paksa (`$force = true`) oleh administrator melalui akhiran UUID unik. Fungsi statis `fileName()` menyaring nama *chord* menjadi nama berkas aman lintas sistem operasi (`#` menjadi `kres`, `/` menjadi `on`, seluruh huruf kecil, dan menghapus karakter non-alfanumerik). Di dalam `handle()`, sistem terlebih dahulu memeriksa apakah berkas audio sudah tersedia guna menghindari sintesis berulang, kemudian memanggil `synthesizeViaPhpPackage()` yang menggunakan pustaka PHP native `afaya/edge-tts` (`andresayac/edge-tts-php`) sebagai *driver* bawaan (dengan opsi *fallback* CLI Python `edge-tts` apabila `TTS_DRIVER=python`), memverifikasi ukuran berkas lebih dari 0 byte, dan mencatat jalur berkas ke kolom `chords.file_path`.

###### **Listing 5.18** Fungsi generate() pada PronunciationGenerator

```php
public function generate(string $namaChord): string
{
    $teksBersih = trim($namaChord);
    if ($teksBersih === '') {
        return '';
    }

    $configAktif = $this->loadConfig();

    // 1. Cek pemisahan slash bass chord (contoh: 'C#/D', 'G/Bb', 'F#m7/C#')
    $chordUtama = $teksBersih;
    $bagianBas = null;

    if (preg_match('/^(.*?)\/([A-G][#b♯♭]?)$/u', $teksBersih, $cocokGarisMiring)) {
        $chordUtama = $cocokGarisMiring[1];
        $bagianBas = $cocokGarisMiring[2];
    }

    $daftarToken = [];

    // 2. Parse nada akar (root note) dan aksidental pada main chord
    if (preg_match('/^([A-G])([#b♯♭]?)(.*)$/u', $chordUtama, $cocokNadaDasar)) {
        $daftarToken[] = $this->buildNoteToken($cocokNadaDasar[1], $cocokNadaDasar[2], $configAktif);

        // 3. Parse bagian suffix (kualitas, ekstensi, alterasi, angka)
        if (trim($cocokNadaDasar[3]) !== '') {
            foreach ($this->tokenizeSuffix($cocokNadaDasar[3], $configAktif) as $token) {
                $daftarToken[] = $token;
            }
        }
    } else {
        $daftarToken = $this->tokenizeSuffix($chordUtama, $configAktif);
    }

    // 4. Parse bagian bass note jika ada slash chord
    if ($bagianBas !== null) {
        $kataGarisMiring = isset($configAktif['slash']) && is_string($configAktif['slash'])
            ? trim($configAktif['slash'])
            : '';

        if ($kataGarisMiring !== '') {
            $daftarToken[] = $kataGarisMiring;
        }

        if (preg_match('/^([A-G])([#b♯♭]?)$/u', $bagianBas, $cocokBas)) {
            $daftarToken[] = $this->buildNoteToken($cocokBas[1], $cocokBas[2], $configAktif);
        } else {
            $daftarToken[] = $bagianBas;
        }
    }

    return trim(preg_replace('/\s+/u', ' ', implode(' ', $daftarToken)) ?? '');
}
```

<!-- sumber: app/Services/PronunciationGenerator.php::generate -->

###### **Listing 5.19** Fungsi buildNoteToken() dan tokenizeSuffix() pada PronunciationGenerator

```php
private function buildNoteToken(string $hurufNada, string $tandaAksidental, array $configAktif): string
{
    $petaNada = $configAktif['notes'] ?? [];
    $petaAksidental = $configAktif['accidentals'] ?? [];
    $daftarNadaSpasi = $configAktif['spaced_accidental_notes'] ?? [];
    $pakaiMolKhusus = (bool) ($configAktif['use_irregular_flats'] ?? false);
    $daftarMolKhusus = $configAktif['irregular_flats'] ?? [];

    $nadaTerucap = $petaNada[$hurufNada] ?? $hurufNada;
    if ($tandaAksidental === '') {
        return $nadaTerucap;
    }

    $apakahAksidentalMol = ($tandaAksidental === 'b' || $tandaAksidental === '♭');
    if ($apakahAksidentalMol && $pakaiMolKhusus && isset($daftarMolKhusus[$hurufNada])) {
        return (string) $daftarMolKhusus[$hurufNada];
    }

    $akhiranAksidental = $petaAksidental[$tandaAksidental] ?? $tandaAksidental;
    if (in_array($hurufNada, $daftarNadaSpasi, true)) {
        return $nadaTerucap . ' ' . $akhiranAksidental;
    }

    return $nadaTerucap . $akhiranAksidental;
}

private function tokenizeSuffix(string $akhiranChord, array $configAktif): array
{
    $akhiranBersih = trim(str_replace(['(', ')', '[', ']'], ' ', $akhiranChord));
    $petaAngkaTerpisah = $this->getSortedSplitNumbersMap($configAktif);
    $simbolMultiKarakter = $this->getSortedSymbolsByLength($configAktif, true);
    $simbolSatuKarakter = $this->getSortedSymbolsByLength($configAktif, false);
    $aksidentalAkhiran = $this->getActiveSuffixAccidentals($configAktif);

    $daftarToken = [];
    $posisiKursor = 0;
    $panjangAkhiran = mb_strlen($akhiranBersih, 'UTF-8');
    $apakahTokenSebelumnyaAngka = false;

    while ($posisiKursor < $panjangAkhiran) {
        $karakter = mb_substr($akhiranBersih, $posisiKursor, 1, 'UTF-8');
        if ($karakter === ' ') {
            $posisiKursor++;
            continue;
        }

        // 1. Cek angka majemuk khusus seperti '6/9' dan '69'
        $cocokAngkaTerpisah = false;
        foreach ($petaAngkaTerpisah as $polaRegex => $daftarBagianAngka) {
            $teksPola = (string) $polaRegex;
            $panjangPola = mb_strlen($teksPola, 'UTF-8');
            if (mb_substr($akhiranBersih, $posisiKursor, $panjangPola, 'UTF-8') === $teksPola) {
                foreach ($daftarBagianAngka as $itemBagianAngka) {
                    foreach ($this->formatNumberTokens((string) $itemBagianAngka, $configAktif) as $tokenAngka) {
                        $daftarToken[] = $tokenAngka;
                    }
                }
                $posisiKursor += $panjangPola;
                $apakahTokenSebelumnyaAngka = true;
                $cocokAngkaTerpisah = true;
                break;
            }
        }
        if ($cocokAngkaTerpisah) {
            continue;
        }

        // 2. Greedy longest-match untuk simbol multi-karakter
        $cocokSimbolMulti = false;
        foreach ($simbolMultiKarakter as $simbol => $kataUcap) {
            $panjangSimbol = mb_strlen($simbol, 'UTF-8');
            if (mb_substr($akhiranBersih, $posisiKursor, $panjangSimbol, 'UTF-8') === $simbol) {
                $daftarToken[] = $kataUcap;
                $posisiKursor += $panjangSimbol;
                $apakahTokenSebelumnyaAngka = false;
                $cocokSimbolMulti = true;
                break;
            }
        }
        if ($cocokSimbolMulti) {
            continue;
        }

        // 3. Tanda minus setelah angka berarti mol; selain itu diproses sebagai simbol kualitas
        if ($karakter === '-' && $apakahTokenSebelumnyaAngka) {
            $daftarToken[] = $aksidentalAkhiran['b'] ?? $aksidentalAkhiran['♭'] ?? '-';
            $posisiKursor++;
            $apakahTokenSebelumnyaAngka = false;
            continue;
        }

        // 4. Aksidental di dalam suffix ('#', '♯', 'b', '♭')
        if (isset($aksidentalAkhiran[$karakter])) {
            $daftarToken[] = $aksidentalAkhiran[$karakter];
            $posisiKursor++;
            $apakahTokenSebelumnyaAngka = false;
            continue;
        }

        // 5. Simbol satu karakter ('M', 'm', 'o', '+', dll.)
        if (isset($simbolSatuKarakter[$karakter])) {
            $daftarToken[] = $simbolSatuKarakter[$karakter];
            $posisiKursor++;
            $apakahTokenSebelumnyaAngka = false;
            continue;
        }

        // 6. Rangkaian digit angka ekstensi (2, 4, 5, 6, 7, 9, 11, 13)
        if (ctype_digit($karakter)) {
            $deretAngka = '';
            while ($posisiKursor < $panjangAkhiran) {
                $karakterBerikutnya = mb_substr($akhiranBersih, $posisiKursor, 1, 'UTF-8');
                if (!ctype_digit($karakterBerikutnya)) {
                    break;
                }
                $deretAngka .= $karakterBerikutnya;
                $posisiKursor++;
            }
            foreach ($this->formatNumberTokens($deretAngka, $configAktif) as $tokenAngka) {
                $daftarToken[] = $tokenAngka;
            }
            $apakahTokenSebelumnyaAngka = true;
            continue;
        }

        $daftarToken[] = $karakter;
        $posisiKursor++;
        $apakahTokenSebelumnyaAngka = false;
    }

    return $daftarToken;
}
```

<!-- sumber: app/Services/PronunciationGenerator.php::tokenizeSuffix -->

###### **Listing 5.20** Fungsi applyTtsRespelling() pada PronunciationGenerator

```php
public function applyTtsRespelling(string $teksPelafalan): string
{
    $teksPelafalanBersih = trim($teksPelafalan);
    if ($teksPelafalanBersih === '') {
        return '';
    }

    $configAktif = $this->loadConfig();
    $apakahAktif = (bool) ($configAktif['tts_respelling_enabled'] ?? false);
    $petaEjaanUlang = $configAktif['tts_respelling'] ?? [];

    if (!$apakahAktif || !is_array($petaEjaanUlang) || count($petaEjaanUlang) === 0) {
        return $teksPelafalanBersih;
    }

    // Urutkan kata kunci dari yang terpanjang lebih dulu agar tidak saling menimpa
    uksort($petaEjaanUlang, function (string $kataA, string $kataB): int {
        return mb_strlen($kataB, 'UTF-8') <=> mb_strlen($kataA, 'UTF-8');
    });

    $teksHasil = $teksPelafalanBersih;
    foreach ($petaEjaanUlang as $kataAsal => $kataPengganti) {
        if (!is_string($kataAsal) || !is_string($kataPengganti) || $kataAsal === '') {
            continue;
        }

        $polaRegex = '/(?<!\p{L})' . preg_quote($kataAsal, '/') . '(?!\p{L})/iu';
        $hasilGanti = preg_replace($polaRegex, $kataPengganti, $teksHasil);
        if ($hasilGanti !== null) {
            $teksHasil = $hasilGanti;
        }
    }

    return trim(preg_replace('/\s+/u', ' ', $teksHasil) ?? '');
}
```

<!-- sumber: app/Services/PronunciationGenerator.php::applyTtsRespelling -->

###### **Listing 5.21** Fungsi uniqueId(), fileName(), handle(), dan synthesizeViaPhpPackage() pada job GenerateChordAudio

```php
public function uniqueId(): string
{
    return $this->force
        ? 'generate-chord-audio-' . $this->chordId . '-force-' . Str::uuid()->toString()
        : 'generate-chord-audio-' . $this->chordId;
}

public static function fileName(string $chordName): string
{
    // "F#m" -> "fkresm", "Bb" -> "bb", "D/F#" -> "donfkres", "G/B" -> "gonb"
    return Str::of($chordName)
        ->replace(['#', '♯'], 'kres')
        ->replace('/', 'on')
        ->lower()
        ->replaceMatches('/[^a-z0-9]+/', '')
        ->toString();
}

public function handle(): void
{
    $chord = DB::table('chords')->where('id', $this->chordId)->first();
    if (!$chord) {
        return;
    }

    $disk = Storage::disk(config('tts.disk'));
    if (!$this->force && $chord->file_path && $disk->exists($chord->file_path)) {
        return;
    }

    $oldFilePath = $chord->file_path;
    $relative = trim((string) config('tts.directory', 'chords/audio'), '/') . '/' . self::fileName($chord->name) . '.mp3';
    $disk->makeDirectory(dirname($relative));

    if (!$this->force && $disk->exists($relative) && $disk->size($relative) > 0) {
        if ($chord->file_path !== $relative) {
            DB::table('chords')->where('id', $chord->id)->update(['file_path' => $relative]);
        }
        return;
    }

    $rawText = trim($chord->pronunciation) !== '' ? $chord->pronunciation : $chord->name;
    $text = self::formatTextForTts($rawText);
    $driver = strtolower((string) config('tts.driver', 'php'));
    $voice = (string) config('tts.voice', 'id-ID-ArdiNeural');
    $rate = (string) config('tts.rate', '+0%');
    $requestTimeout = max(5, (int) config('tts.timeout', 60));

    $isRunningInQueueWorker = $this->job !== null && !($this->job instanceof SyncJob);
    $maxAttempts = $isRunningInQueueWorker ? 1 : max(1, (int) config('tts.tries', 3));
    $lastErrorOutput = '';
    $succeeded = false;

    for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
        try {
            if ($driver === 'python') {
                $this->synthesizeViaPythonCli($text, $voice, $rate, $disk->path($relative), $requestTimeout);
            } else {
                $audioBinary = $this->synthesizeViaPhpPackage($text, $voice, $rate, $requestTimeout);
                $disk->put($relative, $audioBinary);
            }

            if ($disk->exists($relative) && $disk->size($relative) > 0) {
                $succeeded = true;
                break;
            }
            $lastErrorOutput = 'Berkas audio kosong setelah proses sintesis.';
        } catch (\Throwable $exception) {
            $lastErrorOutput = trim($exception->getMessage());
        }

        if ($attempt < $maxAttempts) {
            $retryDelayMs = str_contains($lastErrorOutput, '429') ? ($attempt * 2000) : ($attempt * 500);
            usleep($retryDelayMs * 1000);
        }
    }

    if (!$succeeded) {
        throw new \RuntimeException("edge-tts ({$driver}) gagal untuk chord {$chord->name}: " . $lastErrorOutput);
    }

    DB::table('chords')->where('id', $chord->id)->update(['file_path' => $relative]);

    if ($oldFilePath && $oldFilePath !== $relative && $disk->exists($oldFilePath)) {
        $disk->delete($oldFilePath);
    }
}

protected function synthesizeViaPhpPackage(string $text, string $voice, string $rate, int $timeout): string
{
    $clientOptions = ['timeout' => $timeout];

    $wssUrl = config('tts.wss_url');
    if (is_string($wssUrl) && trim($wssUrl) !== '') {
        $clientOptions['wssUrl'] = trim($wssUrl);
    }

    $secMsGecVersion = config('tts.sec_ms_gec_version');
    if (is_string($secMsGecVersion) && trim($secMsGecVersion) !== '') {
        $clientOptions['secMsGecVersion'] = trim($secMsGecVersion);
    }

    $tts = $this->createEdgeTtsClient($clientOptions);
    $tts->synthesize($text, $voice, [
        'rate' => $rate,
        'timeout' => $timeout,
    ]);

    $audioBinary = $tts->toRaw();
    if ($audioBinary === '') {
        throw new \RuntimeException('Respons biner audio dari afaya/edge-tts kosong.');
    }

    return $audioBinary;
}
```

<!-- sumber: app/Jobs/GenerateChordAudio.php::handle -->

6. ### **Fitur Pengunggahan dan Pengelolaan Audio Referensi (Backing Track)**

   Pengelolaan berkas audio referensi (*backing track*) ditangani oleh `SongAudioController` secara asinkron dengan mengembalikan respons JSON. Fungsi `store()` (Listing 5.22) memeriksa otorisasi `update` lagu, memvalidasi format berkas MP3 dengan batas ukuran yang dikonfigurasi (`chordcue.backing_track_max_mb`, bawaan 15 MB) serta validasi nilai *offset* non-negatif berpresisi maksimal tiga angka desimal (milidetik), menghapus berkas lama jika ada, menyimpan berkas baru ke direktori `backing-tracks` pada *disk* `public`, lalu memperbarui kolom `backing_track_path` dan `backing_track_offset`. Sementara itu, fungsi `updateOffset()` memperbarui nilai *offset* secara independen tanpa mengunggah ulang audio, dan fungsi `destroy()` menghapus berkas audio fisik beserta mengatur ulang `backing_track_path` dan `backing_track_offset` ke `null` (Listing 5.23).

###### **Listing 5.22** Fungsi store() pada SongAudioController

```php
public function store(Request $request, Song $lagu): JsonResponse
{
    Gate::authorize('update', $lagu);

    $maksUkuranMb = (int) config('chordcue.backing_track_max_mb', 15);
    $maksUkuranKb = $maksUkuranMb * 1024;

    $inputTervalidasi = $request->validate([
        'backing_track' => ['required', 'file', 'mimes:mp3', 'max:' . $maksUkuranKb],
        'offset'        => ['nullable', 'numeric', 'min:0', 'regex:/^\d+(\.\d{1,3})?$/'],
    ]);

    if ($lagu->backing_track_path && Storage::disk('public')->exists($lagu->backing_track_path)) {
        Storage::disk('public')->delete($lagu->backing_track_path);
    }

    $pathTersimpan = $request->file('backing_track')->store('backing-tracks', 'public');
    $offsetBaru = isset($inputTervalidasi['offset'])
        ? round((float) $inputTervalidasi['offset'], 3)
        : ($lagu->backing_track_offset !== null ? (float) $lagu->backing_track_offset : 0.000);

    $lagu->update([
        'backing_track_path'   => $pathTersimpan,
        'backing_track_offset' => $offsetBaru,
    ]);

    return response()->json([
        'success'              => true,
        'message'              => 'Backing track berhasil diunggah.',
        'backing_track_path'   => $pathTersimpan,
        'backing_track_url'    => Storage::disk('public')->url($pathTersimpan),
        'backing_track_offset' => (float) $lagu->backing_track_offset,
    ]);
}
```

<!-- sumber: app/Http/Controllers/SongAudioController.php::store -->

###### **Listing 5.23** Fungsi updateOffset() dan destroy() pada SongAudioController

```php
public function updateOffset(Request $request, Song $lagu): JsonResponse
{
    Gate::authorize('update', $lagu);

    $inputTervalidasi = $request->validate([
        'offset' => ['required', 'numeric', 'min:0', 'regex:/^\d+(\.\d{1,3})?$/'],
    ]);

    $offsetBaru = round((float) $inputTervalidasi['offset'], 3);
    $lagu->update(['backing_track_offset' => $offsetBaru]);

    return response()->json([
        'success'              => true,
        'message'              => 'Offset backing track berhasil diperbarui.',
        'backing_track_offset' => (float) $lagu->backing_track_offset,
    ]);
}

public function destroy(Song $lagu): JsonResponse
{
    Gate::authorize('update', $lagu);

    if ($lagu->backing_track_path && Storage::disk('public')->exists($lagu->backing_track_path)) {
        Storage::disk('public')->delete($lagu->backing_track_path);
    }

    $lagu->update([
        'backing_track_path'   => null,
        'backing_track_offset' => null,
    ]);

    return response()->json([
        'success'              => true,
        'message'              => 'Backing track berhasil dihapus.',
        'backing_track_path'   => null,
        'backing_track_url'    => null,
        'backing_track_offset' => 0.0,
    ]);
}
```

<!-- sumber: app/Http/Controllers/SongAudioController.php::updateOffset -->

7. ### **Fitur Sesi Latihan, Player Audio, Auto-Scroll, dan Transpose Chord**

   Sesi latihan dibuka melalui fungsi `SongController::show()` (Listing 5.24) yang memverifikasi izin baca lagu melalui `SongPolicy` dan memuat struktur awal lagu untuk dirender pada tampilan `songs.player`. Pergeseran nada dasar (*transpose*) pada rentang −11 hingga +11 *semitone* ditangani oleh kelas `ChordTransposer` melalui fungsi `transpose()`, `parseChord()`, dan `shiftNote()` (Listing 5.25) dengan aritmetika modulo 12 pada deret kromatik kres (`#`) atau mol (`b`), termasuk menggeser nada *bass* pada *slash chord*. Selanjutnya, `SongTimelineController::show()` (Listing 5.26) menyediakan *endpoint* JSON terpadu `GET /songs/{lagu}/timeline?transpose=N` yang menerapkan transposisi secara *read-only*, membuat rekaman *chord* baru beserta antrean `GenerateChordAudio` secara *on-demand* bila hasil transpose belum ada di basis data, serta melaporkan status kesiapan audio (`audio_ready` dan `pending_chords`) bagi *chord* yang memiliki `start_beat`.

   Pada sisi *frontend*, penjadwalan audio presisi menggunakan Web Audio API diimplementasikan pada modul `resources/js/audio/audio-engine.js`. Fungsi `ukurAkhirUcapan()` (Listing 5.27) memangkas bagian hening di akhir berkas audio TTS dengan menghitung *Root Mean Square* (RMS) per jendela 10 milidetik terhadap ambang −40 dBFS untuk memperoleh durasi ucapan efektif ($D_{\text{speech}}$). Penyelarasan *count-in* 1 birama dan *offset backing track* dihitung oleh `hitungAnchorWaktu()`, dilanjutkan oleh `sesuaikanAnchorPersiapanAwal()` yang mengimplementasikan Persamaan (4.1) $T_{\text{persiapan}} = \max(T_{\text{countIn}}, D_1 + M_{\text{cue}})$ dan Persamaan (4.2) $\Delta = \max(0, T_{\text{persiapan}} - T_{\text{lead,dasar}})$, serta `hitungWaktuJadwalChord()` yang mengimplementasikan Persamaan (4.3) penjadwalan aba-aba antisipatif (Listing 5.28). Di dalam kelas `MesinAudio` (Listing 5.29), `pramuatAsetTimeline()` mengunduh aset menjadi `ArrayBuffer` sebelum pemutaran, `pastikanBufferTerdekode()` mendekode berkas setelah interaksi klik pengguna, `bisaDiputar()` menerapkan kebijakan degradasi anggun (*graceful degradation*) sehingga kegagalan audio TTS maupun *backing track* hanya menonaktifkan jalur audio terkait tanpa memblokir tombol Putar, metronom, dan *auto-scroll*, sementara `putar()` menjadwalkan klik metronom, *backing track*, suara *chord* TTS, dan *loop* visual 60 fps pada `AudioContext.currentTime`.

   Fitur gulir otomatis diimplementasikan secara terpisah pada `resources/js/player/auto-scroll.js` (Listing 5.30) menggunakan interpolasi linear per-segmen dari jangkar ketukan (*beat*) menuju koordinat vertikal DOM setiap *placement chord* melalui `susunAnchorGulirBeat()`, `hitungMetrikGulirOtomatis()`, `hitungPosisiYGulirAnchor()`, dan `PengendaliGulirOtomatis::langkahAnimasi()` yang otomatis berhenti apabila pengguna menggulir halaman secara manual. Orkestrasi antarmuka *player*—termasuk pembatalan permintaan jaringan lama dengan `AbortController` pada `ambilTimeline()`, pengecekan berkala setiap 3 detik hingga batas 60 detik pada `mulaiPollingAudio()`, serta eksekusi sesi latihan pada `putar()`—dikelola oleh komponen Alpine.js `playerChordSheet` (Listing 5.31).

###### **Listing 5.24** Fungsi show() pada SongController

```php
public function show(Song $lagu): View
{
    // 1. Otorisasi & Validasi Input
    Gate::authorize('view', $lagu);

    // 2. Query Database
    $lagu->loadMissing([
        'artist',
        'categories',
        'sections' => function ($querySection) {
            $querySection->orderBy('sequence');
            $querySection->with([
                'lines' => function ($queryBaris) {
                    $queryBaris->orderBy('line_number');
                    $queryBaris->with('placements.chord');
                },
            ]);
        },
    ]);

    // 3. Response / Render View
    return view('songs.player', ['lagu' => $lagu]);
}
```

<!-- sumber: app/Http/Controllers/SongController.php::show -->

###### **Listing 5.25** Fungsi transpose(), parseChord(), dan shiftNote() pada ChordTransposer

```php
public function transpose(string $namaChord, int $jumlahSemitone): string
{
    $namaBersih = trim($namaChord);
    if ($namaBersih === '' || $jumlahSemitone === 0) {
        return $namaBersih;
    }

    $hasilUrai = $this->parseChord($namaBersih);
    if ($hasilUrai === null) {
        return $namaBersih;
    }

    $nadaDasarTranspose = $this->shiftNote($hasilUrai['root'], $jumlahSemitone);
    $hasilAkhir = $nadaDasarTranspose . $hasilUrai['suffix'];

    if ($hasilUrai['bass'] !== null) {
        $nadaBasTranspose = $this->shiftNote($hasilUrai['bass'], $jumlahSemitone);
        $hasilAkhir .= '/' . $nadaBasTranspose;
    }

    return $hasilAkhir;
}

public function parseChord(string $namaChord): ?array
{
    if ($namaChord === '') {
        return null;
    }

    $daftarBagianChord = explode('/', $namaChord, 2);
    $chordUtama = $daftarBagianChord[0];
    $bagianBas = isset($daftarBagianChord[1]) && trim($daftarBagianChord[1]) !== ''
        ? trim($daftarBagianChord[1])
        : null;

    if (!preg_match('/^([A-G][#b]?)(.*)$/', $chordUtama, $hasilCocok)) {
        return null;
    }

    $nadaBas = null;
    if ($bagianBas !== null) {
        if (!preg_match('/^([A-G][#b]?)$/', $bagianBas, $cocokBas)) {
            return null;
        }
        $nadaBas = $cocokBas[1];
    }

    return [
        'root'   => $hasilCocok[1],
        'suffix' => $hasilCocok[2],
        'bass'   => $nadaBas,
    ];
}

private function shiftNote(string $nada, int $jumlahSemitone): string
{
    if (!isset($this->petaIndeksNada[$nada])) {
        return $nada;
    }

    $indeksSaatIni = $this->petaIndeksNada[$nada];
    $indeksBaru = ($indeksSaatIni + ($jumlahSemitone % 12) + 12) % 12;

    $pakaiMol = str_contains($nada, 'b');
    $tanggaNada = $pakaiMol ? $this->tanggaNadaMol : $this->tanggaNadaKres;

    return $tanggaNada[$indeksBaru];
}
```

<!-- sumber: app/Services/ChordTransposer.php::transpose -->

###### **Listing 5.26** Fungsi show() pada SongTimelineController

```php
public function show(Request $request, Song $lagu): JsonResponse
{
    Gate::authorize('view', $lagu);

    $inputTervalidasi = $request->validate([
        'transpose' => ['nullable', 'integer', 'between:-11,11'],
    ]);
    $langkahTranspose = isset($inputTervalidasi['transpose']) ? (int) $inputTervalidasi['transpose'] : 0;

    $lagu->loadMissing(['artist', 'sections' => function ($querySection) {
        $querySection->orderBy('sequence');
        $querySection->with(['lines' => function ($queryBaris) {
            $queryBaris->orderBy('line_number');
            $queryBaris->with(['placements' => function ($queryPenempatan) {
                $queryPenempatan->whereNotNull('position')
                    ->orderBy('position')
                    ->orderByRaw('CASE WHEN start_beat IS NULL THEN 1 ELSE 0 END')
                    ->orderBy('start_beat')
                    ->with('chord');
            }]);
        }]);
    }]);

    $kunciTranspose = ($lagu->default_key !== null && trim((string) $lagu->default_key) !== '')
        ? $lagu->default_key
        : null;
    if ($kunciTranspose && $langkahTranspose !== 0) {
        $kunciTranspose = $this->transposerChord->transpose($kunciTranspose, $langkahTranspose);
    }

    $dataBackingTrack = null;
    if ($lagu->backing_track_path && Storage::disk('public')->exists($lagu->backing_track_path)) {
        $dataBackingTrack = [
            'url'    => Storage::disk('public')->url($lagu->backing_track_path),
            'offset' => (float) $lagu->backing_track_offset,
        ];
    }

    $cacheChord = [];
    $daftarIdChordUnik = [];
    $dataSection = [];

    foreach ($lagu->sections as $itemSection) {
        $dataBaris = [];
        foreach ($itemSection->lines as $itemBaris) {
            $dataPenempatan = [];
            foreach ($itemBaris->placements as $itemPenempatan) {
                $chordAsli = $itemPenempatan->chord;
                $namaChordTarget = $chordAsli ? $chordAsli->name : '';
                if ($langkahTranspose !== 0 && $namaChordTarget !== '') {
                    $namaChordTarget = $this->transposerChord->transpose($namaChordTarget, $langkahTranspose);
                }

                if (!isset($cacheChord[$namaChordTarget])) {
                    if ($namaChordTarget === ($chordAsli ? $chordAsli->name : '')) {
                        $modelChord = $chordAsli;
                    } else {
                        $pelafalan = $this->pembuatPelafalan->generate($namaChordTarget);
                        try {
                            $modelChord = Chord::firstOrCreate(
                                ['name' => $namaChordTarget],
                                ['pronunciation' => $pelafalan, 'file_path' => null]
                            );
                        } catch (UniqueConstraintViolationException) {
                            $modelChord = Chord::where('name', $namaChordTarget)->firstOrFail();
                        }
                    }

                    if ($modelChord !== null && $modelChord->audio_url === null && config('tts.enabled', true)) {
                        try {
                            GenerateChordAudio::dispatch($modelChord->id);
                            $modelChord->refresh();
                        } catch (\Throwable $galat) {
                            Log::warning("Gagal membuat audio TTS untuk chord {$modelChord->name}: " . $galat->getMessage());
                        }
                    }
                    $cacheChord[$namaChordTarget] = $modelChord;
                }

                $chordTerresolusi = $cacheChord[$namaChordTarget];
                if ($chordTerresolusi && $itemPenempatan->start_beat !== null) {
                    $daftarIdChordUnik[$chordTerresolusi->id] = $chordTerresolusi;
                }

                $dataPenempatan[] = [
                    'id'         => $itemPenempatan->id,
                    'chord'      => [
                        'name'      => $chordTerresolusi ? $chordTerresolusi->name : $namaChordTarget,
                        'audio_url' => $chordTerresolusi ? $chordTerresolusi->audio_url : null,
                    ],
                    'position'   => $itemPenempatan->position,
                    'start_beat' => $itemPenempatan->start_beat,
                ];
            }

            $dataBaris[] = [
                'id'         => $itemBaris->id,
                'content'    => $itemBaris->content,
                'placements' => $dataPenempatan,
            ];
        }
        $dataSection[] = ['name' => $itemSection->name, 'lines' => $dataBaris];
    }

    $jumlahChordTertunda = 0;
    foreach ($daftarIdChordUnik as $itemChord) {
        if ($itemChord->audio_url === null) {
            $jumlahChordTertunda++;
        }
    }

    return response()->json([
        'song' => [
            'id'                   => $lagu->id,
            'title'                => $lagu->title,
            'artist'               => ($lagu->artist && trim((string) $lagu->artist->name) !== '') ? $lagu->artist->name : null,
            'key'                  => $kunciTranspose,
            'bpm'                  => $lagu->bpm,
            'time_signature'       => [
                'numerator'   => $lagu->time_signature_numerator,
                'denominator' => $lagu->time_signature_denominator,
            ],
            'backing_track'        => $dataBackingTrack,
            'backing_track_offset' => $lagu->backing_track_offset !== null ? (float) $lagu->backing_track_offset : null,
        ],
        'transpose'      => $langkahTranspose,
        'audio_ready'    => ($jumlahChordTertunda === 0),
        'pending_chords' => $jumlahChordTertunda,
        'sections'       => $dataSection,
    ]);
}
```

<!-- sumber: app/Http/Controllers/SongTimelineController.php::show -->

###### **Listing 5.27** Fungsi ukurAkhirUcapan() pada modul MesinAudio

```javascript
export function ukurAkhirUcapan(bufferAudio, ambangDb = -40.0) {
    if (!bufferAudio || typeof bufferAudio.getChannelData !== 'function' || !bufferAudio.sampleRate) {
        return Number(bufferAudio?.duration || 0);
    }

    const dataSampel = bufferAudio.getChannelData(0);
    if (!dataSampel || dataSampel.length === 0) {
        return Number(bufferAudio.duration || 0);
    }

    const ambangAmplitudo = Math.pow(10, Number(ambangDb) / 20);
    const ukuranJendela = Math.max(1, Math.round(bufferAudio.sampleRate * 0.01));

    for (let indeksAkhir = dataSampel.length; indeksAkhir > 0; indeksAkhir -= ukuranJendela) {
        const indeksAwal = Math.max(0, indeksAkhir - ukuranJendela);
        let jumlahKuadrat = 0;
        for (let indeksSampel = indeksAwal; indeksSampel < indeksAkhir; indeksSampel++) {
            const nilaiSampel = dataSampel[indeksSampel];
            jumlahKuadrat += nilaiSampel * nilaiSampel;
        }
        const nilaiRms = Math.sqrt(jumlahKuadrat / (indeksAkhir - indeksAwal));
        if (nilaiRms > ambangAmplitudo) {
            return indeksAkhir / bufferAudio.sampleRate;
        }
    }

    return Number(bufferAudio.duration || 0);
}
```

<!-- sumber: resources/js/audio/audio-engine.js::ukurAkhirUcapan -->

###### **Listing 5.28** Fungsi hitungAnchorWaktu(), sesuaikanAnchorPersiapanAwal(), dan hitungWaktuJadwalChord() pada modul MesinAudio

```javascript
export function hitungAnchorWaktu({
    waktuDasar = 0,
    nilaiBpm = 80,
    beatPerBar = 4,
    nilaiOffset = 0,
    adaFileBacking = false,
    apakahBackingTrackBisu = false,
    bpmLagu = null,
} = {}) {
    const beatPerBarAman = Number(beatPerBar || 4);
    const bpmAman = Number(nilaiBpm || 80);
    const detikPerBeat = 60.0 / bpmAman;
    const durasiBar = beatPerBarAman * detikPerBeat;
    const durasiCountInDetik = durasiBar;

    const offsetAngka = Number(nilaiOffset || 0);
    const bpmLaguAsli = Number(bpmLagu || bpmAman);
    const apakahBpmCocok = Math.abs(bpmAman - bpmLaguAsli) < 0.01;
    const adaBacking = Boolean(adaFileBacking) && apakahBpmCocok;

    let waktuLead = durasiCountInDetik;
    let mulaiLagu = waktuDasar + durasiCountInDetik;
    let mulaiCountIn = waktuDasar;
    let waktuMulaiOffset = waktuDasar + durasiCountInDetik;
    let waktuAudioMulaiBacking = waktuDasar + durasiCountInDetik;
    let offsetBufferBacking = 0;

    if (offsetAngka >= 0) {
        waktuLead = Math.max(offsetAngka, durasiCountInDetik);
        mulaiLagu = waktuDasar + waktuLead;
        mulaiCountIn = mulaiLagu - durasiCountInDetik;
        waktuMulaiOffset = mulaiLagu - offsetAngka;
        waktuAudioMulaiBacking = adaBacking ? waktuMulaiOffset : mulaiLagu;
        offsetBufferBacking = 0;
    } else {
        waktuLead = durasiCountInDetik;
        mulaiLagu = waktuDasar + waktuLead;
        mulaiCountIn = waktuDasar;
        waktuMulaiOffset = mulaiLagu;
        waktuAudioMulaiBacking = mulaiLagu;
        offsetBufferBacking = adaBacking ? Math.abs(offsetAngka) : 0;
    }

    return {
        detikPerBeat, durasiBar, durasiCountInDetik, waktuLead,
        mulaiLagu, mulaiCountIn, waktuMulaiOffset, waktuAudioMulaiBacking,
        offsetBufferBacking, adaBacking,
        apakahBackingTrackBisu: Boolean(apakahBackingTrackBisu),
    };
}

export function sesuaikanAnchorPersiapanAwal({
    anchorDasar,
    durasiCountInDetik,
    persiapanAbaAbaPertamaDetik,
} = {}) {
    if (!anchorDasar) {
        return anchorDasar;
    }

    const waktuLeadDasarDetik = Math.max(0, Number(anchorDasar.waktuLead || 0));
    const durasiCountInAktif = Math.max(0, Number(durasiCountInDetik ?? anchorDasar.durasiCountInDetik ?? 0));
    const kebutuhanAbaAbaPertamaDetik = Math.max(0, Number(persiapanAbaAbaPertamaDetik || 0));
    const persiapanDibutuhkanDetik = Math.max(durasiCountInAktif, kebutuhanAbaAbaPertamaDetik);
    const geseranPersiapanDetik = Math.max(0, persiapanDibutuhkanDetik - waktuLeadDasarDetik);

    if (geseranPersiapanDetik <= 0) {
        return { ...anchorDasar, geseranPersiapanDetik: 0 };
    }

    return {
        ...anchorDasar,
        waktuLead: waktuLeadDasarDetik + geseranPersiapanDetik,
        mulaiLagu: anchorDasar.mulaiLagu + geseranPersiapanDetik,
        mulaiCountIn: anchorDasar.mulaiCountIn + geseranPersiapanDetik,
        waktuMulaiOffset: anchorDasar.waktuMulaiOffset + geseranPersiapanDetik,
        waktuAudioMulaiBacking: anchorDasar.waktuAudioMulaiBacking + geseranPersiapanDetik,
        geseranPersiapanDetik,
    };
}

export function hitungWaktuJadwalChord({
    waktuBeat,
    durasiUcapan,
    marginAbaAbaDetik = 1.0,
    batasMulaiMinimal = 0,
}) {
    const marginAman = Math.max(0, Number(marginAbaAbaDetik || 0));
    const durasiUcapanAman = Math.max(0, Number(durasiUcapan || 0));
    const waktuMulaiIdeal = waktuBeat - durasiUcapanAman - marginAman;
    const waktuMulai = Math.max(waktuMulaiIdeal, batasMulaiMinimal);
    const waktuAkhirUcapan = waktuMulai + durasiUcapanAman;

    return {
        waktuMulai,
        waktuAkhirUcapan,
        marginAktualDetik: waktuBeat - waktuAkhirUcapan,
    };
}
```

<!-- sumber: resources/js/audio/audio-engine.js::hitungWaktuJadwalChord -->

###### **Listing 5.29** Fungsi pramuatAsetTimeline(), pastikanBufferTerdekode(), bisaDiputar(), dan putar() pada kelas MesinAudio

```javascript
async pramuatAsetTimeline(dataTimelineMasuk, saatProgres = null) {
    this.dataTimeline = dataTimelineMasuk;
    const daftarUrlUnik = new Set();
    let adaUrlAudioKosong = false;
    let jumlahPenempatanLengkap = 0;

    for (const itemSection of dataTimelineMasuk.sections || []) {
        for (const itemBaris of itemSection.lines || []) {
            for (const itemPenempatan of itemBaris.placements || []) {
                if (itemPenempatan.position !== null && itemPenempatan.start_beat !== null) {
                    jumlahPenempatanLengkap++;
                    if (itemPenempatan.chord?.audio_url) {
                        daftarUrlUnik.add(itemPenempatan.chord.audio_url);
                    } else {
                        adaUrlAudioKosong = true;
                    }
                }
            }
        }
    }

    const urlBackingTrack = dataTimelineMasuk.song?.backing_track?.url;
    const totalAset = daftarUrlUnik.size + (urlBackingTrack ? 1 : 0);
    let jumlahTermuat = 0;
    const daftarUrlGagal = [];
    const daftarUrlChordGagal = [];

    for (const urlAudio of daftarUrlUnik) {
        if (!this.petaBufferChord.has(urlAudio) && !this.petaBufferChordMentah.has(urlAudio)) {
            try {
                const bufferMentah = await this.ambilBufferAudio(urlAudio);
                this.petaBufferChordMentah.set(urlAudio, bufferMentah);
            } catch (galat) {
                daftarUrlGagal.push(urlAudio);
                daftarUrlChordGagal.push(urlAudio);
            }
        }
        jumlahTermuat++;
        if (saatProgres) saatProgres(jumlahTermuat, totalAset);
    }

    if (urlBackingTrack) {
        const perluUnduhBacking = this.urlBackingTrackTermuat !== urlBackingTrack
            || (!this.bufferBackingTrackMentah && !this.bufferBackingTrack);
        if (perluUnduhBacking) {
            try {
                this.bufferBackingTrackMentah = await this.ambilBufferAudio(urlBackingTrack);
                this.bufferBackingTrack = null;
                this.urlBackingTrackTermuat = urlBackingTrack;
            } catch (galat) {
                this.bufferBackingTrackMentah = null;
                this.bufferBackingTrack = null;
                this.urlBackingTrackTermuat = null;
                daftarUrlGagal.push(urlBackingTrack);
            }
        }
        jumlahTermuat++;
        if (saatProgres) saatProgres(jumlahTermuat, totalAset);
    } else {
        this.bufferBackingTrackMentah = null;
        this.bufferBackingTrack = null;
        this.urlBackingTrackTermuat = null;
    }

    let jumlahChordTermuat = 0;
    for (const urlAudio of daftarUrlUnik) {
        if (this.petaBufferChord.has(urlAudio) || this.petaBufferChordMentah.has(urlAudio)) {
            jumlahChordTermuat++;
        }
    }

    const apakahBackingTrackGagal = Boolean(
        urlBackingTrack && !this.bufferBackingTrack && !this.bufferBackingTrackMentah
    );
    const apakahAudioChordTakTersedia = jumlahPenempatanLengkap > 0 && (
        !Boolean(dataTimelineMasuk.audio_ready) || jumlahChordTermuat === 0
    );

    this.apakahBackingTrackGagal = apakahBackingTrackGagal;
    this.apakahAudioChordTakTersedia = apakahAudioChordTakTersedia;

    if (this.saatStatusAsetBerubah) {
        this.saatStatusAsetBerubah({ apakahBackingTrackGagal, apakahAudioChordTakTersedia });
    }

    return {
        jumlahTermuat, totalAset, daftarUrlGagal, daftarUrlChordGagal,
        adaUrlAudioKosong, jumlahPenempatanLengkap,
        apakahBackingTrackGagal, apakahAudioChordTakTersedia, berhasil: true,
    };
}

async pastikanBufferTerdekode() {
    this.inisialisasiKonteks();

    for (const [urlAudio, bufferMentah] of this.petaBufferChordMentah.entries()) {
        try {
            if (!this.petaBufferChord.has(urlAudio)) {
                const bufferTerdekode = await this.konteksAudio.decodeAudioData(bufferMentah.slice(0));
                this.petaBufferChord.set(urlAudio, bufferTerdekode);
            }
            if (!this.petaAkhirUcapanDetik.has(urlAudio)) {
                const bufferChord = this.petaBufferChord.get(urlAudio);
                this.petaAkhirUcapanDetik.set(urlAudio, ukurAkhirUcapan(bufferChord, this.ambangSunyiSuaraDb));
            }
        } catch (galat) {
            this.petaBufferChord.delete(urlAudio);
            this.petaAkhirUcapanDetik.delete(urlAudio);
        }
    }

    if (this.bufferBackingTrackMentah && !this.bufferBackingTrack) {
        try {
            this.bufferBackingTrack = await this.konteksAudio.decodeAudioData(
                this.bufferBackingTrackMentah.slice(0)
            );
            this.apakahBackingTrackGagal = false;
        } catch (galat) {
            this.bufferBackingTrack = null;
            this.bufferBackingTrackMentah = null;
            this.apakahBackingTrackGagal = true;
        }
    }

    if (this.petaBufferChordMentah.size > 0 && this.petaBufferChord.size === 0) {
        this.apakahAudioChordTakTersedia = true;
    }

    if (this.saatStatusAsetBerubah) {
        this.saatStatusAsetBerubah({
            apakahBackingTrackGagal: this.apakahBackingTrackGagal,
            apakahAudioChordTakTersedia: this.apakahAudioChordTakTersedia,
        });
    }
}

bisaDiputar() {
    return Boolean(this.dataTimeline);
}

async putar() {
    if (!this.dataTimeline || !this.bisaDiputar()) {
        this.hentikan();
        return false;
    }

    this.inisialisasiKonteks();
    this.hentikan();
    if (this.konteksAudio.state === 'suspended') {
        await this.konteksAudio.resume();
    }
    await this.pastikanBufferTerdekode();

    this.sedangMemutar = true;
    this.waktuDasar = this.konteksAudio.currentTime + 0.1;
    const beatPerBar = this.pembilangBar;
    const anchorDasar = this.ambilAnchorSaatIni();

    const semuaPenempatan = [];
    for (const itemSection of this.dataTimeline.sections || []) {
        for (const itemBaris of itemSection.lines || []) {
            for (const itemPenempatan of itemBaris.placements || []) {
                if (itemPenempatan.position !== null && itemPenempatan.start_beat !== null) {
                    semuaPenempatan.push(itemPenempatan);
                }
            }
        }
    }
    semuaPenempatan.sort((itemA, itemB) => itemA.start_beat - itemB.start_beat);

    const marginAbaAbaDetik = Math.max(0, Number(this.marginAbaAbaMs ?? 1000) / 1000.0);
    const penempatanPertama = semuaPenempatan[0] || null;
    const urlPertama = penempatanPertama?.chord?.audio_url || null;
    const bufferPertama = urlPertama ? this.petaBufferChord.get(urlPertama) : null;
    const persiapanAbaAbaPertamaDetik = (penempatanPertama && bufferPertama)
        ? (this.ambilDurasiAbaAbaEfektif(urlPertama, bufferPertama) + marginAbaAbaDetik)
        : 0;

    const anchorTersesuai = sesuaikanAnchorPersiapanAwal({
        anchorDasar,
        durasiCountInDetik: anchorDasar.durasiCountInDetik,
        persiapanAbaAbaPertamaDetik,
    });

    const {
        detikPerBeat, waktuLead, mulaiLagu, mulaiCountIn,
        waktuMulaiOffset, waktuAudioMulaiBacking, offsetBufferBacking, adaBacking,
    } = anchorTersesuai;

    this.waktuLead = waktuLead;
    this.mulaiLagu = mulaiLagu;
    this.mulaiCountIn = mulaiCountIn;
    this.waktuMulaiOffset = waktuMulaiOffset;

    let beatAkhir = beatPerBar;
    if (semuaPenempatan.length > 0) {
        this.apakahMetronomKontinyu = false;
        const beatTertinggi = Math.max(...semuaPenempatan.map((p) => p.start_beat));
        beatAkhir = Math.ceil(beatTertinggi / beatPerBar) * beatPerBar;
        this.waktuSelesaiLagu = this.mulaiLagu + beatAkhir * detikPerBeat;
    } else if (adaBacking && this.bufferBackingTrack) {
        this.apakahMetronomKontinyu = false;
        const sisaDetikBacking = Math.max(detikPerBeat, this.bufferBackingTrack.duration - this.offsetBackingTrack);
        beatAkhir = Math.max(1, Math.ceil((sisaDetikBacking / detikPerBeat) / beatPerBar)) * beatPerBar;
        this.waktuSelesaiLagu = this.mulaiLagu + beatAkhir * detikPerBeat;
    } else {
        this.apakahMetronomKontinyu = true;
        beatAkhir = beatPerBar * 2;
        this.waktuSelesaiLagu = Infinity;
    }

    // 1. Jadwalkan beat metronom dari count-in (-beatPerBar+1 s/d beatAkhir)
    this.daftarBeatTerjadwal = [];
    for (let nomorBeat = -beatPerBar + 1; nomorBeat <= beatAkhir; nomorBeat++) {
        const waktuDetak = this.mulaiLagu + (nomorBeat - 1) * detikPerBeat;
        const apakahCountIn = nomorBeat <= 0;
        const nomorBar = apakahCountIn ? 0 : Math.floor((nomorBeat - 1) / beatPerBar) + 1;
        const beatDalamBar = apakahCountIn ? (nomorBeat + beatPerBar) : ((nomorBeat - 1) % beatPerBar) + 1;
        const apakahAksen = beatDalamBar === 1;
        const jadwalkanDiAwal = !this.apakahMetronomKontinyu && waktuDetak >= this.waktuDasar - 0.001;
        if (jadwalkanDiAwal) {
            this.bunyikanKlikMetronom(Math.max(waktuDetak, this.waktuDasar), apakahAksen);
        }
        this.daftarBeatTerjadwal.push({ nomorBeat, waktuDetak, nomorBar, beatDalamBar, apakahAksen, sudahDipicu: jadwalkanDiAwal });
    }

    // 2. Jadwalkan backing track jika aktif
    if (adaBacking) {
        this.sumberBackingAktif = this.konteksAudio.createBufferSource();
        this.sumberBackingAktif.buffer = this.bufferBackingTrack;
        this.sumberBackingAktif.connect(this.gainBackingTrack);
        this.sumberBackingAktif.start(waktuAudioMulaiBacking, offsetBufferBacking);
    }

    // 3. Jadwalkan suara aba-aba chord TTS
    this.beatAkhir = beatAkhir;
    this.daftarChordTerjadwal = [];
    let waktuBeatSebelumnya = this.waktuDasar;
    for (let i = 0; i < semuaPenempatan.length; i++) {
        const item = semuaPenempatan[i];
        const urlAudio = item.chord?.audio_url || null;
        const bufferChord = urlAudio ? this.petaBufferChord.get(urlAudio) : null;
        const durasiUcapan = this.ambilDurasiAbaAbaEfektif(urlAudio, bufferChord);
        const waktuBeat = this.mulaiLagu + (item.start_beat - 1) * detikPerBeat;
        const batasMulaiMinimal = i === 0 ? this.waktuDasar : Math.max(this.waktuDasar, waktuBeatSebelumnya);
        const { waktuMulai: waktuJadwal } = hitungWaktuJadwalChord({
            waktuBeat, durasiUcapan, marginAbaAbaDetik, batasMulaiMinimal,
        });

        const beatBerikutnya = semuaPenempatan[i + 1] ? semuaPenempatan[i + 1].start_beat : beatAkhir + 1;
        const waktuSelesaiAktif = this.mulaiLagu + (beatBerikutnya - 1) * detikPerBeat;

        if (bufferChord && waktuJadwal < this.waktuSelesaiLagu) {
            const sumberAudio = this.konteksAudio.createBufferSource();
            sumberAudio.buffer = bufferChord;
            sumberAudio.connect(this.gainSuaraChord);
            sumberAudio.start(waktuJadwal);
            this.daftarSumberAktif.push(sumberAudio);
        }

        this.daftarChordTerjadwal.push({
            idPenempatan: item.id, namaChord: item.chord?.name || '', urlAudio,
            start_beat: item.start_beat, bufferChord, durasiUcapan,
            waktuMulai: waktuJadwal, waktuBeat, waktuSelesaiAktif, statusSaatIni: 'normal',
        });
        waktuBeatSebelumnya = waktuBeat;
    }

    if (this.saatStatusPutarBerubah) this.saatStatusPutarBerubah('playing');
    if (this.apakahMetronomKontinyu) {
        this.jalankanLoopPenjadwal();
        this.idIntervalPenjadwal = setInterval(() => this.jalankanLoopPenjadwal(), this.intervalJagaMs);
    }
    this.idFrameVisual = requestAnimationFrame(() => this.jalankanLoopVisual());
    return true;
}
```

<!-- sumber: resources/js/audio/audio-engine.js::putar -->

###### **Listing 5.30** Fungsi susunAnchorGulirBeat(), hitungMetrikGulirOtomatis(), hitungPosisiYGulirAnchor(), dan langkahAnimasi() pada modul PengendaliGulirOtomatis

```javascript
export function susunAnchorGulirBeat({
    daftarPosisiPenempatan = [],
    posisiYAwal = 0,
    posisiYAkhir = 0,
    anchorBacaY = 0,
    beatAkhirGulir = 1,
} = {}) {
    const beatAkhirAman = Math.max(1.01, Number(beatAkhirGulir || 1.01));
    const daftarAnchor = [{ nilaiBeat: 1, posisiY: posisiYAwal }];
    if (posisiYAkhir <= posisiYAwal) {
        return daftarAnchor;
    }

    const daftarTerurut = [...daftarPosisiPenempatan]
        .filter((item) => item && Number.isFinite(Number(item.nilaiBeat)) && Number.isFinite(Number(item.posisiAtasDokumen)))
        .sort((a, b) => Number(a.nilaiBeat) - Number(b.nilaiBeat))
        .map((item) => ({
            nilaiBeat: Number(item.nilaiBeat),
            posisiYMentah: batasiNilai(Number(item.posisiAtasDokumen) - Number(anchorBacaY), posisiYAwal, posisiYAkhir),
        }));

    // Suffix-minimum menjaga jangkar tetap monotonik
    const daftarPosisiYHalus = new Array(daftarTerurut.length);
    for (let i = daftarTerurut.length - 1; i >= 0; i--) {
        daftarPosisiYHalus[i] = i === daftarTerurut.length - 1
            ? daftarTerurut[i].posisiYMentah
            : Math.min(daftarTerurut[i].posisiYMentah, daftarPosisiYHalus[i + 1]);
    }

    let posisiYTerakhir = posisiYAwal;
    for (let i = 0; i < daftarTerurut.length; i++) {
        const nilaiBeat = daftarTerurut[i].nilaiBeat;
        if (nilaiBeat <= 1 || nilaiBeat >= beatAkhirAman) continue;

        const kandidatY = daftarPosisiYHalus[i];
        if (kandidatY > posisiYTerakhir + TOLERANSI_GABUNG_BARIS_PX) {
            const anchorSebelumnya = daftarAnchor[daftarAnchor.length - 1];
            if (nilaiBeat > anchorSebelumnya.nilaiBeat) {
                daftarAnchor.push({ nilaiBeat, posisiY: kandidatY });
                posisiYTerakhir = kandidatY;
            }
        }
    }

    const anchorTerakhir = daftarAnchor[daftarAnchor.length - 1];
    if (anchorTerakhir.posisiY < posisiYAkhir - 0.5) {
        daftarAnchor.push({ nilaiBeat: beatAkhirAman, posisiY: posisiYAkhir });
    }
    return daftarAnchor;
}

export function hitungMetrikGulirOtomatis({
    atasLembar = 0, bawahLembar = 0, bawahSticky = 0,
    tinggiViewport = 0, tinggiDokumen = 0,
    daftarPosisiPenempatan = [], cuplikanJam = {},
    pikselPerBeatBawaan = PIKSEL_PER_BEAT_BAWAAN,
} = {}) {
    const batasGulirMaks = Math.max(0, Number(tinggiDokumen) - Number(tinggiViewport));
    const posisiYAwal = batasiNilai(Number(atasLembar) - Number(bawahSticky) - 12, 0, batasGulirMaks);
    const posisiAkhirLembarY = batasiNilai(Number(bawahLembar) - Number(tinggiViewport) + 24, posisiYAwal, batasGulirMaks);
    const nilaiBpm = Math.max(1, Number(cuplikanJam?.nilaiBpm || 80));
    const waktuBeatSatu = Number(cuplikanJam?.waktuBeatSatu || 0);
    const detikPerBeat = 60.0 / nilaiBpm;

    const daftarPenempatanValid = Array.isArray(daftarPosisiPenempatan)
        ? daftarPosisiPenempatan
            .filter((item) => item && Number.isFinite(Number(item.nilaiBeat)) && Number.isFinite(Number(item.posisiAtasDokumen)))
            .sort((a, b) => Number(a.nilaiBeat) - Number(b.nilaiBeat))
        : [];

    const tinggiTerlihat = Math.max(120, Number(tinggiViewport) - Number(bawahSticky));
    let anchorBacaY = Number(bawahSticky) + batasiNilai(tinggiTerlihat * 0.22, 32, 120);
    if (cuplikanJam?.adaChord && daftarPenempatanValid.length > 0) {
        const posisiYChordPertama = Number(daftarPenempatanValid[0].posisiAtasDokumen) - posisiYAwal;
        anchorBacaY = batasiNilai(posisiYChordPertama, Number(bawahSticky) + 24, Number(bawahSticky) + Math.min(120, Math.max(48, tinggiTerlihat * 0.28)));
    }

    let posisiYAkhir = posisiAkhirLembarY;
    if (cuplikanJam?.adaChord && daftarPenempatanValid.length > 0) {
        const posisiAtasTerakhir = Number(daftarPenempatanValid[daftarPenempatanValid.length - 1].posisiAtasDokumen);
        posisiYAkhir = batasiNilai(posisiAtasTerakhir - anchorBacaY, posisiYAwal, posisiAkhirLembarY);
    }

    const jarakTotalGulir = Math.max(0, posisiYAkhir - posisiYAwal);
    if (jarakTotalGulir <= 0) {
        return {
            bisaDigulir: false,
            perluPenyelarasanAwal: posisiYAwal > 0 && Number(bawahLembar) > Number(tinggiViewport),
            posisiYAwal, posisiYAkhir, jarakTotalGulir: 0, anchorBacaY,
            totalBeatGulir: 0, waktuTargetAkhir: waktuBeatSatu,
            daftarAnchor: [{ nilaiBeat: 1, posisiY: posisiYAwal }],
        };
    }

    let totalBeatGulir = 0;
    let waktuTargetAkhir = waktuBeatSatu;
    if (cuplikanJam?.adaChord) {
        const akhirUcapan = Number(cuplikanJam.waktuAkhirUcapanChordTerakhir);
        const akhirLagu = Number(cuplikanJam.waktuSelesaiLagu);
        waktuTargetAkhir = (Number.isFinite(akhirUcapan) && akhirUcapan > waktuBeatSatu)
            ? akhirUcapan
            : ((Number.isFinite(akhirLagu) && akhirLagu > waktuBeatSatu)
                ? akhirLagu
                : waktuBeatSatu + Math.max(1, Number(cuplikanJam.beatAkhir || 1)) * detikPerBeat);
        totalBeatGulir = Math.max(0.01, (waktuTargetAkhir - waktuBeatSatu) * (nilaiBpm / 60.0));
    } else if (!cuplikanJam?.apakahMetronomKontinyu) {
        totalBeatGulir = Math.max(1, Number(cuplikanJam?.beatAkhir || 1));
        waktuTargetAkhir = waktuBeatSatu + totalBeatGulir * detikPerBeat;
    } else {
        totalBeatGulir = jarakTotalGulir / Math.max(1, Number(pikselPerBeatBawaan || PIKSEL_PER_BEAT_BAWAAN));
        waktuTargetAkhir = waktuBeatSatu + totalBeatGulir * detikPerBeat;
    }

    const daftarAnchor = susunAnchorGulirBeat({
        daftarPosisiPenempatan: cuplikanJam?.adaChord ? daftarPenempatanValid : [],
        posisiYAwal, posisiYAkhir, anchorBacaY, beatAkhirGulir: 1 + totalBeatGulir,
    });

    return {
        bisaDigulir: daftarAnchor.length >= 2,
        perluPenyelarasanAwal: posisiYAwal > 0 && Number(bawahLembar) > Number(tinggiViewport),
        posisiYAwal, posisiYAkhir, jarakTotalGulir, anchorBacaY,
        totalBeatGulir, waktuTargetAkhir, daftarAnchor,
    };
}

export function hitungPosisiYGulirAnchor({ waktuSaatIni = 0, waktuBeatSatu = 0, nilaiBpm = 80, daftarAnchor = [] } = {}) {
    if (!Array.isArray(daftarAnchor) || daftarAnchor.length === 0) {
        return { waktuBerlaluDetik: 0, beatBerlalu: 0, beatSaatIni: 1, targetPosisiY: 0, sudahMencapaiAkhir: true };
    }

    const anchorPertama = daftarAnchor[0];
    const anchorTerakhir = daftarAnchor[daftarAnchor.length - 1];
    const waktuBerlaluDetik = Math.max(0, Number(waktuSaatIni) - Number(waktuBeatSatu));
    const beatBerlalu = waktuBerlaluDetik * (Math.max(1, Number(nilaiBpm || 80)) / 60.0);
    const beatSaatIni = 1 + beatBerlalu;

    if (daftarAnchor.length === 1 || beatSaatIni <= anchorPertama.nilaiBeat) {
        return { waktuBerlaluDetik, beatBerlalu, beatSaatIni, targetPosisiY: anchorPertama.posisiY, sudahMencapaiAkhir: daftarAnchor.length === 1 };
    }
    if (beatSaatIni >= anchorTerakhir.nilaiBeat) {
        return { waktuBerlaluDetik, beatBerlalu, beatSaatIni, targetPosisiY: anchorTerakhir.posisiY, sudahMencapaiAkhir: true };
    }

    for (let i = 0; i < daftarAnchor.length - 1; i++) {
        const a = daftarAnchor[i];
        const b = daftarAnchor[i + 1];
        if (beatSaatIni >= a.nilaiBeat && beatSaatIni <= b.nilaiBeat) {
            const rasioProgres = (beatSaatIni - a.nilaiBeat) / Math.max(1e-6, b.nilaiBeat - a.nilaiBeat);
            const targetPosisiY = a.posisiY + rasioProgres * (b.posisiY - a.posisiY);
            const sudahMencapaiAkhir = targetPosisiY >= anchorTerakhir.posisiY - 0.001 && i === daftarAnchor.length - 2;
            return { waktuBerlaluDetik, beatBerlalu, beatSaatIni, targetPosisiY, sudahMencapaiAkhir };
        }
    }

    return { waktuBerlaluDetik, beatBerlalu, beatSaatIni, targetPosisiY: anchorTerakhir.posisiY, sudahMencapaiAkhir: true };
}

// Method langkahAnimasi() pada kelas PengendaliGulirOtomatis
langkahAnimasi() {
    if (!this.sedangAktif) return;

    const cuplikanJam = this.ambilJam ? this.ambilJam() : null;
    if (!cuplikanJam || !cuplikanJam.sedangMemutar || !this.metrikGulir) {
        this.hentikan();
        return;
    }

    const posisiGulirSaatIni = window.scrollY || window.pageYOffset || 0;
    if (Math.abs(posisiGulirSaatIni - this.posisiYProgramatikTerakhir) > TOLERANSI_GULIR_MANUAL_PX) {
        this.hentikan();
        return;
    }

    if (this.cacheTataLetak && (
        cuplikanJam.waktuBeatSatu !== this.waktuBeatSatuTerakhir ||
        cuplikanJam.waktuAkhirUcapanChordTerakhir !== this.waktuAkhirUcapanTerakhir
    )) {
        this.metrikGulir = hitungMetrikGulirOtomatis({ ...this.cacheTataLetak, cuplikanJam });
        this.waktuBeatSatuTerakhir = cuplikanJam.waktuBeatSatu;
        this.waktuAkhirUcapanTerakhir = cuplikanJam.waktuAkhirUcapanChordTerakhir;
        if (!this.metrikGulir.bisaDigulir) {
            this.hentikan();
            return;
        }
    }

    const { targetPosisiY, sudahMencapaiAkhir } = hitungPosisiYGulirAnchor({
        waktuSaatIni: cuplikanJam.waktuSaatIni,
        waktuBeatSatu: cuplikanJam.waktuBeatSatu,
        nilaiBpm: cuplikanJam.nilaiBpm,
        daftarAnchor: this.metrikGulir.daftarAnchor,
    });

    if (Math.abs(targetPosisiY - posisiGulirSaatIni) >= EPSILON_GULIR_PX) {
        this.gulirProgramatikKe(targetPosisiY);
    }

    if (sudahMencapaiAkhir) {
        this.hentikan();
        return;
    }

    this.idFrameAnimasi = window.requestAnimationFrame(() => this.langkahAnimasi());
}
```

<!-- sumber: resources/js/player/auto-scroll.js::susunAnchorGulirBeat -->

###### **Listing 5.31** Fungsi ambilTimeline(), mulaiPollingAudio(), dan putar() pada komponen playerChordSheet

```javascript
async ambilTimeline() {
    const idPermintaan = ++this.urutanPermintaanTimeline;
    if (this.pengendaliFetchTimeline) {
        this.pengendaliFetchTimeline.abort();
    }
    const pengendaliBatal = new AbortController();
    this.pengendaliFetchTimeline = pengendaliBatal;

    this.sedangMemuat = true;
    this.sudahPramuat = false;
    this.pramuatGagal = false;
    this.apakahAudioChordTakTersedia = false;
    this.apakahBackingTrackGagal = false;
    this.hentikanPolling();
    this.perbaruiPesanStatus();

    try {
        const responsHttp = await fetch(`/songs/${this.idLagu}/timeline?transpose=${this.transposeSaatIni}`, {
            signal: pengendaliBatal.signal,
        });
        if (!responsHttp.ok) {
            throw new Error(`Gagal memuat timeline (Status: ${responsHttp.status})`);
        }

        const dataRespons = await responsHttp.json();
        if (idPermintaan !== this.urutanPermintaanTimeline) return;

        this.dataTimeline = dataRespons;
        this.tampilanKunciDasar = (dataRespons.song?.key && String(dataRespons.song.key).trim() !== '') ? dataRespons.song.key : '-';
        this.audioSiap = Boolean(dataRespons.audio_ready);
        this.jumlahChordMenunggu = Number(dataRespons.pending_chords || 0);
        this.pembilangBar = Number(dataRespons.song?.time_signature?.numerator || 4);
        this.penyebutBar = Number(dataRespons.song?.time_signature?.denominator || 4);
        this.punyaBackingTrack = Boolean(dataRespons.song?.backing_track);
        const offsetMentah = dataRespons.song?.backing_track_offset ?? dataRespons.song?.backing_track?.offset;
        this.offsetBackingTrack = offsetMentah !== null && offsetMentah !== undefined ? Number(offsetMentah) : 0.0;

        this.mesinAudio.aturDataSesi(dataRespons, this.bpmSesi);

        if (this.punyaPenempatanLengkap && !this.audioSiap) {
            this.mulaiPollingAudio();
        } else {
            await this.pramuatAset();
        }
    } catch (galat) {
        if (galat && galat.name === 'AbortError') return;
        if (idPermintaan === this.urutanPermintaanTimeline) {
            this.pesanStatus = 'Gagal memuat data lagu.';
        }
    } finally {
        if (idPermintaan === this.urutanPermintaanTimeline) {
            this.pengendaliFetchTimeline = null;
            this.sedangMemuat = false;
            this.perbaruiPesanStatus();
        }
    }
},

mulaiPollingAudio() {
    if (this.timerPolling) return;

    this.detikPolling = 0;
    this.batasPollingTercapai = false;
    this.pollingSedangBerjalan = false;
    this.perbaruiPesanStatus();

    const intervalDetik = Math.max(1, Number(this.intervalPollingDetik || 3));
    const batasDetik = Math.max(intervalDetik, Number(this.batasPollingDetik || 60));

    this.timerPolling = setInterval(async () => {
        this.detikPolling += intervalDetik;

        if (this.detikPolling >= batasDetik) {
            this.hentikanPolling();
            this.batasPollingTercapai = true;
            this.apakahAudioChordTakTersedia = true;
            await this.pramuatAset();
            return;
        }

        if (this.pollingSedangBerjalan) return;
        const transposePolling = this.transposeSaatIni;
        const urutanPolling = this.urutanPermintaanTimeline;
        this.pollingSedangBerjalan = true;

        try {
            const responsHttp = await fetch(`/songs/${this.idLagu}/timeline?transpose=${transposePolling}`);
            if (!responsHttp.ok) return;

            const dataRespons = await responsHttp.json();
            if (!this.timerPolling || transposePolling !== this.transposeSaatIni || urutanPolling !== this.urutanPermintaanTimeline) {
                return;
            }

            this.dataTimeline = dataRespons;
            this.audioSiap = Boolean(dataRespons.audio_ready);
            this.jumlahChordMenunggu = Number(dataRespons.pending_chords || 0);

            if (this.audioSiap) {
                this.hentikanPolling();
                await this.pramuatAset();
            } else {
                this.perbaruiPesanStatus();
            }
        } finally {
            this.pollingSedangBerjalan = false;
        }
    }, intervalDetik * 1000);
},

async putar() {
    if (this.tombolPutarNonaktif || !this.siapDiputar || !this.sudahPramuat || this.pramuatGagal) {
        return;
    }
    if (this.punyaPenempatanLengkap && !this.audioSiap && !this.batasPollingTercapai) {
        return;
    }

    this.sedangMemulai = true;
    try {
        this.mesinAudio.inisialisasiKonteks();
        this.mesinAudio.aturDataSesi(this.dataTimeline, this.bpmSesi);
        this.mesinAudio.aturBisuMetronom(this.apakahMetronomBisu);
        this.mesinAudio.aturBisuSuaraChord(this.apakahSuaraChordBisu || this.apakahAudioChordTakTersedia);

        const bpmBerbeda = (this.bpmSesi !== this.bpmLagu);
        const perluBisukanBacking = this.apakahBackingTrackBisu || this.apakahBackingTrackGagal || bpmBerbeda || !this.punyaBackingTrack;
        this.mesinAudio.aturBisuBackingTrack(perluBisukanBacking);

        this.petaStatusChord = {};
        const berhasilMulai = await this.mesinAudio.putar();
        if (!berhasilMulai) {
            this.sedangMemutar = false;
            this.perbaruiPesanStatus();
        }
    } finally {
        this.sedangMemulai = false;
    }
},
```

<!-- sumber: resources/js/alpine/player.js::ambilTimeline -->

8. ### **Fitur Pustaka Chord dan Kelola Chord (Admin)**

   Katalog Pustaka Chord dan manajemen master *chord* khusus administrator ditangani oleh `ChordController` dan model `Chord`. Fungsi `index()` menampilkan daftar 25 kartu *chord* per halaman beserta dukungan pencarian nama *chord* dan pemilihan *chord* aktif untuk panel pratinjau diagram jari, sedangkan `store()` (Listing 5.32) memvalidasi nama *chord* unik, teks pelafalan alfanumerik tanpa simbol (`/^[A-Za-z0-9 ]+$/`), serta unggahan gambar diagram jari opsional (JPEG/PNG/JPG, maksimal 2 MB), menyimpan data di dalam transaksi basis data, dan mengirimkan *job* `GenerateChordAudio` ke antrean TTS. Pada proses pembaruan, fungsi `update()` (Listing 5.33) mendeteksi apakah `name` atau `pronunciation` berubah; jika berubah, berkas audio lama dihapus, `file_path` direset ke `null`, dan *job* `GenerateChordAudio::dispatch($chord->id, true)` dikirim untuk regenerasi paksa, sembari mengganti gambar diagram lama bila berkas baru diunggah. Pada proses penghapusan, `ChordController::destroy()` memanggil `Chord::deleteWithFiles()` (Listing 5.34) yang menolak penghapusan dengan `DomainException` apabila *chord* masih dipakai pada `chord_placements`, dan sebaliknya menghapus seluruh berkas gambar diagram, berkas audio MP3, serta rekaman basis data apabila tidak lagi digunakan.

###### **Listing 5.32** Fungsi index() dan store() pada ChordController

```php
public function index(Request $request)
{
    $queryChord = Chord::with('diagrams');

    if ($request->filled('q')) {
        $kataKunciPencarian = $request->input('q');
        $queryChord->where('name', 'like', "%{$kataKunciPencarian}%");
    }

    $daftarChord = $queryChord->orderBy('name')->paginate(25)->withQueryString();

    $chordTerpilih = null;
    if ($request->filled('selected')) {
        $chordTerpilih = Chord::with('diagrams')->find($request->input('selected'));
    }

    if (!$chordTerpilih && $daftarChord->count() > 0) {
        $chordTerpilih = $daftarChord->first();
    } elseif (!$chordTerpilih) {
        $chordTerpilih = Chord::with('diagrams')->first();
    }

    return view('chords.index', compact('daftarChord', 'chordTerpilih'));
}

public function store(Request $request)
{
    $maksUkuranDiagramMb = (int) config('chordcue.chord_diagram_max_mb', 2);
    $maksUkuranDiagramKb = $maksUkuranDiagramMb * 1024;

    $inputTervalidasi = $request->validate([
        'name'          => 'required|string|max:120|unique:chords,name',
        'pronunciation' => ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9 ]+$/'],
        'diagram'       => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:' . $maksUkuranDiagramKb],
    ], $this->chordValidationMessages($maksUkuranDiagramMb));

    $pathDiagramUnggahan = $request->hasFile('diagram')
        ? $request->file('diagram')->store('chords/diagrams', 'public')
        : null;

    try {
        $chordBaru = DB::transaction(function () use ($inputTervalidasi, $pathDiagramUnggahan) {
            $chordTersimpan = Chord::create([
                'name'          => trim($inputTervalidasi['name']),
                'pronunciation' => trim($inputTervalidasi['pronunciation']),
            ]);

            if ($pathDiagramUnggahan !== null) {
                ChordDiagram::create([
                    'chord_id'  => $chordTersimpan->id,
                    'file_path' => $pathDiagramUnggahan,
                ]);
            }

            return $chordTersimpan;
        });
    } catch (\Throwable $galat) {
        if ($pathDiagramUnggahan !== null && Storage::disk('public')->exists($pathDiagramUnggahan)) {
            Storage::disk('public')->delete($pathDiagramUnggahan);
        }
        throw $galat;
    }

    if (config('tts.enabled')) {
        GenerateChordAudio::dispatch($chordBaru->id);
    }

    return redirect()->route('chords.index', ['selected' => $chordBaru->id])
        ->with('success', 'Chord berhasil ditambahkan.');
}
```

<!-- sumber: app/Http/Controllers/ChordController.php::store -->

###### **Listing 5.33** Fungsi update() pada ChordController

```php
public function update(Request $request, Chord $chord)
{
    $maksUkuranDiagramMb = (int) config('chordcue.chord_diagram_max_mb', 2);
    $maksUkuranDiagramKb = $maksUkuranDiagramMb * 1024;

    $inputTervalidasi = $request->validate([
        'name'          => ['required', 'string', 'max:120', Rule::unique('chords', 'name')->ignore($chord->id)],
        'pronunciation' => ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9 ]+$/'],
        'diagram'       => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:' . $maksUkuranDiagramKb],
    ], $this->chordValidationMessages($maksUkuranDiagramMb));

    $namaBaru = trim($inputTervalidasi['name']);
    $pelafalanBaru = trim($inputTervalidasi['pronunciation']);
    $pathAudioLama = $chord->file_path;
    $perluRegenerasiAudio = ($chord->name !== $namaBaru || $chord->pronunciation !== $pelafalanBaru);

    $payloadPembaruan = [
        'name'          => $namaBaru,
        'pronunciation' => $pelafalanBaru,
    ];
    if ($perluRegenerasiAudio) {
        $payloadPembaruan['file_path'] = null;
    }

    $pathDiagramUnggahan = $request->hasFile('diagram')
        ? $request->file('diagram')->store('chords/diagrams', 'public')
        : null;
    $daftarPathDiagramLama = [];

    try {
        DB::transaction(function () use ($chord, $payloadPembaruan, $pathDiagramUnggahan, &$daftarPathDiagramLama) {
            $chord->update($payloadPembaruan);

            if ($pathDiagramUnggahan !== null) {
                foreach ($chord->diagrams()->get() as $diagramLama) {
                    if ($diagramLama->file_path && $diagramLama->file_path !== ChordDiagram::DEFAULT_PLACEHOLDER_PATH) {
                        $daftarPathDiagramLama[] = $diagramLama->file_path;
                    }
                    $diagramLama->delete();
                }

                ChordDiagram::create([
                    'chord_id'  => $chord->id,
                    'file_path' => $pathDiagramUnggahan,
                ]);
            }
        });
    } catch (\Throwable $galat) {
        if ($pathDiagramUnggahan !== null && Storage::disk('public')->exists($pathDiagramUnggahan)) {
            Storage::disk('public')->delete($pathDiagramUnggahan);
        }
        throw $galat;
    }

    foreach ($daftarPathDiagramLama as $pathDiagramLama) {
        if (Storage::disk('public')->exists($pathDiagramLama)) {
            Storage::disk('public')->delete($pathDiagramLama);
        }
    }

    if ($perluRegenerasiAudio) {
        $namaDiskTts = config('tts.disk', 'public');
        if ($pathAudioLama && Storage::disk($namaDiskTts)->exists($pathAudioLama)) {
            Storage::disk($namaDiskTts)->delete($pathAudioLama);
        }
        if (config('tts.enabled')) {
            GenerateChordAudio::dispatch($chord->id, true);
        }
    }

    return redirect()->route('chords.index', ['selected' => $chord->id])
        ->with('success', 'Chord berhasil diperbarui.');
}
```

<!-- sumber: app/Http/Controllers/ChordController.php::update -->

###### **Listing 5.34** Fungsi destroy() pada ChordController dan deleteWithFiles() pada model Chord

```php
// app/Http/Controllers/ChordController.php
public function destroy(Chord $chord)
{
    try {
        $chord->deleteWithFiles();
    } catch (DomainException $galat) {
        return redirect()->route('chords.index')->with('error', $galat->getMessage());
    }

    return redirect()->route('chords.index')->with('success', 'Chord berhasil dihapus.');
}

// app/Models/Chord.php
public function deleteWithFiles(): void
{
    // Tolak jika masih dipakai oleh placement lagu
    if ($this->placements()->exists()) {
        throw new DomainException('Chord tidak dapat dihapus karena masih digunakan pada lagu.');
    }

    foreach ($this->diagrams as $itemDiagram) {
        $itemDiagram->deleteWithFiles();
    }

    $namaDiskTts = config('tts.disk', 'public');
    if ($this->file_path && Storage::disk($namaDiskTts)->exists($this->file_path)) {
        Storage::disk($namaDiskTts)->delete($this->file_path);
    }

    $this->delete();
}
```

<!-- sumber: app/Models/Chord.php::deleteWithFiles -->

9. ### **Fitur Admin Kelola User**

   Pengelolaan akun pengguna oleh administrator diimplementasikan pada `UserController` (Listing 5.35) di bawah proteksi *middleware* `admin`. Fungsi `index()` menghitung ringkasan total pengguna dan jumlah administrator, memuat jumlah lagu tiap pengguna (`withCount('songs')`), serta mendukung pencarian berdasarkan `username` atau `email` dan penyaringan peran (`admin` atau `user`/`member`) dengan paginasi 7 baris per halaman. Fungsi `update()` menangani pembaruan peran (`role`) serta batas kuota pembuatan lagu (`song_limit` pada rentang bilangan bulat `0` hingga `255` sesuai tipe kolom `TINYINT UNSIGNED`) disertai proteksi agar administrator tidak dapat menurunkan atau mengubah peran akunnya sendiri. Fungsi `destroy()` juga menolak penghapusan akun sendiri, lalu memanggil `User::deleteWithSongs()` (Listing 5.36) untuk menghapus seluruh lagu beserta berkas *backing track* fisik milik pengguna tersebut secara berantai sebelum menghapus akunnya.

###### **Listing 5.35** Fungsi index(), update(), dan destroy() pada UserController

```php
public function index(Request $request)
{
    $totalPengguna = User::count();
    $jumlahAdmin = User::where('role', 'admin')->count();

    $queryPengguna = User::withCount('songs');

    if ($request->filled('q')) {
        $kataKunciPencarian = $request->input('q');
        $queryPengguna->where(function ($queryPencarian) use ($kataKunciPencarian) {
            $queryPencarian->where('username', 'like', "%{$kataKunciPencarian}%")
                ->orWhere('email', 'like', "%{$kataKunciPencarian}%");
        });
    }

    if ($request->filled('role')) {
        $filterPeran = $request->input('role') === 'member' ? 'user' : $request->input('role');
        if (in_array($filterPeran, ['admin', 'user'])) {
            $queryPengguna->where('role', $filterPeran);
        }
    }

    $daftarPengguna = $queryPengguna->latest('id')->paginate(7)->withQueryString();

    return view('admin.users.index', compact('daftarPengguna', 'totalPengguna', 'jumlahAdmin'));
}

public function update(Request $request, User $pengguna)
{
    $inputTervalidasi = $request->validate([
        'role'       => ['required', 'string', 'in:user,admin'],
        'song_limit' => ['required', 'integer', 'min:0', 'max:255'],
    ]);

    if ($pengguna->id === auth()->id() && $inputTervalidasi['role'] !== $pengguna->role) {
        return back()->with('error', 'Anda tidak dapat mengubah role akun Anda sendiri.');
    }

    $pengguna->update([
        'role'       => $inputTervalidasi['role'],
        'song_limit' => (int) $inputTervalidasi['song_limit'],
    ]);

    return back()->with('status', 'Data pengguna "' . $pengguna->username . '" berhasil diperbarui.');
}

public function destroy(User $pengguna)
{
    if ($pengguna->id === auth()->id()) {
        return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
    }

    $pengguna->deleteWithSongs();

    return back()->with('status', 'Pengguna dan seluruh lagunya berhasil dihapus.');
}
```

<!-- sumber: app/Http/Controllers/UserController.php::index -->

###### **Listing 5.36** Fungsi deleteWithSongs() pada model User

```php
public function deleteWithSongs(): void
{
    foreach ($this->songs as $itemLagu) {
        $itemLagu->deleteWithFiles();
    }

    $this->delete();
}
```

<!-- sumber: app/Models/User.php::deleteWithSongs -->

10. ### **Fitur Admin Kelola Lagu**

    Halaman manajemen seluruh lagu milik semua pengguna (baik publik maupun privat) diimplementasikan melalui *route handler* `admin.songs.index` pada `routes/web.php` (Listing 5.37). Handler ini menghitung tiga ringkasan statistik (total seluruh lagu, jumlah lagu publik, dan jumlah lagu privat), memuat relasi `artist` dan `user`, serta mendukung kombinasi pencarian kata kunci judul atau nama artis (`q`), pencarian `username` pemilik lagu (`owner`), dan penyaringan visibilitas (`all`, `public`, atau `private`) dengan paginasi 7 data per halaman.

###### **Listing 5.37** Route handler manajemen seluruh lagu (admin.songs.index) pada routes/web.php

```php
Route::get('/songs', function (Request $request) {
    $totalLagu = Song::count();
    $jumlahLaguPublik = Song::where('visibility', 'public')->count();
    $jumlahLaguPrivat = Song::where('visibility', 'private')->count();

    $visibilitasAktif = $request->input('visibility', 'all');
    $queryLagu = Song::with(['artist', 'user']);

    if ($request->filled('q')) {
        $kataKunciPencarian = $request->input('q');
        $queryLagu->where(function ($queryPencarian) use ($kataKunciPencarian) {
            $queryPencarian->where('title', 'like', "%{$kataKunciPencarian}%")
                ->orWhereHas('artist', function ($queryArtis) use ($kataKunciPencarian) {
                    $queryArtis->where('name', 'like', "%{$kataKunciPencarian}%");
                });
        });
    }

    if ($request->filled('owner')) {
        $filterPemilik = $request->input('owner');
        $queryLagu->whereHas('user', function ($queryPengguna) use ($filterPemilik) {
            $queryPengguna->where('username', 'like', "%{$filterPemilik}%");
        });
    }

    if ($visibilitasAktif && in_array($visibilitasAktif, ['public', 'private'])) {
        $queryLagu->where('visibility', $visibilitasAktif);
    }

    $daftarLagu = $queryLagu->latest('id')->paginate(7)->withQueryString();

    return view('admin.songs.index', compact(
        'daftarLagu', 'totalLagu', 'jumlahLaguPublik', 'jumlahLaguPrivat', 'visibilitasAktif'
    ));
})->name('songs.index');
```

<!-- sumber: routes/web.php::admin.songs.index -->

11. ### **Fitur Admin Kelola Kategori dan Artist**

    Pengelolaan data master kategori dan artis diimplementasikan masing-masing pada `CategoryController` (Listing 5.38) dan `ArtistController` (Listing 5.39). `CategoryController` mengelola ketiga tipe kategori (`genre`, `mood`, dan `location`) dalam satu halaman terpadu melalui parameter `type`, lengkap dengan perhitungan jumlah entri per tipe, pencarian nama kategori, validasi keunikan nama global (`Rule::unique('categories', 'name')`), serta penghapusan kategori yang terlebih dahulu melepaskan seluruh tautan pivot lagu melalui `$kategori->songs()->detach()` tanpa menghapus lagu terkait. Sementara itu, `ArtistController` menyediakan ringkasan total artis dan jumlah artis terpakai, pencarian nama artis, validasi keunikan nama artis, serta pembatasan penghapusan (*restrict*) pada fungsi `destroy()` sehingga artis yang masih terhubung dengan satu atau lebih lagu akan ditolak penghapusannya dengan pesan umpan balik yang informatif.

###### **Listing 5.38** Fungsi index(), store(), update(), dan destroy() pada CategoryController

```php
public function index(Request $request): View
{
    $tipeDiminta = (string) $request->input('type', 'genre');
    $tipeAktif = array_key_exists($tipeDiminta, self::TYPES) ? $tipeDiminta : 'genre';
    $kataKunciPencarian = trim((string) $request->input('q', ''));

    $petaJumlahPerTipe = [];
    foreach (array_keys(self::TYPES) as $kunciTipe) {
        $petaJumlahPerTipe[$kunciTipe] = Category::where('type', $kunciTipe)->count();
    }

    $queryKategori = Category::withCount('songs')->where('type', $tipeAktif);
    if ($kataKunciPencarian !== '') {
        $queryKategori->where('name', 'like', '%' . $kataKunciPencarian . '%');
    }

    $daftarKategori = $queryKategori->orderBy('name')->paginate(10)->withQueryString();

    return view('admin.categories.index', [
        'daftarKategori'     => $daftarKategori,
        'tipeAktif'          => $tipeAktif,
        'metaTipeAktif'      => self::TYPES[$tipeAktif],
        'daftarTipeKategori' => self::TYPES,
        'petaJumlahPerTipe'  => $petaJumlahPerTipe,
        'kataKunciPencarian' => $kataKunciPencarian,
    ]);
}

public function store(Request $request): RedirectResponse
{
    $request->merge(['name' => trim((string) $request->input('name', ''))]);
    $inputTervalidasi = $request->validate([
        'name' => ['required', 'string', 'max:120', Rule::unique('categories', 'name')],
        'type' => ['required', 'string', Rule::in(array_keys(self::TYPES))],
    ]);

    $kategoriBaru = Category::create($inputTervalidasi);
    $labelTipe = self::TYPES[$kategoriBaru->type]['label'];

    return redirect()->route('admin.categories.index', ['type' => $kategoriBaru->type])
        ->with('status', "{$labelTipe} \"{$kategoriBaru->name}\" berhasil ditambahkan.");
}

public function update(Request $request, Category $kategori): RedirectResponse
{
    $request->merge(['name' => trim((string) $request->input('name', ''))]);
    $inputTervalidasi = $request->validate([
        'name' => ['required', 'string', 'max:120', Rule::unique('categories', 'name')->ignore($kategori->id)],
        'type' => ['required', 'string', Rule::in(array_keys(self::TYPES))],
    ]);

    $kategori->update($inputTervalidasi);
    $labelTipe = self::TYPES[$kategori->type]['label'];

    return redirect()->route('admin.categories.index', ['type' => $kategori->type])
        ->with('status', "{$labelTipe} \"{$kategori->name}\" berhasil diperbarui.");
}

public function destroy(Category $kategori): RedirectResponse
{
    $namaKategori = $kategori->name;
    $tipeKategori = $kategori->type;
    $labelTipe = self::TYPES[$tipeKategori]['label'] ?? 'Kategori';
    $jumlahLaguTerkait = $kategori->songs()->count();

    $kategori->songs()->detach();
    $kategori->delete();

    $pesanStatus = $jumlahLaguTerkait > 0
        ? "{$labelTipe} \"{$namaKategori}\" berhasil dihapus dan dilepas dari {$jumlahLaguTerkait} lagu."
        : "{$labelTipe} \"{$namaKategori}\" berhasil dihapus.";

    return redirect()->route('admin.categories.index', ['type' => $tipeKategori])
        ->with('status', $pesanStatus);
}
```

<!-- sumber: app/Http/Controllers/CategoryController.php::index -->

###### **Listing 5.39** Fungsi index(), store(), update(), dan destroy() pada ArtistController

```php
public function index(Request $request): View
{
    $kataKunciPencarian = trim((string) $request->input('q', ''));
    $totalArtis = Artist::count();
    $jumlahArtisTerpakai = Artist::has('songs')->count();

    $queryArtis = Artist::withCount('songs');
    if ($kataKunciPencarian !== '') {
        $queryArtis->where('name', 'like', '%' . $kataKunciPencarian . '%');
    }

    $daftarArtis = $queryArtis->orderBy('name')->paginate(10)->withQueryString();

    return view('admin.artists.index', [
        'daftarArtis'         => $daftarArtis,
        'totalArtis'          => $totalArtis,
        'jumlahArtisTerpakai' => $jumlahArtisTerpakai,
        'kataKunciPencarian'  => $kataKunciPencarian,
    ]);
}

public function store(Request $request): RedirectResponse
{
    $request->merge(['name' => trim((string) $request->input('name', ''))]);
    $inputTervalidasi = $request->validate([
        'name' => ['required', 'string', 'max:120', Rule::unique('artists', 'name')],
    ]);

    $artisBaru = Artist::create($inputTervalidasi);

    return redirect()->route('admin.artists.index')
        ->with('status', "Artis \"{$artisBaru->name}\" berhasil ditambahkan.");
}

public function update(Request $request, Artist $artis): RedirectResponse
{
    $request->merge(['name' => trim((string) $request->input('name', ''))]);
    $inputTervalidasi = $request->validate([
        'name' => ['required', 'string', 'max:120', Rule::unique('artists', 'name')->ignore($artis->id)],
    ]);

    $artis->update($inputTervalidasi);

    return redirect()->route('admin.artists.index')
        ->with('status', "Artis \"{$artis->name}\" berhasil diperbarui.");
}

public function destroy(Artist $artis): RedirectResponse
{
    $jumlahLagu = $artis->songs()->count();
    if ($jumlahLagu > 0) {
        return redirect()->route('admin.artists.index')
            ->with('error', "Artis \"{$artis->name}\" tidak dapat dihapus karena masih digunakan pada {$jumlahLagu} lagu.");
    }

    $namaArtis = $artis->name;
    $artis->delete();

    return redirect()->route('admin.artists.index')
        ->with('status', "Artis \"{$namaArtis}\" berhasil dihapus.");
}
```

<!-- sumber: app/Http/Controllers/ArtistController.php::index -->

3. ## **Implementasi Tampilan Sistem**

Implementasi antarmuka pengguna aplikasi ChordCue dibangun menggunakan *Blade Template*, *Tailwind CSS*, dan *Alpine.js* dengan gaya tata letak yang konsisten serta responsif dan berfokus pada kenyamanan penggunaan perangkat *desktop*. Pengelompokan halaman disusun berdasarkan hak akses pengguna, dimulai dari antarmuka yang dapat diakses oleh pengguna umum maupun pengguna terdaftar (Subbab 5.3.1 hingga 5.3.8), kemudian diikuti oleh antarmuka manajemen data khusus administrator (Subbab 5.3.9 hingga 5.3.13).

1. ### **Halaman Login & Register**

   Halaman autentikasi terdiri atas halaman Login (`resources/views/auth/login.blade.php`) dan halaman Register (`resources/views/auth/register.blade.php`) yang menggunakan tata letak kartu terpusat di tengah layar dengan judul *"Selamat Datang Kembali"* untuk masuk akun dan *"Buat Akun ChordCue"* untuk pendaftaran akun baru. Pada halaman Login, pengguna memasukkan alamat *email* dan kata sandi (*password*), dilengkapi opsi *Ingat saya* (*remember me*), tombol masuk, pesan umpan balik validasi ketika kredensial tidak sesuai, serta tautan menuju halaman pendaftaran (Gambar 5.11). Pada halaman Register, pengguna mengisi kolom *username*, *email*, *password*, dan konfirmasi *password* dengan validasi sisi server terhadap keunikan *username* dan *email* serta kecocokan kata sandi, disertai tautan kembali ke halaman Login bagi pengguna yang telah memiliki akun (Gambar 5.12).

##### **Gambar 5.11** Tampilan halaman Login

##### **Gambar 5.12** Tampilan halaman Register

2. ### **Halaman Home / Katalog**

   Halaman utama Katalog Lagu (`resources/views/welcome.blade.php`) dapat diakses oleh seluruh pengunjung (*guest*) maupun pengguna terdaftar untuk menjelajahi daftar *chord sheet* berstatus publik. Bagian atas halaman memuat bilah navigasi utama, diikuti bilah pencarian kata kunci dengan *placeholder* *"Cari judul lagu atau artis..."* lengkap dengan tombol hapus pencarian cepat, serta empat *dropdown* penyaring yaitu Artis, Genre, Mood, dan Lokasi. Daftar lagu ditampilkan dalam bentuk grid kartu lagu (maksimal 6 lagu per halaman dengan navigasi paginasi) yang memuat judul, nama artis, nada dasar, tempo BPM, tanda birama, dan label kategori (Gambar 5.13). Ketika pengguna menerapkan kombinasi pencarian dan pemfilteran, hasil kartu langsung diperbarui sesuai kriteria yang dipilih, dan apabila tidak ada lagu yang cocok, sistem menampilkan status kosong *"Tidak Ada Lagu Ditemukan"* disertai tombol pengaturan ulang filter (Gambar 5.14).

##### **Gambar 5.13** Tampilan halaman Home / Katalog lagu publik

##### **Gambar 5.14** Tampilan halaman Home / Katalog saat melakukan pencarian dan pemfilteran lagu

3. ### **Halaman My Songs**

   Halaman Lagu Saya (*My Songs*, `resources/views/my-songs.blade.php`) menampilkan seluruh lagu yang dimiliki oleh pengguna yang sedang masuk (baik *member* maupun administrator). Halaman ini menyediakan tombol *Buat Lagu* untuk membuka modal pembuatan lagu baru, bilah pencarian judul atau artis, serta tombol pengalih filter visibilitas *Publik* dan *Privat* agar pengguna dapat memisahkan lagu yang dibagikan ke katalog umum dan lagu latihan pribadi. Setiap kartu lagu pribadi dilengkapi tombol aksi untuk langsung memutar pada halaman *Player*, menyunting pada *Simple Editor*, atau menghapus lagu beserta konfirmasinya (Gambar 5.15). Apabila pengguna belum memiliki satu pun lagu, halaman menampilkan ilustrasi kondisi kosong beserta tombol pintasan untuk membuat lagu pertama (Gambar 5.16).

##### **Gambar 5.15** Tampilan halaman My Songs dengan daftar lagu milik pengguna dan filter visibilitas

##### **Gambar 5.16** Tampilan halaman My Songs pada kondisi pengguna belum memiliki lagu pribadi

4. ### **Halaman Create New Song**

   Fitur pembuatan lagu baru (*Create New Song*) diimplementasikan sebagai komponen jendela modal dialog (`resources/views/components/songs/create-song-modal.blade.php`) yang terbuka langsung di atas halaman *My Songs* ketika tombol *Buat Lagu* ditekan. Formulir modal ini memuat kolom isian judul lagu (wajib, maksimal 120 karakter), nama artis yang dilengkapi saran daftar artis terdaftar (*datalist* sehingga dapat memilih artis lama maupun mengetik nama baru), nada dasar (*default key* seperti `C`, `D`, `F#`, atau `Bb`), tempo BPM (rentang 40–240), pilihan tanda birama (`4/4`, `3/4`, `2/4`, atau `6/8`), serta pilihan visibilitas (`public` atau `private`). Apabila pengguna non-administrator telah mencapai batas `song_limit`, sistem menampilkan pesan galat batas kuota saat formulir dikirimkan. Tampilan modal formulir pembuatan lagu baru ditunjukkan pada Gambar 5.17.

##### **Gambar 5.17** Tampilan modal form Buat Lagu Baru (Create New Song)

5. ### **Halaman Simple dan Beat Editor**

   Antarmuka penyusunan *chord sheet* dibagi menjadi dua mode editor yang saling terintegrasi melalui tombol pengalih mode pada panel atas terpadu (`resources/views/songs/partials/editor-top-panel.blade.php`). Panel atas menampilkan formulir metadata lagu (judul, artis, nada dasar, BPM, tanda birama, dan visibilitas), pemilih multi-kategori (Genre, Mood, dan Lokasi), serta modul pengelolaan *backing track* MP3 yang mencakup pengunggahan berkas, pemutar pratinjau *play/pause*, tombol *Hapus Audio*, dan pengatur *offset* sinkronisasi dalam detik.

   Pada *Simple Editor* (`resources/views/songs/editor-simple.blade.php`), area kerja utama digunakan untuk menyusun struktur bagian lagu (*section*), menambah atau menyunting baris lirik, serta menempatkan *chord* secara visual di atas indeks karakter huruf tertentu dari panel samping daftar *chord* (Gambar 5.18 dan Gambar 5.19). Apabila pengguna menjatuhkan *chord* pada karakter huruf yang telah ditempati *chord* lain, sistem menangkap respons HTTP `409 Conflict` dan menampilkan jendela modal konfirmasi penimpaan posisi huruf (Gambar 5.20). Sementara itu, pada *Beat Editor* (`resources/views/songs/editor-beat.blade.php`), setiap baris lirik ditampilkan bersama grid birama dan sel ketukan global (*start_beat*) hasil kalkulasi `BeatGridBuilder`, di mana pengguna dapat menempatkan, memindahkan, melepas ketukan (*release beat*) tanpa merusak posisi huruf pada *Simple Editor*, maupun menghapus *chord* seutuhnya (Gambar 5.21). Apabila suatu sel ketukan global telah terisi *chord* lain, sistem menampilkan modal konfirmasi *"Beat Sudah Terisi"* dengan tombol *Timpa Chord* (Gambar 5.22).

##### **Gambar 5.18** Tampilan halaman Simple Editor beserta panel metadata, kategori, dan backing track

##### **Gambar 5.19** Tampilan form tambah/ubah section dan baris lirik pada Simple Editor

##### **Gambar 5.20** Tampilan modal konfirmasi timpa posisi chord pada Simple Editor

##### **Gambar 5.21** Tampilan halaman Beat Editor dengan grid birama dan sel ketukan per baris lirik

##### **Gambar 5.22** Tampilan modal konfirmasi timpa ketukan beat pada Beat Editor

6. ### **Halaman Player**

   Halaman *Player* sesi latihan (`resources/views/songs/player.blade.php`) dirancang dengan tata letak *"Stage & Tape Deck"* yang terdiri atas bagian *header* informasi lagu (judul, artis, nada dasar aktif, tanda birama, serta tautan menuju editor bagi pemilik/admin), bilah kontrol *sticky* bergaya *tape deck* di bagian atas, dan lembar lirik beserta *chord* di bawahnya. Bilah kontrol *sticky* memuat tombol *Putar* dan *Berhenti*, layar status LCD dengan indikator nomor birama/ketukan dan lampu LED ketukan, pengatur tempo BPM (−5, −1, +1, +5, dan reset), pengatur *transpose* (−11 hingga +11 *semitone* beserta reset), tombol *mute* independen untuk *Metronom*, *Suara Chord*, dan *Musik Pengiring* (*backing track*), pengatur *offset*, serta tombol pengalih *Gulir Otomatis* (*auto-scroll*). Sebelum pemutaran dimulai, layar LCD menampilkan status kesiapan aset audio (termasuk progres *polling* TTS atau pramuatan berkas), dan apabila jalur *Suara Chord* atau *Musik Pengiring* mengalami kegagalan muat, hanya tombol jalur terkait yang dinonaktifkan disertai lencana peringatan sementara tombol *Putar*, *Metronom*, dan *Gulir Otomatis* tetap dapat digunakan (Gambar 5.23). Saat sesi latihan berjalan, bilah LCD menampilkan hitung mundur persiapan (*count-in*/*offset*) diikuti penghitung birama/ketukan secara waktu nyata, *chord* aktif disorot secara visual pada lembar lirik bersamaan dengan suara aba-aba TTS, dan halaman bergulir otomatis mengikuti ketukan serta hasil *transpose* yang dipilih (Gambar 5.24).

##### **Gambar 5.23** Tampilan halaman Player sebelum pemutaran dimulai

##### **Gambar 5.24** Tampilan halaman Player saat sesi latihan berjalan dengan sorotan chord aktif dan perubahan transpose

7. ### **Halaman Pustaka Chord**

   Halaman Pustaka Chord (`resources/views/chords/index.blade.php`) dapat diakses oleh seluruh pengguna termasuk *guest* sebagai referensi notasi, cara pelafalan, dan bentuk penjarian gitar. Tata letak halaman terbagi menjadi dua kolom utama: sisi kiri memuat bilah pencarian (*"Cari nama chord..."*) serta grid daftar hingga 25 kartu *chord* per halaman dengan navigasi paginasi, sedangkan sisi kanan memuat panel pratinjau *sticky* yang menampilkan nama *chord* terpilih, teks pelafalan Bahasa Indonesia (*pronunciation*), serta gambar diagram posisi jari pada *fretboard* gitar (dengan gambar *fallback* apabila diagram belum diunggah). Apabila kata kunci pencarian tidak cocok dengan data mana pun, sistem menampilkan kondisi kosong *"Chord Tidak Ditemukan"*. Tampilan halaman Pustaka Chord ditunjukkan pada Gambar 5.25.

##### **Gambar 5.25** Tampilan daftar kartu chord dan panel pratinjau diagram jari pada halaman Pustaka Chord

8. ### **Halaman Pengaturan Profil**

   Halaman Pengaturan Profil (`resources/views/profile/edit.blade.php`) dapat diakses oleh setiap pengguna yang telah masuk melalui menu akun pada bilah navigasi. Halaman ini menyusun tiga panel formulir secara vertikal, yaitu formulir pembaruan informasi profil (*username* dan *email*), formulir pembaruan kata sandi (kata sandi saat ini, kata sandi baru, dan konfirmasi kata sandi), serta bagian penghapusan akun permanen (Gambar 5.26). Ketika pengguna menekan tombol hapus akun, sistem menampilkan jendela modal konfirmasi yang mewajibkan pengisian kata sandi aktif untuk memverifikasi identitas sebelum menghapus akun beserta seluruh lagu miliknya (Gambar 5.27).

##### **Gambar 5.26** Tampilan halaman Pengaturan Profil pengguna

##### **Gambar 5.27** Tampilan modal konfirmasi penghapusan akun pada halaman Pengaturan Profil

9. ### **Halaman Admin Kelola User**

   Halaman Admin Kelola User (`resources/views/admin/users/index.blade.php`) hanya dapat diakses oleh administrator untuk mengawasi akun, peran, dan kuota pembuatan lagu. Bagian atas halaman menampilkan dua kartu statistik ringkas (*Total User* dan *Admin*), bilah pencarian *username* atau *email*, serta *dropdown* penyaring peran (*Semua Role*, *Admin*, dan *Member*). Tabel utama memuat informasi identitas akun, lencana peran, kolom *Lagu / Kuota* yang menampilkan jumlah lagu aktif dibandingkan `song_limit`, serta tombol aksi *Edit* dan *Hapus* (Gambar 5.28). Menekan tombol *Edit* membuka jendela modal *"Edit Role & Kuota Pengguna"* yang memungkinkan administrator mengganti peran (*Member* atau *Admin*) serta mengatur nilai *Kuota Maksimal Lagu (`song_limit`)* pada rentang 0 hingga 255, dengan proteksi bahwa administrator tidak dapat menurunkan peran akunnya sendiri (Gambar 5.29). Sementara itu, menekan tombol *Hapus* pada akun lain memunculkan dialog konfirmasi penghapusan pengguna beserta seluruh lagu miliknya (Gambar 5.30).

##### **Gambar 5.28** Tampilan daftar pengguna dan filter peran pada halaman Admin Kelola User

##### **Gambar 5.29** Tampilan modal form Edit Role & Kuota Pengguna pada halaman Admin Kelola User

##### **Gambar 5.30** Tampilan dialog konfirmasi penghapusan pengguna pada halaman Admin Kelola User

10. ### **Halaman Admin Kelola Lagu**

    Halaman Admin Kelola Lagu (`resources/views/admin/songs/index.blade.php`) menyediakan kendali penuh bagi administrator terhadap seluruh lagu di dalam sistem, baik yang berstatus publik maupun privat. Halaman ini diawali tiga kartu statistik ringkas (*Total Lagu*, *Public*, dan *Private*), diikuti kontrol pencarian judul atau artis, kolom pencarian *username* pemilik lagu, dan filter visibilitas. Tabel daftar lagu menyajikan judul, artis, pemilik lagu, nada dasar, BPM, status visibilitas, serta tiga tombol aksi langsung yaitu *Putar* (membuka *Player*), *Edit* (membuka *Simple Editor*), dan *Hapus* (disertai dialog konfirmasi). Tampilan halaman Admin Kelola Lagu ditunjukkan pada Gambar 5.31.

##### **Gambar 5.31** Tampilan daftar seluruh lagu dan kontrol filter pada halaman Admin Kelola Lagu

11. ### **Halaman Admin Kelola Kategori**

    Halaman Admin Kelola Kategori (`resources/views/admin/categories/index.blade.php`) mengonsolidasikan manajemen tiga tipe kategori dalam satu halaman menggunakan tiga kartu tab pemilih di bagian atas, yaitu *Genre*, *Mood*, dan *Lokasi*, yang masing-masing menampilkan jumlah entri aktif. Di bawah tab terdapat bilah pencarian sesuai tipe aktif, tombol *Tambah* dinamis (misalnya *Tambah Genre*), serta tabel daftar kategori yang menampilkan nama kategori, jumlah keterpakaian pada lagu, dan tombol aksi *Edit* serta *Hapus* (Gambar 5.32). Operasi penambahan dan pengubahan dilakukan melalui jendela modal formulir yang memvalidasi keunikan nama kategori dan pilihan tipe (Gambar 5.33 dan Gambar 5.34), sedangkan penghapusan dilindungi jendela modal konfirmasi yang menjelaskan bahwa kategori akan dilepas dari lagu terkait tanpa menghapus lagunya (Gambar 5.35).

##### **Gambar 5.32** Tampilan daftar kategori dan tab pemilih tipe (Genre, Mood, Lokasi) pada halaman Admin Kelola Kategori

##### **Gambar 5.33** Tampilan modal form Tambah Kategori pada halaman Admin Kelola Kategori

##### **Gambar 5.34** Tampilan modal form Edit Kategori pada halaman Admin Kelola Kategori

##### **Gambar 5.35** Tampilan modal konfirmasi Hapus Kategori pada halaman Admin Kelola Kategori

12. ### **Halaman Admin Kelola Artist**

    Halaman Admin Kelola Artist (`resources/views/admin/artists/index.blade.php`) digunakan oleh administrator untuk mengelola tabel master artis secara terpusat. Bagian atas memuat tombol *Tambah Artis*, dua kartu statistik (*Total Artis* dan *Dipakai di Lagu*), serta bilah pencarian nama artis. Tabel daftar artis menyajikan nama artis, jumlah lagu terkait, lencana status keterpakaian (*"Dipakai di Lagu"* atau *"Belum Dipakai"*), dan tombol aksi *Edit* serta *Hapus* (Gambar 5.36). Sesuai aturan integritas referensial `ON DELETE RESTRICT`, tombol *Hapus* secara visual dinonaktifkan pada artis yang masih dipakai di lagu dan hanya aktif pada artis berstatus *"Belum Dipakai"*. Penambahan, pembaruan nama artis, dan konfirmasi penghapusan masing-masing ditampilkan melalui jendela modal tersendiri (Gambar 5.37, Gambar 5.38, dan Gambar 5.39).

##### **Gambar 5.36** Tampilan daftar artis dan kartu statistik pada halaman Admin Kelola Artist

##### **Gambar 5.37** Tampilan modal form Tambah Artis pada halaman Admin Kelola Artist

##### **Gambar 5.38** Tampilan modal form Edit Artis pada halaman Admin Kelola Artist

##### **Gambar 5.39** Tampilan modal konfirmasi Hapus Artis pada halaman Admin Kelola Artist

13. ### **Halaman Add & Edit Chord (Mode Admin pada Pustaka Chord)**

    Pengelolaan data master *chord* oleh administrator terintegrasi langsung ke dalam halaman Pustaka Chord melalui mode admin yang menampilkan tombol *Tambah Chord* pada bagian *header* serta tombol *Edit* pada panel pratinjau kanan. Menekan tombol *Tambah Chord* membuka jendela modal *"Buat Chord Baru"* (`resources/views/components/chords/create-chord-modal.blade.php`) yang menyediakan kolom nama *chord* (contoh: `G#m7`), kolom cara baca dalam Bahasa Indonesia (validasi hanya huruf, angka, dan spasi tanpa simbol, contoh: `Cis minor`), serta area unggah gambar diagram jari dengan pratinjau dan tombol hapus berkas sebelum disimpan (Gambar 5.40). Sementara itu, menekan tombol *Edit* pada panel pratinjau membuka jendela modal *"Edit Chord"* (`resources/views/components/chords/edit-chord-modal.blade.php`) yang memungkinkan administrator memperbarui nama *chord*, teks cara baca (yang otomatis memicu regenerasi audio TTS), mengganti gambar diagram jari, atau menghapus *chord* melalui tombol *Hapus* dengan dialog konfirmasi apabila *chord* belum dipakai pada lagu mana pun (Gambar 5.41).

##### **Gambar 5.40** Tampilan modal form Buat Chord Baru (Add Custom Chord) pada mode Admin

##### **Gambar 5.41** Tampilan modal form Edit dan Hapus Chord pada mode Admin
