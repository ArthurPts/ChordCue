# 05 — Database dan Relasi

## Tujuan Pembelajaran

Setelah mempelajari bab ini, kamu mampu:

- Menjelaskan 10 tabel inti ChordCue dan 3 berkas migrasi bawaan Laravel beserta seluruh kolom, tipe data, *nullability*, nilai bawaan, *index*, dan *foreign key*.
- Membaca diagram ERD aktual proyek dan menjelaskan alasan setiap relasi (`one-to-many` dan `many-to-many`).
- Membedah isi Model Eloquent (`$fillable`, `casts()`, `$timestamps`, relasi, dan `deleteWithFiles()`/`deleteWithSongs()`) baris demi baris.
- Membedakan aturan penghapusan di level database (`ON DELETE CASCADE` / `RESTRICT`) dengan pembersihan file di level aplikasi.

## Prasyarat

- Memahami arsitektur MVC dan Model ([04 — Arsitektur dan Struktur Proyek](04-arsitektur-dan-struktur-proyek.md)).

---

## 1. Pengenalan Konsep: Tabel, Primary Key, Foreign Key, dan ORM

> **Analogi Lemari Arsip Perpustakaan:**
> Bayangkan sebuah rak arsip lagu. Kamu tidak mungkin menulis biodata artis lengkap secara berulang di setiap lembar lagu — jika nama band berubah, kamu harus mencoret ratusan kertas. Sebagai gantinya, kita menyimpan kartu artis di laci `artists` dengan nomor kartu unik (**Primary Key `id`**), lalu lembar lagu di laci `songs` cukup mencatat nomor kartu artis tersebut (**Foreign Key `artist_id`**). Dalam Laravel, **Eloquent ORM** adalah penerjemah yang mengubah baris tabel MySQL menjadi objek PHP (`$lagu->artist->name`) tanpa menulis query SQL mentah secara manual.

---

## 2. Diagram ERD Aktual (`database/migrations/*.php`)

Diagram berikut disusun langsung dari 12 file migrasi di `database/migrations/` (10 tabel domain ChordCue + tabel infrastruktur `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`):

```mermaid
erDiagram
    USERS ||--o{ SONGS : "memiliki (cascade)"
    ARTISTS ||--o{ SONGS : "membawakan (restrict)"
    SONGS }o--o{ CATEGORIES : "category_song (cascade)"
    CATEGORIES }o--o{ SONGS : "category_song (cascade)"
    SONGS ||--o{ SONG_SECTIONS : "memuat (cascade)"
    SONG_SECTIONS ||--o{ LYRIC_LINES : "memuat (cascade)"
    LYRIC_LINES ||--o{ CHORD_PLACEMENTS : "memuat (cascade)"
    CHORDS ||--o{ CHORD_PLACEMENTS : "dipakai oleh (restrict DB & tolak di Model)"
    CHORDS ||--o{ CHORD_DIAGRAMS : "memiliki diagram (cascade)"

    USERS {
        bigint id PK
        varchar username UK
        varchar email UK
        varchar password
        enum role
        tinyint song_limit
        timestamp created_at
        timestamp updated_at
        varchar remember_token
    }
    ARTISTS {
        bigint id PK
        varchar name UK
    }
    CATEGORIES {
        bigint id PK
        varchar name UK
        enum type
    }
    SONGS {
        bigint id PK
        bigint user_id FK
        varchar title
        bigint artist_id FK
        varchar default_key
        smallint bpm
        tinyint time_signature_numerator
        tinyint time_signature_denominator
        varchar backing_track_path
        decimal backing_track_offset
        enum visibility
        timestamp created_at
        timestamp updated_at
    }
    CATEGORY_SONG {
        bigint category_id PK,FK
        bigint song_id PK,FK
    }
    SONG_SECTIONS {
        bigint id PK
        bigint song_id FK
        varchar name
        int sequence
    }
    LYRIC_LINES {
        bigint id PK
        bigint song_section_id FK
        int line_number
        text content
    }
    CHORD_PLACEMENTS {
        bigint id PK
        bigint lyric_line_id FK
        bigint chord_id FK
        int position
        int start_beat
    }
    CHORDS {
        bigint id PK
        varchar name UK
        varchar pronunciation
        varchar file_path
    }
    CHORD_DIAGRAMS {
        bigint id PK
        bigint chord_id FK
        varchar file_path
    }
```

