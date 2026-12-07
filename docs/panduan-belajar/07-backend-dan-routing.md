# 07 — Backend dan Routing

## Tujuan Pembelajaran

Setelah mempelajari bab ini, kamu mampu:

- Membaca seluruh rute web di `routes/web.php` dan `routes/auth.php` beserta grup middleware-nya (`guest`, `auth`, `admin`).
- Memahami cara kerja `EnsureUserIsAdmin` dan `SongPolicy` dalam melindungi fitur pribadi dan panel admin.
- Membedah logika Controller (`SongController`, `SongTimelineController`, `SongAudioController`, `ChordController`), Services, Job, dan Artisan Commands baris demi baris.

## Prasyarat

- Sudah memahami [Bab 05 — Database](05-database-dan-relasi.md) dan [Bab 06 — Alur Kerja Aplikasi](06-alur-kerja-aplikasi.md).

---

## 1. Pengenalan Konsep: Router, Middleware, Controller, dan Policy

> **Analogi Gedung Konser:**
> - **`routes/web.php`** adalah papan penunjuk ruangan (*"/chords ke Ruang Pustaka, /admin/users ke Ruang Pengelola"*).
> - **Middleware (`auth`, `admin`)** adalah penjaga koridor yang mencegat pengunjung di pintu masuk grup ruangan sebelum sempat bertemu Controller.
> - **Policy (`SongPolicy`)** adalah aturan di dalam ruangan: kamu memang sudah masuk area tamu terdaftar (`auth`), tetapi saat mau mengedit Lagu #5, petugas memeriksa KTP-mu — apakah kamu pemilik Lagu #5 atau Admin?
> - **Service & Job** adalah tenaga ahli pendukung di belakang meja Controller.

---

## 2. Peta Lengkap Routing Aktual (`routes/web.php` & `routes/auth.php`)

### A. Rute Terbuka (Guest, User, dan Admin) — `routes/web.php` L20–77
- `GET /` (`home`, closure L20–64): Katalog lagu `visibility = 'public'` dengan filter `q`, `artist_id`, `genre`, `mood`, `location`, dipaginasi **6 lagu/halaman**.
- `GET /chords` (`chords.index`, `ChordController::index`, L71): Pustaka chord, filter `q`, **25 chord/halaman**, panel preview kanan.
- `GET /songs/{song}/timeline` (`songs.timeline`, `SongTimelineController::show`, L74): Endpoint JSON timeline + transpose (`-11..+11`), dijaga `SongPolicy::view`.
- `GET /songs/{song}` (`songs.show`, `SongController::show`, L77): Halaman Player latihan, dijaga `SongPolicy::view`.

### B. Rute Pengguna Login (`middleware('auth')`) — `routes/web.php` L79–146
- `GET /dashboard` (`dashboard`, L66–68): Redirect langsung ke `home` (`/`).
- `GET /my/songs` (`my.songs`, closure L91–117): Lagu milik user login saja (termasuk untuk Admin), filter `q` & `visibility`, **6 lagu/halaman**.
- **Profil** (`ProfileController`, L86–88): `/profile` (`GET`, `PATCH`, `DELETE`).
- **Lagu & Editor** (`SongController`, L127–132): `POST /songs`, `/songs/{song}/editor/simple` (dan alias `/edit`), `/songs/{song}/editor/beat`, `PATCH /songs/{song}`, `DELETE /songs/{song}`.
- **Backing Track & Offset** (`SongAudioController`, L81–83): `POST/DELETE /songs/{song}/backing-track`, `PATCH /songs/{song}/backing-track/offset`.
- **Section, Baris Lirik & Placement** (L135–146): `SongSectionController`, `LyricLineController`, `ChordPlacementController` (`store`, `update`, `release`, `destroy`).

### C. Rute Khusus Admin (`middleware(['auth', 'admin'])`) — `routes/web.php` L120–201
- **Mutasi Chord** (`ChordController`, L120–124): `POST /chords`, `PUT /chords/{chord}`, `DELETE /chords/{chord}`.
- **Prefix `/admin`** (`admin.*`, L149–201):
  - `/admin/users` (`UserController`: `index` paginasi 7, `update` role & `song_limit`, `destroy`).
  - `/admin/songs` (closure L155–188: semua lagu publik/privat, filter `q`, `owner`, `visibility`, paginasi 7).
  - `/admin/categories` (`CategoryController`: CRUD tab `genre`, `mood`, `location`, paginasi per halaman).
  - `/admin/artists` (`ArtistController`: CRUD artis, paginasi 10).

### D. Rute Autentikasi Breeze — `routes/auth.php` L14–59
- Guest: `/register`, `/login`, `/forgot-password`, `/reset-password/{token}`.
- Auth: `/verify-email`, `/confirm-password`, `PUT /password`, `POST /logout`. *(Catatan: model `User` tidak mewajibkan verifikasi email — lihat [fitur/authentication.md](fitur/authentication.md).)*

