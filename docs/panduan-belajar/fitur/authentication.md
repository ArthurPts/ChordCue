# Fitur 1 — Autentikasi, Hak Akses & Profil Pengguna

## Tujuan Pembelajaran

Setelah mempelajari modul ini, kamu mampu:

- Menelusuri alur Registrasi, Login, Logout, Ubah Profil, Ubah Sandi, dan Hapus Akun dari formulir Blade hingga database `users` dan `sessions`.
- Menjelaskan penyesuaian khusus ChordCue pada Laravel Breeze (`username`, `song_limit`, login dengan `email`, dan tidak aktifnya kewajiban verifikasi email).
- Memahami bagaimana `LoginRequest` mencegah *brute-force* dengan *rate limiter* dan bagaimana penghapusan akun ikut membersihkan lagu beserta file *backing track*.

## Prasyarat

- Memahami HTTP, Controller, dan database (`users`, `sessions`) pada [Bab 05](../05-database-dan-relasi.md) dan [Bab 07](../07-backend-dan-routing.md).

---

## 1. Pengenalan Konsep & Gambaran *End-to-End*

> **Analogi Kartu Anggota Studio:**
> Pengunjung tanpa kartu anggota (**Guest**) boleh masuk ke ruang dengar publik, tetapi tidak bisa memesan ruang rekaman pribadi. Saat mendaftar (**Register**), petugas mencatat `username`, `email`, kata sandi ter-hash **Bcrypt**, memberi status `'user'`, dan memberi jatah awal 5 lagu (`song_limit = 5`). Ketika **Login**, server memberi gelang pengenal sementara (**Session Cookie**) yang disimpan di tabel `sessions` agar kamu tidak perlu mengetik ulang password setiap membuka halaman baru.

### Alur *End-to-End* Singkat
1. **Tujuan fitur:** Membedakan identitas Guest, User, dan Admin serta mengelola siklus akun.
2. **Interaksi Blade:** `resources/views/auth/login.blade.php`, `register.blade.php`, `profile/edit.blade.php` (+ 3 partial).
3. **Route:** `routes/auth.php` (Breeze) dan `routes/web.php` baris 86–88 (`profile.*`).
4. **Middleware:** `guest` untuk halaman login/register; `auth` untuk profil dan logout; `admin` untuk halaman administrasi.
5. **Database:** Tabel `users`, `sessions`, dan `password_reset_tokens`.

---

## 2. Peta Lokasi File Aktual

| Path File | Peran |
|---|---|
| `routes/auth.php` | Seluruh route auth Breeze (L14–59) |
| `routes/web.php` | Route `/profile` (L86–88) dan `/dashboard` redirect ke `home` (L66–68) |
| `app/Http/Controllers/Auth/RegisteredUserController.php` | Form register (`create`) dan penyimpanan user baru (`store`) |
| `app/Http/Requests/Auth/LoginRequest.php` | Validasi email/password, *rate limiter* 5 percobaan, dan `Auth::attempt` |
| `app/Http/Controllers/Auth/AuthenticatedSessionController.php` | Render login, proses masuk (regenerate session), dan logout |
| `app/Http/Controllers/ProfileController.php` | Edit profil, update (`ProfileUpdateRequest`), dan hapus akun sendiri |
| `app/Http/Requests/ProfileUpdateRequest.php` | Validasi `username` (`alpha_dash`, unik) dan `email` (`lowercase`, unik) |
| `app/Models/User.php` | `$fillable`, `casts()` (`password => 'hashed'`), `deleteWithSongs()` (L60–67) |
| `resources/views/auth/*.blade.php` & `resources/views/profile/*.blade.php` | Antarmuka formulir & modal konfirmasi hapus akun |

---

## 3. Diagram Alur Login & Proteksi Brute-Force

```mermaid
flowchart TD
    A["User kirim form POST /login (email, password, remember)"] --> B["LoginRequest::rules() validasi format"]
    B --> C["LoginRequest::ensureIsNotRateLimited()"]
    C -->|">= 5 gagal"| D["Event Lockout + error throttle (tunggu X detik)"]
    C -->|"< 5 gagal"| E["Auth::attempt(email, password, remember)"]
    E -->|"Salah"| F["RateLimiter::hit() + kembali dengan error auth.failed"]
    E -->|"Benar"| G["RateLimiter::clear() + session()->regenerate()"]
    G --> H["Redirect ke halaman tujuan / home (/)"]
```

---

## 4. Bedah Kode Line-by-Line

### A. Registrasi dengan `username` & `song_limit` (`RegisteredUserController.php` L34–58)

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

| Baris | Penjelasan |
|---|---|
| 38 | `username` menggantikan kolom `name` bawaan Laravel Breeze: wajib unik, maksimal 120 karakter, dan hanya boleh huruf, angka, `-`, serta `_` (`alpha_dash`). |
| 39 | `lowercase` memastikan email otomatis dicek/disimpan dalam huruf kecil; unik di tabel `users`. |
| 40 | `'confirmed'` menuntut input form bernama `password_confirmation` cocok dengan `password`. |
| 44–50 | Membuat akun baru di MySQL dengan sandi di-hash (`Hash::make`, Bcrypt 12 rounds sesuai `.env` `BCRYPT_ROUNDS=12`), `role = 'user'`, dan kuota awal `5`. *(Catatan: kolom `email_verified_at` tidak ada di migrasi `users`.)* |
| 54 | Langsung meloginkan user baru ke session tanpa perlu mengetik ulang di halaman login. |

