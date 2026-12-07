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

Panel admin adalah ruang kontrol pengelola sistem. Seluruh rute berada di dalam grup `Route::prefix('admin')->name('admin.')->middleware('admin')` pada `routes/web.php` baris 149–202.

| Fitur Admin | Route | Penangan | Blade View | Paginasi |
|---|---|---|---|---|
| **Kelola User** | `GET /admin/users`<br>`PATCH/DELETE /admin/users/{pengguna}` | `UserController` (`index`, `update`, `destroy`) | `resources/views/admin/users/index.blade.php` | 7/halaman |
| **Kelola Lagu** | `GET /admin/songs` | Closure di `routes/web.php` L156–189 *(hapus via `SongController::destroy`)* | `resources/views/admin/songs/index.blade.php` | 7/halaman |
| **Kelola Kategori** | `GET/POST /admin/categories`<br>`PUT/DELETE /admin/categories/{kategori}` | `CategoryController` (`index`, `store`, `update`, `destroy`) | `resources/views/admin/categories/index.blade.php` | 10/halaman |
| **Kelola Artis** | `GET/POST /admin/artists`<br>`PUT/DELETE /admin/artists/{artis}` | `ArtistController` (`index`, `store`, `update`, `destroy`) | `resources/views/admin/artists/index.blade.php` | 10/halaman |

---

## 2. Bedah Kode Line-by-Line Aturan Keamanan Penghapusan

### A. User: Ubah Role/Kuota & Cegah Admin Hapus/Turunkan Diri Sendiri (`app/Http/Controllers/UserController.php` L54–98)

```php
    public function update(Request $request, User $pengguna)
    {
        // 1. Otorisasi & Validasi Input (Otorisasi ditangani oleh middleware 'admin')
        $inputTervalidasi = $request->validate([
            'role'       => ['required', 'string', 'in:user,admin'],
            'song_limit' => ['required', 'integer', 'min:0', 'max:255'],
        ], [
            'role.required'      => 'Role pengguna wajib dipilih.',
            'role.in'            => 'Role pengguna hanya boleh bernilai Member (user) atau Admin (admin).',
            'song_limit.required'=> 'Kuota lagu wajib diisi.',
            'song_limit.integer' => 'Kuota lagu harus berupa angka bulat.',
            'song_limit.min'     => 'Kuota lagu minimal 0.',
            'song_limit.max'     => 'Kuota lagu maksimal 255.',
        ]);

        if ($pengguna->id === auth()->id() && $inputTervalidasi['role'] !== $pengguna->role) {
            return back()->with('error', 'Anda tidak dapat mengubah role akun Anda sendiri.');
        }

        // 2. Query Database
        $pengguna->update([
            'role'       => $inputTervalidasi['role'],
            'song_limit' => (int) $inputTervalidasi['song_limit'],
        ]);

        // 3. Response / Redirect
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

- **Penjelasan:** Baris 69 melindungi admin agar tidak menurunkan role akunnya sendiri saat memperbarui role/`song_limit` (`PATCH /admin/users/{pengguna}`), baris 91 melindungi admin agar tidak menghapus akunnya sendiri, dan baris 95 memanggil `deleteWithSongs()` agar seluruh file *backing track* milik user tersebut ikut bersih dari storage.

### B. Artis vs Kategori: Dua Strategi Penghapusan yang Berbeda

1. **`ArtistController::destroy()` (`app/Http/Controllers/ArtistController.php` L122–139) — Menolak jika masih dipakai:**
   ```php
   $jumlahLagu = $artis->songs()->count();
   if ($jumlahLagu > 0) {
       return redirect()
           ->route('admin.artists.index')
           ->with('error', "Artis \"{$artis->name}\" tidak dapat dihapus karena masih digunakan pada {$jumlahLagu} lagu.");
   }

   $namaArtis = $artis->name;
   $artis->delete();
   ```
   Selaras dengan constraint database `songs.artist_id` (`NULL, ON DELETE RESTRICT, ON UPDATE CASCADE`), controller menolak penghapusan artis yang masih dipakai oleh lagu agar data katalog tidak kehilangan relasi artisnya.

2. **`CategoryController::destroy()` (`app/Http/Controllers/CategoryController.php` L173–192) — Melepas relasi pivot lalu menghapus kategori:**
   ```php
   $kategori->songs()->detach();
   $kategori->delete();
   ```
   Kategori bersifat opsional (tag). Saat kategori dihapus, `$kategori->songs()->detach()` menghapus entri di tabel pivot `category_song` tanpa menghapus lagunya, lalu kategori tersebut dihapus dan admin diarahkan kembali ke tab tipe (`genre`, `mood`, atau `location`) sebelumnya.

---

## 3. Pengujian & Latihan

- **Pengujian Feature:** `tests/Feature/AdminManagementTest.php`, `tests/Feature/AdminArtistManagementTest.php`, `tests/Feature/AdminCategoryManagementTest.php`, `tests/Feature/SongManagementTest.php`.
- **Latihan:**
  1. Buka `routes/web.php` L156–189 dan identifikasi 3 angka statistik (`$totalLagu`, `$jumlahLaguPublik`, `$jumlahLaguPrivat`) yang dihitung untuk kartu statistik halaman Admin Kelola Lagu.
  2. Buka `resources/views/admin/categories/index.blade.php` dan amati bagaimana Alpine `x-data` menangani modal Tambah, Edit, dan Hapus dalam satu halaman bertab.

### Kuis
1. Apa perbedaan efek menghapus `Artist` vs menghapus `Category` terhadap data lagu?
2. Mengapa route `GET /admin/users?role=member` tetap menampilkan akun dengan `role = 'user'`? (Cek `UserController.php` L31–39!)

#### Kunci Jawaban
1. Penghapusan `Artist` **ditolak** jika masih ada lagu yang merujuknya; penghapusan `Category` **diizinkan** dan hanya memutus hubungan di `category_song` (`detach()`) tanpa menghapus lagunya.
2. Karena `UserController::index()` memetakan nilai filter `'member'` ke `'user'` sebelum query `->where('role', $filterPeran)`.

---

## Rangkuman & Checklist

- Panel admin menjaga konsistensi data: admin tidak bisa menghapus dirinya sendiri, artis yang masih dipakai tidak bisa dihapus, dan kategori dilepas lewat `detach()` sebelum dihapus.
- **Langkah berikutnya:** Kembali ke [09 — Audit Fitur Aplikasi](../09-audit-fitur-aplikasi.md) atau lanjut ke [10 — Integrasi Library](../10-integrasi-library.md).

- [ ] Saya mengerti rute dan controller untuk keempat halaman admin (`/admin/users`, `/admin/songs`, `/admin/artists`, `/admin/categories`).
- [ ] Saya dapat menjelaskan aturan penghapusan di `UserController`, `ArtistController`, dan `CategoryController`.