---

## 3. Bedah Kode Line-by-Line: Middleware, Policy, dan Pembuatan Lagu

### A. Middleware `EnsureUserIsAdmin` (`app/Http/Middleware/EnsureUserIsAdmin.php` L18–25)

```php
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || $request->user()->role !== 'admin') {
            abort(403, 'Akses khusus administrator.');
        }

        return $next($request);
    }
```

| Baris | Kode | Penjelasan |
|---|---|---|
| 18 | `handle(Request $request, Closure $next): Response` | Setiap request yang lewat grup `admin` masuk ke fungsi ini lebih dulu sebelum menyentuh Controller. `$next` adalah fungsi penerus ke tujuan berikutnya. |
| 20 | `if (! $request->user() \|\| $request->user()->role !== 'admin')` | Mengecek apakah user belum login (`null`) **atau** kolom `role`-nya bukan `'admin'`. |
| 21 | `abort(403, ...)` | Menghentikan request seketika dan mengirim HTTP `403 Forbidden`. |
| 24 | `return $next($request);` | Jika benar admin, teruskan request ke Controller. |

### B. Policy `SongPolicy` (`app/Policies/SongPolicy.php` L30–56)

```php
    public function view(?User $user, Song $song): bool
    {
        if ($song->visibility === 'public') {
            return true;
        }

        if ($user === null) {
            return false;
        }

        return $user->id === $song->user_id || $user->role === 'admin';
    }

    public function update(User $user, Song $song): bool
    {
        return $user->id === $song->user_id || $user->role === 'admin';
    }
```

- **Mengapa `view` memakai `?User $user` (boleh null) sedangkan `update` memakai `User $user`?**
  Karena lagu publik boleh dilihat oleh **Guest** (`$user === null`), sehingga `?User` mengizinkan Laravel mengecek policy untuk tamu. Sebaliknya, aksi `update` atau `delete` selalu membutuhkan pengguna yang sudah login.

### C. Controller `SongController::store()` (`app/Http/Controllers/SongController.php` L64–138)

```php
    public function store(Request $request)
    {
        // 1. Otorisasi & Validasi Input
        $validated = $request->validate([
            'title' => 'required|string|max:120',
            'artist' => ['nullable', 'string', 'max:255'],
            'default_key' => ['nullable', 'string', 'max:45'],
            'bpm' => 'required|integer|min:40|max:240',
            'time_signature' => 'required|string|in:4/4,3/4,2/4,6/8',
            'visibility' => 'required|in:public,private',
        ], [
            'title.required' => 'Judul lagu wajib diisi.',
            'default_key.max' => 'Nada dasar maksimal 45 karakter.',
            'bpm.required' => 'BPM wajib diisi.',
            'bpm.integer' => 'BPM harus berupa angka.',
            'bpm.min' => 'BPM minimal 40.',
            'bpm.max' => 'BPM maksimal 240.',
            'time_signature.required' => 'Time signature wajib dipilih.',
            'visibility.required' => 'Visibilitas lagu wajib dipilih.',
        ]);

        // 2. Query Database (Transaksi + lockForUpdate pada baris user untuk mencegah race condition kuota)
        $trimmedArtist = isset($validated['artist']) ? trim($validated['artist']) : '';
        [$numerator, $denominator] = explode('/', $validated['time_signature']);
        $trimmedKey = isset($validated['default_key']) ? trim($validated['default_key']) : '';

        $creationResult = DB::transaction(function () use ($validated, $trimmedArtist, $numerator, $denominator, $trimmedKey) {
            $lockedUser = User::where('id', auth()->id())->lockForUpdate()->firstOrFail();

            if ($lockedUser->role !== 'admin') {
                $currentSongCount = Song::where('user_id', $lockedUser->id)->count();
                if ($currentSongCount >= $lockedUser->song_limit) {
                    return [
                        'quota_exceeded' => true,
                        'song_limit'     => $lockedUser->song_limit,
                        'song'           => null,
                    ];
                }
            }

            $artistId = null;
            if ($trimmedArtist !== '') {
                $artist = Artist::firstOrCreate([
                    'name' => $trimmedArtist,
                ]);
                $artistId = $artist->id;
            }

            $song = Song::create([
                'user_id'                    => $lockedUser->id,
                'title'                      => $validated['title'],
                'artist_id'                  => $artistId,
                'default_key'                => $trimmedKey !== '' ? $trimmedKey : null,
                'bpm'                        => (int) $validated['bpm'],
                'time_signature_numerator'   => (int) $numerator,
                'time_signature_denominator' => (int) $denominator,
                'visibility'                 => $validated['visibility'],
            ]);

            return [
                'quota_exceeded' => false,
                'song_limit'     => $lockedUser->song_limit,
                'song'           => $song,
            ];
        });

        if ($creationResult['quota_exceeded']) {
            return back()->with('error', 'Batas kuota lagu (' . $creationResult['song_limit'] . ' lagu) telah tercapai. Hapus lagu lama untuk membuat lagu baru.');
        }

        $song = $creationResult['song'];

        // 3. Response / Render View
        return redirect()->route('my.songs')->with('status', 'Lagu "' . $song->title . '" berhasil dibuat.');
    }
```