### B. Login & Rate Limiter (`LoginRequest.php` L41–54)

```php
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }
```

- **Penjelasan:** Baris 45 mencoba mencocokkan `email` + hash `password` di tabel `users`, serta mengaktifkan cookie `remember_token` bila `$this->boolean('remember')` dicentang. Jika gagal 5 kali berturut-turut untuk pasangan `email + IP` (`throttleKey()`, L82–85), `ensureIsNotRateLimited()` (L61–77) memblokir sementara dan memicu event `Lockout`.

### C. Hapus Akun Beserta File Lagu (`ProfileController.php` L57–76 & `User.php` L60–67)

```php
// ProfileController.php L60-72:
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $penggunaAktif = $request->user();

        Auth::logout();

        $penggunaAktif->deleteWithSongs();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

// User.php L60-67:
    public function deleteWithSongs(): void
    {
        foreach ($this->songs as $itemLagu) {
            $itemLagu->deleteWithFiles();
        }

        $this->delete();
    }
```

- **Mengapa urutannya `Auth::logout()` dulu lalu `deleteWithSongs()` lalu `invalidate()`?**
  User wajib memasukkan kata sandi saat ini (`current_password` rule) di modal `delete-user-form.blade.php` sebelum akun dihapus. Setelah lolos, user dikeluarkan dari sesi, lalu setiap lagu miliknya dihapus file *backing track*-nya lewat `$itemLagu->deleteWithFiles()` sebelum baris user dihapus dari DB. Terakhir sesi lama dihancurkan (`invalidate`) dan CSRF token di-regenerate agar cookie lama tidak bisa dipakai lagi.

---

## 5. Catatan Perbedaan dengan Spesifikasi (Verifikasi Email)

- Di `routes/auth.php` (baris 39–48), route `/verify-email` bawaan Breeze memang tersedia, tetapi di `app/Models/User.php` class `User` **tidak mengimplementasikan** `MustVerifyEmail`, tabel `users` **tidak memiliki kolom `email_verified_at`**, dan route aplikasi di `routes/web.php` tidak memakai middleware `verified`. Artinya pendaftaran langsung aktif tanpa verifikasi email (ditandai sebagai *DEVIATION* di [17 — Perbandingan Spesifikasi](../17-perbandingan-spesifikasi.md)).

---

## 6. Simulasi, Debugging & Pengujian

- **Pengujian Otomatis:** Ada 6 file test di `tests/Feature/Auth/` (`AuthenticationTest.php`, `RegistrationTest.php`, `PasswordResetTest.php`, `PasswordConfirmationTest.php`, `PasswordUpdateTest.php`, `EmailVerificationTest.php` — 1 test verifikasi email di-skip sesuai cakupan proyek) dan `tests/Feature/ProfileTest.php`.
- **Debugging umum:**
  - *Gagal login saat test padahal password `"password"` benar:* Cek apakah `UserSeeder` sudah dijalankan atau pastikan form mengirim field `email`, **bukan** `username`.
  - *Error `419 Page Expired` setelah idle lama saat submit form:* Session di tabel `sessions` kedaluwarsa (`SESSION_LIFETIME=120` menit); muat ulang halaman agar mendapat token CSRF baru.

---

## 7. Latihan & Kuis

### Latihan
1. **Dasar:** Buka `resources/views/auth/register.blade.php` dan cek input apa saja yang wajib diisi.
2. **Menengah:** Buka `app/Http/Controllers/Auth/AuthenticatedSessionController.php` L31–40 dan jelaskan mengapa `$request->session()->regenerate()` dipanggil setelah login berhasil.

### Kuis
1. Bisakah user login di ChordCue menggunakan `username` alih-alih `email`? Jelaskan dari kode `LoginRequest.php`.
2. Mengapa `ProfileController::destroy()` memanggil `$penggunaAktif->deleteWithSongs()` dan bukan `$penggunaAktif->delete()`?

#### Kunci Jawaban
1. **Tidak bisa.** `LoginRequest::rules()` (L31) mewajibkan format `email`, dan `Auth::attempt($this->only('email', 'password'))` (L45) hanya mencocokkan kolom `email` dan `password`.
2. Karena `$penggunaAktif->delete()` hanya memicu `cascadeOnDelete()` di SQL tanpa menghapus berkas fisik *backing track* MP3 milik lagu-lagu user tersebut di `storage/app/public/`.

---

## Rangkuman & Checklist

- Laravel Breeze di ChordCue disesuaikan menggunakan `username`, login via `email`, `song_limit` bawaan `5`, dan tanpa kewajiban `email_verified_at`.
- Penghapusan akun dilindungi konfirmasi sandi terkini dan membersihkan seluruh file lagu melalui `User::deleteWithSongs()`.

- [ ] Saya dapat menjelaskan perbedaan fungsi tabel `users`, `sessions`, dan `password_reset_tokens`.
- [ ] Saya memahami cara kerja `RateLimiter` di `LoginRequest`.
- [ ] Saya dapat menelusuri penghapusan akun dari modal Blade sampai `deleteWithSongs()`.