---

## 3. Kamus Skema Database Lengkap (`database/migrations/*.php`)

### A. 10 Tabel Inti Aplikasi ChordCue

| Tabel & File Migrasi | Kolom Aktual | Tipe, Batas & Constraint | Penjelasan & Alasan Relasi |
|---|---|---|---|
| `users`<br>`0001_01_01_000000_create_users_table.php` (L14–23) | `id`<br>`username`<br>`email`<br>`password`<br>`role`<br>`song_limit`<br>`created_at`, `updated_at`<br>`remember_token` | `BIGINT UNSIGNED` AI PK<br>`VARCHAR(120)` NOT NULL, `UNIQUE`<br>`VARCHAR(255)` NOT NULL, `UNIQUE`<br>`VARCHAR(255)` NOT NULL<br>`ENUM('user','admin')` DEFAULT `'user'`<br>`TINYINT UNSIGNED` DEFAULT `5`<br>`TIMESTAMP` NULL<br>`VARCHAR(100)` NULL | Menyimpan akun pengguna, peran akses, serta batas maksimal jumlah lagu (`song_limit`). |
| `artists`<br>`2026_10_14_000001_create_artists_table.php` (L14–17) | `id`<br>`name` | `BIGINT UNSIGNED` AI PK<br>`VARCHAR(120)` NOT NULL, `UNIQUE` | Normalisasi nama artis/band agar unik dan memudahkan filter katalog tanpa duplikasi teks di `songs`. |
| `categories`<br>`2026_10_14_000002_create_categories_table.php` (L14–18) | `id`<br>`name`<br>`type` | `BIGINT UNSIGNED` AI PK<br>`VARCHAR(120)` NOT NULL, `UNIQUE`<br>`ENUM('mood','location','genre')` NOT NULL | Menyimpan tag pengelompokan lagu yang dibagi menjadi 3 tipe. |
| `songs`<br>`2026_10_14_000003_create_songs_table.php` (L14–27) | `id`<br>`user_id`<br>`title`<br>`artist_id`<br>`default_key`<br>`bpm`<br>`time_signature_numerator`<br>`time_signature_denominator`<br>`backing_track_path`<br>`backing_track_offset`<br>`visibility`<br>`created_at`, `updated_at` | `BIGINT UNSIGNED` AI PK<br>FK → `users.id` `ON DELETE CASCADE, ON UPDATE CASCADE`<br>`VARCHAR(120)` NOT NULL<br>FK → `artists.id` NULL, `ON DELETE RESTRICT, ON UPDATE CASCADE`<br>`VARCHAR(45)` NULL<br>`SMALLINT UNSIGNED` DEFAULT `80`<br>`TINYINT UNSIGNED` DEFAULT `4`<br>`TINYINT UNSIGNED` DEFAULT `4`<br>`VARCHAR(255)` NULL<br>`DECIMAL(6,3)` NULL<br>`ENUM('public','private')` DEFAULT `'private'`<br>`TIMESTAMP` NULL | Entitas utama lagu. `artist_id` boleh `NULL` (opsional seperti `default_key`), namun bila sudah merujuk ke suatu artis, penghapusan artis ditolak oleh `restrictOnDelete()`. |
| `category_song`<br>`2026_10_14_000004_create_category_song_table.php` (L14–18) | `category_id`<br>`song_id` | FK → `categories.id` `ON DELETE CASCADE`<br>FK → `songs.id` `ON DELETE CASCADE`<br>Composite PK (`category_id`, `song_id`) | Tabel pivot *many-to-many*: 1 lagu dapat punya banyak kategori, 1 kategori dipakai banyak lagu. |
| `chords`<br>`2026_10_14_000005_create_chords_table.php` (L14–19) | `id`<br>`name`<br>`pronunciation`<br>`file_path` | `BIGINT UNSIGNED` AI PK<br>`VARCHAR(120)` NOT NULL, `UNIQUE`<br>`VARCHAR(120)` NOT NULL<br>`VARCHAR(255)` NULL | Master chord unik (`Am`, `Cmaj7`), teks pelafalan TTS, dan path MP3 relatif (`NULL` bila belum tersedia). |
| `song_sections`<br>`2026_10_14_000006_create_song_sections_table.php` (L14–19) | `id`<br>`song_id`<br>`name`<br>`sequence` | `BIGINT UNSIGNED` AI PK<br>FK → `songs.id` `ON DELETE CASCADE`<br>`VARCHAR(120)` NOT NULL<br>`INT` NOT NULL | Menyimpan urutan bagian lagu (*Verse, Chorus*) dengan angka urut `sequence`. |
| `lyric_lines`<br>`2026_10_14_000007_create_lyric_lines_table.php` (L14–19) | `id`<br>`song_section_id`<br>`line_number`<br>`content` | `BIGINT UNSIGNED` AI PK<br>FK → `song_sections.id` `ON DELETE CASCADE`<br>`INT` NOT NULL<br>`TEXT` NOT NULL | Menyimpan tiap baris teks lirik dalam sebuah section. |
| `chord_placements`<br>`2026_10_14_000008_create_chord_placements_table.php` (L14–20) | `id`<br>`lyric_line_id`<br>`chord_id`<br>`position`<br>`start_beat` | `BIGINT UNSIGNED` AI PK<br>FK → `lyric_lines.id` `ON DELETE CASCADE`<br>FK → `chords.id` `ON DELETE RESTRICT`<br>`INT` NULL<br>`INT` NULL | Menyimpan dua koordinat independen: `position` (indeks karakter mulai `0` untuk tampilan) dan `start_beat` (ketukan global mulai `1` untuk audio). |
| `chord_diagrams`<br>`2026_10_14_000009_create_chord_diagrams_table.php` (L14–18) | `id`<br>`chord_id`<br>`file_path` | `BIGINT UNSIGNED` AI PK<br>FK → `chords.id` `ON DELETE CASCADE`<br>`VARCHAR(255)` NULL | Menyimpan path file gambar diagram jari chord. **(Catatan: tidak ada kolom `image_path` atau `finger_detail`; hanya `id`, `chord_id`, `file_path`.)** |

