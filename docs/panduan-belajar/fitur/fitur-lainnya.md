# Fitur 8 — Fitur Lainnya (Panel Administrasi: User, Lagu, Artis, Kategori)

## Tujuan Pembelajaran

Setelah mempelajari modul ini, kamu mampu:

- Menjelaskan peran seluruh halaman panel admin di bawah prefix `/admin/*` yang dijaga oleh middleware `EnsureUserIsAdmin`.
- Menelusuri manajemen **User** (`UserController`), **Lagu** (`/admin/songs`), **Artis** (`ArtistController`), dan **Kategori 3-Tab** (`CategoryController`) hingga integrasinya ke database.
- Memahami aturan keamanan proteksi data saat penghapusan (larangan menghapus akun admin sendiri, larangan menghapus artis yang masih punya lagu, dan `detach()` kategori tanpa menghapus lagu).

## Prasyarat

- Memahami Middleware & Role ([Bab 07](../07-backend-dan-routing.md)) serta Model Eloquent ([Bab 05](../05-database-dan-relasi.md)).

---

## 1. Pengenalan Konsep & Peta Lokasi File

Panel admin adalah ruang kontrol pengelola sistem. Seluruh rute berada di dalam grup `Route::prefix('admin')->name('admin.')->middleware('admin')` pada `routes/web.php` baris 149–201.

| Fitur Admin | Route | Penangan | Blade View | Paginasi |
|---|---|---|---|---|
| **Kelola User** | `GET /admin/users`<br>`DELETE /admin/users/{user}` | `UserController` (`index`, `destroy`) | `resources/views/admin/users/index.blade.php` | 7/halaman |
| **Kelola Lagu** | `GET /admin/songs` | Closure di `routes/web.php` L155–188 *(hapus via `SongController::destroy`)* | `resources/views/admin/songs/index.blade.php` | 7/halaman |
| **Kelola Kategori** | `GET/POST /admin/categories`<br>`PUT/DELETE /admin/categories/{category}` | `CategoryController` (`index`, `store`, `update`, `destroy`) | `resources/views/admin/categories/index.blade.php` | 7/halaman |
| **Kelola Artis** | `GET/POST /admin/artists`<br>`PUT/DELETE /admin/artists/{artist}` | `ArtistController` (`index`, `store`, `update`, `destroy`) | `resources/views/admin/artists/index.blade.php` | 10/halaman |

---

## 2. Bedah Kode Line-by-Line Aturan Keamanan Penghapusan

### A. User: Cegah Admin Hapus Diri Sendiri (`UserController.php` L52–61)

```php
    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Tidak dapat menghapus akun sendiri.');
        }

        $user->deleteWithSongs();

        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil dihapus.');
    }
```

- **Penjelasan:** Baris 54 melindungi admin agar tidak secara tidak sengaja menghapus akunnya sendiri yang sedang login, dan baris 58 memanggil `deleteWithSongs()` agar seluruh file *backing track* milik user tersebut ikut bersih dari storage. *(Catatan: pada `UserController.php` saat ini hanya terdapat `index` dan `destroy`; belum ada endpoint UI untuk mengubah `role` atau `song_limit` dari tabel admin.)*

### B. Artis vs Kategori: Dua Strategi Penghapusan yang Berbeda

1. **`ArtistController::destroy()` (`app/Http/Controllers/ArtistController.php` L122–139) — Menolak jika masih dipakai:**
   ```php
   if ($artist->songs()->count() > 0) {
       return back()->with('error', 'Artis tidak dapat dihapus karena masih memiliki lagu terkait.');
   }
   $artist->delete();
   ```
   Meskipun di migrasi `songs.artist_id` menggunakan `nullOnDelete()`, controller sengaja menolak penghapusan artis yang masih punya lagu agar data katalog tidak mendadak kehilangan keterangan artis secara massal.

2. **`CategoryController::destroy()` (`app/Http/Controllers/CategoryController.php` L173–192) — Melepas relasi pivot lalu menghapus kategori:**
   ```php
   $category->songs()->detach();
   $category->delete();
   ```
   Kategori bersifat opsional (tag). Saat kategori dihapus, `$category->songs()->detach()` menghapus entri di tabel pivot `category_song` tanpa menghapus lagunya, lalu kategori tersebut dihapus dan admin diarahkan kembali ke tab tipe (`genre`, `mood`, atau `location`) sebelumnya.

---

## 3. Pengujian & Latihan

- **Pengujian Feature:** `tests/Feature/AdminUserManagementTest.php` (tercakup di navigasi & manajemen user), `tests/Feature/AdminArtistManagementTest.php`, `tests/Feature/AdminCategoryManagementTest.php`, `tests/Feature/SongManagementTest.php`.
- **Latihan:**
  1. Buka `routes/web.php` L155–188 dan identifikasi 3 angka statistik (`$totalSongs`, `$publicSongsCount`, `$privateSongsCount`) yang dihitung untuk kartu statistik halaman Admin Kelola Lagu.
  2. Buka `resources/views/admin/categories/index.blade.php` dan amati bagaimana Alpine `x-data` menangani modal Tambah, Edit, dan Hapus dalam satu halaman bertab.

### Kuis
1. Apa perbedaan efek menghapus `Artist` vs menghapus `Category` terhadap data lagu?
2. Mengapa route `GET /admin/users?role=member` tetap menampilkan akun dengan `role = 'user'`? (Cek `UserController.php` L29–34!)

#### Kunci Jawaban
1. Penghapusan `Artist` **ditolak** jika masih ada lagu yang merujuknya; penghapusan `Category` **diizinkan** dan hanya memutus hubungan di `category_song` (`detach()`) tanpa menghapus lagunya.
2. Karena `UserController::index()` memetakan nilai filter `'member'` ke `'user'` sebelum query `->where('role', $roleFilter)`.

---

## Rangkuman & Checklist

- Panel admin menjaga konsistensi data: admin tidak bisa menghapus dirinya sendiri, artis yang masih dipakai tidak bisa dihapus, dan kategori dilepas lewat `detach()` sebelum dihapus.
- **Langkah berikutnya:** Kembali ke [09 — Audit Fitur Aplikasi](../09-audit-fitur-aplikasi.md) atau lanjut ke [10 — Integrasi Library](../10-integrasi-library.md).

- [ ] Saya mengerti rute dan controller untuk keempat halaman admin (`/admin/users`, `/admin/songs`, `/admin/artists`, `/admin/categories`).
- [ ] Saya dapat menjelaskan aturan penghapusan di `UserController`, `ArtistController`, dan `CategoryController`.