- **Perhatikan alur linear 3 tahap:** (1) Validasi input → (2) Transaksi DB + `lockForUpdate()` pada baris `users` agar dua request bersamaan tidak bisa melampaui `song_limit`, resolusi `Artist::firstOrCreate`, pecah `"4/4"` dengan `explode('/', ...)`, dan `Song::create` → (3) Redirect ke `my.songs` dengan flash `status`.
- **Perbaikan audit 29 Nov 2026:** Baris 66 (`'title' => 'required|string|max:120'`) diselaraskan dari sebelumnya `max:255` agar sesuai dengan panjang `VARCHAR(120)` di tabel `songs`.

---

## 4. Ringkasan Komponen Backend Lainnya

| Kategori | File | Peran Ringkas |
|---|---|---|
| **Controllers** | `SongTimelineController`, `SongAudioController`, `ChordPlacementController`, `SongSectionController`, `LyricLineController`, `ChordController`, `UserController`, `ArtistController`, `CategoryController`, `ProfileController` | Detail per-fitur dibahas *end-to-end* di folder [fitur/](fitur/index.md) dan daftar method di [16 — Indeks File dan Function](16-indeks-file-dan-function.md). |
| **Services** | `ChordTransposer`, `BeatGridBuilder`, `PronunciationGenerator` | Mengisolasi rumus musik & pengucapan Bahasa Indonesia. |
| **Queue Job** | `app/Jobs/GenerateChordAudio.php` | Memanggil `edge-tts`, verifikasi file MP3 `> 0` byte, mengisi `chords.file_path`. |
| **Artisan CLI** | `ServeAllCommand` (`serve:all`), `GenerateChordAudioCommand` (`chords:generate-audio`), `RegenerateChordPronunciationCommand` (`chords:regenerate-pronunciation`) | Mempermudah operasional dev server + worker dan pemulihan audio/pronunciation massal. |

---

## 5. Debugging Backend

```powershell
# Melihat seluruh URL, method HTTP, nama route, middleware, dan controller
php artisan route:list

# Filter khusus route lagu
php artisan route:list --path=songs

# Melihat log error Laravel terbaru
Get-Content storage\logs\laravel.log -Tail 50
```

---

## 6. Latihan & Kuis

### Latihan
1. Buka `routes/web.php` baris 155–188. Mengapa filter `owner` di `/admin/songs` memakai `whereHas('user', ...)`?
2. Buka `app/Http/Controllers/UserController.php` baris 52–61. Baris kode mana yang mencegah admin menghapus akunnya sendiri?

### Kuis
1. Apa perbedaan antara `403` yang dilempar `EnsureUserIsAdmin` dengan `403` dari `Gate::authorize('update', $song)`?
2. Di `SongController::store()`, apa yang terjadi jika user mengetik nama artis yang belum ada di tabel `artists`?

#### Kunci Jawaban
1. Karena tabel `songs` hanya menyimpan `user_id`, bukan `username`. `whereHas('user', ...)` melakukan subquery ke tabel `users` untuk mencari kecocokan `username`.
2. Baris 54–56 di `UserController.php`: `if ($user->id === auth()->id()) { return back()->with('error', ...); }`.
3. **Kuis 1:** `EnsureUserIsAdmin` memeriksa **peran global (`role === 'admin'`)** sebelum menyentuh Controller rute admin; `Gate::authorize` melalui `SongPolicy` memeriksa **kepemilikan atau izin atas satu objek `Song` spesifik**.
4. **Kuis 2:** `Artist::firstOrCreate(['name' => $artistName])` otomatis membuat baris artis baru jika belum ada dan mengembalikan ID-nya.

---

## Rangkuman & Checklist

- `routes/web.php` membagi akses menjadi zona publik, `auth`, dan `admin` (`EnsureUserIsAdmin` di `bootstrap/app.php`).
- Controller menjaga alur linear 3 langkah dan menyerahkan otorisasi lagu ke `SongPolicy` serta logika musik ke `app/Services/`.
- **Lanjut ke:** [08 — Frontend dan Interaksi](08-frontend-dan-interaksi.md).

- [ ] Saya dapat membaca daftar route di `routes/web.php` dan menemukan controller tujuannya.
- [ ] Saya memahami cara kerja `EnsureUserIsAdmin` dan `SongPolicy`.
- [ ] Saya memahami peran `Artist::firstOrCreate` dan cek `song_limit` di `SongController::store()`.