### B. Tabel Infrastruktur Bawaan Laravel (3 File Migrasi Awal)

- **`password_reset_tokens` & `sessions`** (`0001_01_01_000000_create_users_table.php` L25–38): token reset sandi (`email` PK) dan penyimpanan sesi login (`SESSION_DRIVER=database`, `user_id` di-index tanpa FK, `last_activity` di-index).
- **`cache` & `cache_locks`** (`0001_01_01_000001_create_cache_table.php` L14–24): `CACHE_STORE=database`.
- **`jobs`, `job_batches`, `failed_jobs`** (`0001_01_01_000002_create_jobs_table.php` L14–45): antrean job `GenerateChordAudio` saat `QUEUE_CONNECTION=database` serta pencatatan error permanen agar bisa diulang lewat `php artisan queue:retry`.

---

## 4. Bedah Kode Model Eloquent Line-by-Line

### A. `app/Models/Song.php` (Baris 12–86)

```php
class Song extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'artist_id',
        'default_key',
        'bpm',
        'time_signature_numerator',
        'time_signature_denominator',
        'backing_track_path',
        'backing_track_offset',
        'visibility',
    ];

    protected function casts(): array
    {
        return [
            'bpm'                        => 'integer',
            'time_signature_numerator'   => 'integer',
            'time_signature_denominator' => 'integer',
            'backing_track_offset'       => 'decimal:3',
        ];
    }

    public function deleteWithFiles(): void
    {
        if ($this->backing_track_path && Storage::disk('public')->exists($this->backing_track_path)) {
            Storage::disk('public')->delete($this->backing_track_path);
        }

        $this->delete();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_song');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(SongSection::class);
    }
}
```

| Baris | Kode | Penjelasan |
|---|---|---|
| 16–27 | `protected $fillable = [...]` | *Whitelist* kolom yang boleh diisi massal lewat `Song::create([...])` atau `$lagu->update([...])`, melindungi kolom `id` dari *mass-assignment*. |
| 29–37 | `protected function casts(): array` | Mengonversi tipe nilai saat dibaca dari database: `bpm` jadi integer PHP, `backing_track_offset` jadi string desimal 3 angka di belakang koma (`decimal:3`). |
| 46–53 | `deleteWithFiles(): void` | Menghapus file MP3 *backing track* di `storage/app/public/` **lebih dulu** sebelum memanggil `$this->delete()`, karena `ON DELETE CASCADE` di SQL hanya menghapus baris database, bukan file fisik di disk! |
| 58–85 | `user()`, `artist()`, `categories()`, `sections()` | Mendefinisikan relasi Eloquent sehingga controller bisa memanggil `$lagu->sections` atau `$lagu->categories()->sync(...)`. |

### B. `app/Models/Chord.php` (Baris 47–103 — Accessor URL & Perlindungan Hapus)

```php
    public function getAudioUrlAttribute(): ?string
    {
        if (!$this->file_path) {
            return null;
        }

        $namaDiskTts = config('tts.disk', 'public');
        $diskTts = Storage::disk($namaDiskTts);

        if ($diskTts->exists($this->file_path)) {
            return $diskTts->url($this->file_path);
        }

        return null;
    }
```

- **Penjelasan `getAudioUrlAttribute()` (L47–61):** Ini adalah *Accessor* Eloquent. Saat kamu memanggil `$chord->audio_url`, Laravel otomatis mengecek apakah `file_path` terisi **DAN** file fisiknya benar-benar ada di disk `public`. Jika file fisiknya terhapus dari disk meski DB terisi, accessor ini mengembalikan `null` sehingga Player tahu audio belum siap!
- **`deleteWithFiles()` di `Chord.php` (L86–103):** Selaras dengan constraint migrasi `chord_placements` (`restrictOnDelete`), aplikasi melindungi data lagu dengan melempar `DomainException` di baris 89 (`if ($this->placements()->exists())`) agar chord yang sedang dipakai pada lagu tidak terhapus oleh admin.

---

## 5. Contoh Data Representatif (Disanitasi)

```text
users:            id=2, username="budi", role="user", song_limit=5
artists:          id=1, name="Andra and the Backbone"
songs:            id=1, user_id=1, title="Sempurna", artist_id=1, default_key="C", bpm=80, time_signature=4/4, visibility="public"
song_sections:    id=1, song_id=1, name="Verse 1", sequence=1
lyric_lines:      id=1, song_section_id=1, line_number=1, content="Kau begitu sempurna"
chords:           id=2, name="Am", pronunciation="A minor", file_path="chords/audio/am.mp3"
chord_placements: id=1, lyric_line_id=1, chord_id=2, position=4, start_beat=5
chord_diagrams:   id=2, chord_id=2, file_path="diagrams/No_Image_Available.jpg"
```

---

## 6. Perbedaan Penting: Skema vs Aplikasi pada `chord_placements` & `artists`

1. **`songs.title` (120 karakter):** Di migrasi batasnya `120`. Sebelum audit, `SongController::store()` mengizinkan `max:255` sehingga judul 121–255 karakter dapat memicu SQL error `Data too long` di MySQL. Masalah ini sudah diperbaiki menjadi `max:120`.
2. **`chord_placements` tidak memakai unique index DB untuk `(lyric_line_id, position)` maupun `(song, start_beat)`:** Karena `start_beat` melekat ke lagu (melintasi banyak `lyric_line_id`), keunikan dijaga secara atomik di aplikasi lewat `DB::transaction` + `Song::lockForUpdate()` pada `ChordPlacementController`.
3. **Model tanpa timestamps (`$timestamps = false`):** Selain `User` dan `Song`, ketujuh model lain (`Artist`, `Category`, `Chord`, `ChordDiagram`, `ChordPlacement`, `LyricLine`, `SongSection`) menonaktifkan `created_at`/`updated_at`.

---

## 7. Error & Debugging Database

| Gejala | Penyebab | Cara Memeriksa & Memperbaiki |
|---|---|---|
| `SQLSTATE[HY000] [2002] No connection could be made` | MySQL di XAMPP belum dijalankan atau salah port `.env` | Nyalakan MySQL di XAMPP dan cek `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=chordcue`. |
| `Unknown column 'updated_at' in 'field list'` saat menambah model baru | Lupa menambahkan `public $timestamps = false;` pada model yang tabelnya tidak punya timestamps | Periksa properti `$timestamps` pada model terkait di `app/Models/`. |
| Penghapusan chord gagal dengan pesan error | Chord masih direferensikan di `chord_placements` | Periksa `Chord::deleteWithFiles()` baris 88–90; lepas dulu placement yang memakai chord tersebut atau biarkan tetap terlindungi. |

---

## 8. Latihan Praktik & Kuis

### Latihan
1. **Dasar:** Buka `app/Models/User.php` baris 60–67 dan jelaskan alur `deleteWithSongs()`.
2. **Menengah:** Buka `app/Models/ChordDiagram.php` baris 40–51 dan temukan mengapa file `diagrams/No_Image_Available.jpg` tidak pernah ikut dihapus saat diagram dihapus.
3. **Lanjut:** Telusuri dari `Song` → `sections` → `lines` → `placements` → `chord` menggunakan relasi Eloquent yang ada.

### Kuis
1. Apa yang terjadi di database jika sebuah `Song` dihapus langsung tanpa `deleteWithFiles()`, dan apa efek sampingnya pada disk?
2. Mengapa tabel `chord_placements` menjadikan kolom `position` dan `start_beat` sama-sama `nullable`?

#### Kunci Jawaban
1. Di database semua `song_sections`, `lyric_lines`, `chord_placements`, dan `category_song` terkait ikut terhapus otomatis oleh `cascadeOnDelete()`, tetapi file MP3 di `storage/app/public/backing-tracks/` tertinggal di disk.
2. Karena **Simple Editor** hanya mengisi `position` (`start_beat` boleh `NULL`), dan di **Beat Editor** sebuah chord dapat dilepas beat-nya (`start_beat = NULL`) sementara `position`-nya tetap tersimpan (begitu pula sebaliknya).

---

## Rangkuman & Checklist

- ChordCue memiliki 10 tabel inti yang dinormalisasi dari `users` hingga `chord_placements` dan `chord_diagrams` (`id`, `chord_id`, `file_path`).
- Pembersihan file di storage ditangani oleh method eksplisit (`deleteWithFiles`, `deleteWithSongs`), bukan Observer tersembunyi.
- **Lanjut ke:** [06 — Alur Kerja Aplikasi](06-alur-kerja-aplikasi.md).

- [ ] Saya dapat menggambar dan menjelaskan relasi antar 10 tabel ChordCue.
- [ ] Saya mengerti arti `$fillable`, `casts()`, `$timestamps = false`, dan `getAudioUrlAttribute()`.
- [ ] Saya memahami mengapa `position` dan `start_beat` bisa bernilai `NULL` secara terpisah.
