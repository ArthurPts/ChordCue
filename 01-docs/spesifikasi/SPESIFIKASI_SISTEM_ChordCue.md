# Spesifikasi Sistem — ChordCue
### Aplikasi Web Chord Sheet Interaktif untuk Latihan Iringan Gitar

Dokumen ini adalah acuan tunggal spesifikasi sistem ChordCue: apa yang dibuat, bagaimana aturannya, dan bagaimana datanya disusun. Jika ada bagian yang ambigu saat implementasi, konfirmasi dulu ke product owner sebelum berasumsi.

---

## Daftar Isi

1. [Ringkasan Produk](#1-ringkasan-produk)
2. [Cakupan Sistem](#2-cakupan-sistem)
3. [Stack Teknologi & Konfigurasi](#3-stack-teknologi--konfigurasi)
4. [Aktor & Hak Akses](#4-aktor--hak-akses)
5. [Fitur Sistem](#5-fitur-sistem)
6. [Model Data](#6-model-data)
7. [Aturan & Algoritma Inti](#7-aturan--algoritma-inti)
8. [Alur Pengguna](#8-alur-pengguna)
9. [Halaman & Endpoint](#9-halaman--endpoint)
10. [Kebutuhan Non-Fungsional](#10-kebutuhan-non-fungsional)
11. [Glosarium](#11-glosarium)

---

## 1. Ringkasan Produk

### 1.1 Tujuan

ChordCue membantu **gitaris yang sudah bisa membaca chord** mengiringi lagu dengan lebih tepat, khususnya agar **perpindahan chord jatuh tepat pada tempo**. Saat sesi latihan, sistem memutar metronom, aba-aba suara chord, dan (opsional) backing track secara bersamaan, sambil menyorot chord yang sedang berjalan pada chord sheet.

### 1.2 Gagasan Inti

1. **Chord sheet dengan dua dimensi posisi.** Setiap chord punya posisi terhadap *huruf* pada lirik (untuk dibaca) dan posisi terhadap *beat* (untuk dimainkan). Keduanya diatur di dua editor terpisah dan tidak saling mengubah.
2. **Aba-aba suara chord.** Nama chord diucapkan (TTS) sehingga selesai tepat sebelum beat pergantian chord, memberi gitaris waktu bersiap pindah chord.
3. **Sesi latihan terkontrol.** Pengguna dapat mengubah tempo, men-transpose, dan me-mute metronom, suara chord, atau backing track secara terpisah.

---

## 2. Cakupan Sistem

### 2.1 Dalam Cakupan

- Registrasi, login, logout, dan tiga peran akses: Guest, User, Admin.
- Katalog dan pencarian lagu publik, dengan filter kategori per tipe (mood, lokasi, genre).
- Pembuatan dan pengeditan lagu (metadata, section, baris lirik) dengan kuota per user.
- Editor Simple (posisi chord terhadap huruf) dan Editor Beat (posisi chord terhadap beat).
- Upload backing track beserta offset-nya.
- Player latihan: metronom, count-in, suara chord, backing track, mute per track, tempo sesi, transpose sesi.
- Pembuatan audio chord otomatis (TTS) dan pembentukan pengucapan chord otomatis.
- Gambar diagram untuk tiap chord (opsional, 1 gambar per chord melalui modal Kelola Chord), ditampilkan di halaman Pustaka Chord beserta pencarian nama chord.
- Panel admin: kelola lagu, user, chord (termasuk diagram), artis, dan kategori.

### 2.2 Di Luar Cakupan

- Duplikasi lagu otomatis. User yang ingin memiliki versi sendiri dari lagu publik membuatnya manual (lirik, chord, dan beat diisi sendiri).
- Lompat manual ke bagian tertentu saat lagu diputar.
- Penambahan chord oleh user (hanya admin).
- Verifikasi email saat registrasi.
- Lebih dari satu voice TTS.
- Mengubah tempo atau transpose saat lagu sedang berjalan.
- Mengubah kecepatan backing track.
- Pengubahan aturan pengucapan lewat antarmuka (aturan berada di file konfigurasi, lihat §7.6).

---

## 3. Stack Teknologi & Konfigurasi

### 3.1 Stack

| Komponen | Pilihan |
|---|---|
| Framework backend | Laravel 12 |
| Database | MySQL |
| Starter kit | Laravel Breeze, stack **Blade with Alpine** |
| Autentikasi | Session (bawaan Breeze); login dengan email dan password |
| Frontend | Blade + Alpine.js + Tailwind CSS v3 untuk antarmuka; modul Vanilla JS untuk mesin audio (`MesinAudio`) dan gulir otomatis (`PengendaliGulirOtomatis`), dibundel dengan Vite |
| Mesin audio | Web Audio API (`AudioContext`) |
| Text-to-Speech | Pustaka PHP native `afaya/edge-tts` (`andresayac/edge-tts-php`, driver bawaan `php`) di dalam Laravel Queue job `GenerateChordAudio`, dengan fallback opsional CLI Python (`TTS_DRIVER=python`) |
| Antrian | Laravel Queue, driver `database` (bawaan Laravel 12) |
| Penyimpanan file | Laravel Filesystem; disk dapat dikonfigurasi (disk lokal atau object storage), tidak terikat satu lokasi |
| Pengujian | Pest |

### 3.2 Prasyarat Lingkungan Hosting

Penyedia hosting belum ditentukan, sehingga sistem tidak mengikat diri pada satu lingkungan. Lingkungan yang dipilih harus menyediakan:

- **PHP 8.2+ dan MySQL** (kebutuhan Laravel 12), serta kemampuan membangun aset Vite saat deploy.
- **Penyimpanan file yang persisten.** Backing track, audio chord, dan gambar diagram disimpan lewat Laravel Filesystem, dan database hanya menyimpan path relatif, sehingga disk dapat berpindah (disk lokal ↔ object storage) tanpa mengubah data. Hosting dengan disk sementara (ephemeral) wajib memakai object storage.
- **Pemrosesan antrian.** Berupa worker yang berjalan terus (`queue:work`) atau, untuk hosting tanpa proses permanen, `queue:work --stop-when-empty` yang dipicu tiap menit oleh scheduler/cron.
- **Ekstensi PHP `json` & `openssl` serta akses internet keluar** untuk menjalankan pustaka PHP native `afaya/edge-tts` (`TTS_DRIVER=php`, bawaan — tidak memerlukan Python). Python 3 + `edge-tts` hanya diperlukan jika secara eksplisit memilih mode fallback `TTS_DRIVER=python`.

### 3.3 Konfigurasi Aplikasi

Pengaturan aplikasi berada di `config/chordcue.php` dan pengaturan TTS berada di `config/tts.php`, dengan nilai bawaan tertulis langsung serta dapat disesuaikan melalui variabel lingkungan `.env` (`CHORDCUE_*` dan `TTS_*`).

| Kunci config | Nilai bawaan | Fungsi |
|---|---|---|
| `tts.voice` (`TTS_VOICE`) | `id-ID-ArdiNeural` | Voice default berbahasa Indonesia untuk audio chord (`edge-tts`) |
| `tts.driver` (`TTS_DRIVER`) | `php` | Driver sintesis TTS (`php` = `afaya/edge-tts` bawaan, `python` = fallback CLI) |
| `tts.tries` / `tts.timeout` / `tts.job_timeout` | `3` / `60` / `90` | Batas percobaan ulang dan batas waktu proses/job TTS (detik) |
| `chordcue.backing_track_max_mb` | `15` | Batas ukuran file backing track (MB) |
| `chordcue.chord_diagram_max_mb` | `2` | Batas ukuran satu gambar diagram chord (MB) |
| `chordcue.cue_margin_ms` | `1000` | Jeda aman (1,0 detik) antara akhir suara chord dan beat chord (lihat §7.4) |
| `chordcue.speech_silence_threshold_db` / `chord_cue_trim_ms` | `-40.0` / `0` | Ambang deteksi akhir ucapan RMS (dBFS) dan koreksi trim akhir cue (ms) |
| `chordcue.player_poll_interval_seconds` / `player_poll_timeout_seconds` | `3` / `60` | Interval dan batas tunggu polling kesiapan audio di halaman Player (detik) |

Aturan pengucapan chord berada di `config/pronunciation.php` (lihat §7.6). Pengaturan khas lingkungan (koneksi database, driver antrian, disk penyimpanan) memakai konfigurasi bawaan Laravel dan diatur per lingkungan; dokumen ini tidak mengikatnya ke satu penyedia. Kuota lagu awal untuk user baru (5) ditentukan oleh nilai bawaan kolom `users.song_limit`.

---

## 4. Aktor & Hak Akses

| Aktor | Deskripsi |
|---|---|
| **Guest** | Pengunjung yang belum login |
| **User** | Pengguna terdaftar dengan role `user` |
| **Admin** | Pengguna dengan role `admin` |

| Kemampuan | Guest | User | Admin |
|---|:-:|:-:|:-:|
| Mencari dan membuka lagu publik | Ya | Ya | Ya |
| Memakai Player (tempo sesi, transpose, mute) | Ya | Ya | Ya |
| Membuka halaman Pustaka Chord (referensi chord dan diagram) | Ya | Ya | Ya |
| Melihat lagu privat | — | Milik sendiri | Semua |
| Membuat lagu | — | Ya (dibatasi kuota) | Ya (tanpa kuota) |
| Mengedit dan menghapus lagu | — | Milik sendiri | Semua |
| Upload backing track dan atur offset | — | Milik sendiri | Semua |
| Kelola user | — | — | Ya |
| Kelola chord (termasuk diagram), artis, kategori | — | — | Ya |

Guest tidak dapat memiliki lagu pribadi. Admin dibuat lewat seeder (akun admin pertama); registrasi publik selalu menghasilkan role `user`.

---

## 5. Fitur Sistem

### 5.1 Autentikasi

- **Registrasi terbuka**: `username` (unik, `alpha_dash`, maks 120 karakter), `email` (unik), password (dengan konfirmasi). Tanpa verifikasi email. Role awal `user`, kuota awal `song_limit` = 5.
- **Login** dengan email dan password, berbasis session; **logout**.
- Fitur bawaan Breeze lainnya (profil, ganti password) dipakai apa adanya.

### 5.2 Katalog & Pencarian

- Menampilkan lagu dengan `visibility = public`.
- Pencarian kata kunci pada **judul** dan **nama artis**.
- Filter **artis** dan tiga filter kategori terpisah menurut tipe: **mood**, **lokasi**, dan **genre**. Semua filter dapat dikombinasikan.
- Urutan terbaru lebih dulu, dengan pagination (6 lagu per halaman pada katalog & My Songs; 7 baris per halaman pada Admin Kelola Lagu & Kelola User; 10 baris per halaman pada Admin Kelola Artis & Kelola Kategori).
- Kartu lagu menampilkan judul, artis (atau `"Artis Tidak Diketahui"` bila kosong), nada dasar, BPM, time signature, dan chip kategori.
- Klik kartu membuka Player.

### 5.3 Manajemen Lagu

**Metadata lagu**

| Field | Aturan |
|---|---|
| Judul | Wajib |
| Artis | Opsional (`nullable`, maks 120 karakter); teks nama artis yang otomatis dipetakan ke tabel master `artists` (`firstOrCreate`), ditampilkan sebagai `"Artis Tidak Diketahui"` di kartu lagu bila kosong |
| Kategori | Opsional, boleh lebih dari satu dari tipe apa pun (mood, lokasi, genre), dipilih dari tabel master kategori |
| Nada dasar (`default_key`) | Opsional, teks pendek (mis. `C`, `Am`, `F#m`) |
| BPM | Wajib, bilangan bulat 40–240 (bawaan form: 80) |
| Time signature | Wajib: pilih salah satu dari `4/4`, `3/4`, `2/4`, atau `6/8`. Bawaan: `4/4`. Jumlah beat per bar = **pembilang** |
| Visibilitas | `public` atau `private` (bawaan: `private`) |

**Struktur lagu**

- Lagu terdiri dari **section** (nama bebas, mis. Intro, Verse, Chorus) yang berurutan.
- Tiap section berisi **baris lirik** yang berurutan. Isi baris wajib terisi.
- Urutan global baris dalam lagu: urut `section.sequence`, lalu `line_number`.
- Menghapus section menghapus baris dan chord di dalamnya. Menghapus baris menghapus chord pada baris itu.

**Kuota**

- Kuota (`users.song_limit`) adalah batas **jumlah lagu yang dimiliki** user, publik maupun privat.
- Nilai awal 5, dapat diubah admin per user. Admin tidak dibatasi kuota.
- User hanya dapat membuat lagu baru jika jumlah lagunya masih di bawah kuota. Server menolak pembuatan lagu saat kuota penuh (dengan penguncian transaksi per user untuk mencegah *race condition*); UI menonaktifkan tombol dan menampilkan pesan.
- Menghapus lagu mengembalikan satu slot. Jika admin menurunkan kuota di bawah jumlah lagu yang sudah ada, lagu tidak dihapus; user hanya tidak bisa membuat lagu baru.

**Perubahan BPM dan time signature**

- Mengubah time signature mengubah pengelompokan bar di Editor Beat, tetapi **tidak mengubah nilai `start_beat` tersimpan**.
- Nilai `backing_track_offset` yang sudah tersimpan tetap dipertahankan saat BPM atau time signature diubah; penyelarasan count-in dengan backing track dihitung otomatis saat Play oleh `computeAnchors()` (lihat §5.5 dan §7.4).

### 5.4 Editor Chord

Satu chord yang ditempatkan pada sebuah baris disebut **placement**. Placement punya dua koordinat yang **independen**:

- **Posisi huruf (`position`)**: indeks karakter (mulai 0) pada isi baris lirik. Diatur di **Editor Simple**.
- **Beat (`start_beat`)**: nomor beat **global** dari awal lagu (beat pertama lagu = 1). Diatur di **Editor Beat**.

Mengubah satu koordinat **tidak pernah** mengubah koordinat lainnya, dan tidak ada konversi otomatis di antara keduanya.

**Status placement**

| `position` | `start_beat` | Status | Perilaku |
|---|---|---|---|
| Terisi | Terisi | **Lengkap** | Tampil di chord sheet Player dan ikut diputar |
| Terisi | Kosong | Belum punya beat | Tampil di Editor Simple; masuk daftar "belum ditempatkan" di Editor Beat; tidak diputar |
| Kosong | Terisi | Belum punya posisi huruf | Tampil di Editor Beat; masuk daftar "belum ditempatkan" di Editor Simple; tidak diputar |
| Kosong | Kosong | Belum ditempatkan | Masuk daftar "belum ditempatkan" di kedua editor |

**Editor Simple**

- Menampilkan lirik per section dan baris; chord ditempatkan di atas huruf tertentu dengan drag-and-drop dari daftar chord.
- Menjatuhkan chord dari daftar ke huruf membuat placement baru dengan `position` terisi dan `start_beat` kosong.
- Daftar "belum ditempatkan" (per baris) berisi placement yang `position`-nya kosong; menjatuhkannya ke huruf akan mengisi `position`.

**Editor Beat**

- Menampilkan grid bar dan beat **berlapis per baris lirik**, mengikuti time signature lagu (jumlah kolom beat per bar = pembilang). Cara grid dihitung ada di §7.2.
- Menjatuhkan chord dari daftar ke sel grid membuat placement baru pada baris tersebut dengan `start_beat` terisi dan `position` kosong.
- Daftar "belum ditempatkan" (per baris) berisi placement yang `start_beat`-nya kosong; menjatuhkannya ke sel grid akan mengisi `start_beat`.

**Aksi pada placement**

| Aksi | Efek |
|---|---|
| **Tempatkan** | Mengisi koordinat milik editor yang sedang dipakai |
| **Pindah** | Mengubah hanya koordinat milik editor yang sedang dipakai |
| **Lepas** | Mengosongkan koordinat milik editor yang sedang dipakai; chord kembali ke daftar "belum ditempatkan" editor itu dan koordinat editor lain tidak berubah |
| **Hapus** | Menghapus placement seutuhnya (hilang dari kedua editor) |

**Aturan tabrakan**

- Setiap **beat** hanya boleh diisi satu chord dalam satu lagu (lintas baris, karena timeline beat bersifat global).
- Setiap **posisi huruf** hanya boleh diisi satu chord dalam satu baris.
- Jika koordinat yang dituju sudah terpakai, sistem meminta konfirmasi **timpa**. Jika user setuju, placement lama **dihapus seluruhnya** dan placement baru menempati titik itu.

**Daftar chord di editor**: semua chord pada tabel `chords` (dikelola admin, termasuk chord yang dibuat otomatis oleh transpose). User hanya memilih dari daftar ini. Daftar yang sama dipakai di Editor Simple dan Editor Beat, dan **hanya menampilkan nama chord, tanpa diagram**. Diagram dapat dilihat di halaman Pustaka Chord (§5.11).

Daftar dilengkapi **kolom pencarian**: teks yang diketik dicocokkan dengan penulisan nama chord (cocok pada bagian mana pun dari nama, tidak peka huruf besar/kecil), dan daftar langsung menyempit ke chord yang cocok. Contoh: mengetik `m7` menampilkan `Am7`, `Dm7`, `F#m7`, dan seterusnya; mengetik `f#` menampilkan `F#`, `F#m`, `F#m7`.

**Perubahan lirik**: jika isi baris diubah sehingga sebuah `position` melebihi panjang baru, placement yang sudah memiliki `start_beat` otomatis di-**lepas** dari posisi hurufnya (`position = null`), sedangkan placement yang tidak memiliki `start_beat` dihapus agar tidak menjadi record yatim.

### 5.5 Backing Track & Offset

- Satu lagu boleh punya **satu** file backing track (`songs.backing_track_path`). Format: **MP3**. Ukuran maksimum 15 MB (`chordcue.backing_track_max_mb`).
- File disimpan lewat Laravel Filesystem dengan nama acak; menghapus backing track atau lagu juga menghapus filenya.
- **Offset** (`songs.backing_track_offset`, detik, desimal `0` s/d `999.999`, presisi 3 desimal) adalah waktu dari awal file hingga **beat pertama lagu**. Offset menentukan kapan metronom (count-in) dan backing track mulai berbunyi agar keduanya bertemu tepat di Beat 1 lagu.
- **Penyelarasan offset**: `hitungAnchorWaktu()` memakai `waktuLead = max(nilaiOffset, durasiCountInDetik)` sehingga baik offset `>= 1 birama` maupun offset `< 1 birama` (termasuk `0` detik) tetap tersinkronisasi tepat pada ketukan pertama lagu.

### 5.6 Player Latihan

**Kontrol**

| Kontrol | Perilaku |
|---|---|
| **Play / Stop** | Play memulai sesi dari awal; Stop menghentikan semua audio dan mengembalikan tampilan ke awal |
| **Mute metronom** | Mematikan/menyalakan suara metronom |
| **Mute audio chord** | Mematikan/menyalakan suara aba-aba chord |
| **Mute backing track** | Mematikan/menyalakan backing track. Nonaktif jika lagu tidak punya backing track atau tempo sesi ≠ BPM lagu |
| **Tempo sesi** | Input BPM 40–240 untuk sesi ini saja. Bawaan = BPM lagu. Tidak disimpan ke lagu |
| **Transpose** | Geser nada −11 sampai +11 semitone untuk sesi ini saja (lihat §5.7) |
| **Gulir Otomatis (*Auto-Scroll*)** | Menggulir lembar lirik secara monotonik mengikuti jam `MesinAudio` (`PengendaliGulirOtomatis`), preferensi tersimpan di `localStorage`, terkunci saat Play, dan berhenti otomatis saat pengguna menggulir manual |

- Mute bisa diubah kapan saja, termasuk saat lagu berjalan. Mute hanya menurunkan volume ke 0; penjadwalan audio tetap berjalan.
- **Tempo sesi dan transpose hanya bisa diubah saat lagu berhenti.** Keduanya kembali ke bawaan saat halaman dimuat ulang.
- Jika tempo sesi berbeda dari BPM lagu, **backing track otomatis di-mute** dan tombol mutenya dinonaktifkan. Ketika tempo dikembalikan ke BPM lagu, tombolnya aktif kembali dengan status sebelum tempo diubah.

**Chord sheet pada Player**

Seluruh placement yang memiliki `position` dirender secara visual di atas lirik agar pengguna tetap dapat membaca referensi chord; namun **hanya placement berstatus lengkap** (`position` dan `start_beat` terisi) yang dijadwalkan oleh `MesinAudio`, diucapkan lewat TTS, dan mengalami perubahan keadaan visual berikut:

| Keadaan | Kapan |
|---|---|
| Normal | Belum dimainkan |
| **Aktif** (disorot) | Dari beat chord itu sampai beat chord berikutnya |
| **Sudah dimainkan** (warna berubah) | Setelah beat chord itu lewat; warna dipertahankan sampai lagu selesai |

Saat lagu selesai atau Stop ditekan, semua chord kembali ke keadaan Normal.

**Kesiapan audio**

- Audio sebuah chord dianggap **siap** jika `chords.file_path` terisi dan file fisiknya ada pada disk `tts.disk` (`$chord->audio_url !== null`). Kesiapan dihitung server setiap kali data Player diminta.
- Bila ada audio yang belum siap di server (`audio_ready = false`), Player menampilkan progres dan memeriksa ulang setiap 3 detik, maksimal 60 detik.
- **Kebijakan degradasi anggun (*graceful degradation*):** Kegagalan pada audio chord TTS (baik karena *timeout* polling 60 detik maupun gagal unduh/dekode di peramban) **tidak menonaktifkan tombol Play**, melainkan hanya menonaktifkan fitur suara aba-aba chord. Demikian pula, kegagalan mengunduh atau mendekode berkas *backing track* hanya menonaktifkan fitur musik pengiring tanpa memblokir tombol Play. Dalam kondisi tersebut, **metronom, sorotan visual chord, dan gulir otomatis (*auto-scroll*) tetap dapat digunakan**. Admin dapat membuat ulang audio chord melalui pembaruan data chord atau perintah Artisan `php artisan chords:generate-audio --force`.

Mekanisme waktu (count-in, offset, penjadwalan) dijelaskan di §7.4.

### 5.7 Transpose Sesi

- Rentang −11 sampai +11 semitone, hanya berlaku di tampilan dan audio sesi Player. **Tidak mengubah data lagu.**
- Berlaku juga untuk Guest.
- Nama chord hasil transpose dihitung di server (lihat §7.5). Jika chord hasil belum ada di tabel `chords`, sistem **otomatis membuatnya**: pengucapan dibentuk oleh `PronunciationGenerator` (§7.6), `file_path` dibiarkan kosong, lalu audionya dibuat lewat antrian TTS.
- Nada dasar lagu yang ditampilkan ikut bergeser bila formatnya dapat diurai.

### 5.8 Audio Chord (TTS)

- Satu voice tetap untuk seluruh sistem (`tts.voice`). Teks yang diucapkan adalah `chords.pronunciation` (dengan lapisan opsional `tts_respelling`).
- Audio dibuat oleh job antrian (`GenerateChordAudio`) saat: admin menambah chord; admin mengubah nama/pengucapan chord; chord baru dibuat otomatis oleh transpose (atau chord yang `audio_url`-nya masih `null` saat timeline diminta); atau melalui perintah Artisan `php artisan chords:generate-audio`.
- Hasilnya berupa file MP3 yang disimpan lewat Laravel Filesystem. **`chords.file_path` diisi hanya setelah file berhasil dibuat**; `NULL` berarti audio belum tersedia. Tidak ada kolom status.
- Job dicoba hingga 3 kali. Jika tetap gagal, `file_path` tetap kosong dan kegagalan tercatat di tabel `failed_jobs` (dapat diulang via `php artisan queue:retry all` atau `php artisan chords:generate-audio`).

### 5.9 Panel Admin

| Menu | Kemampuan |
|---|---|
| **Kelola Lagu** | Lihat semua lagu (termasuk privat); ubah visibilitas; edit isi lagu (lirik, chord) lewat editor yang sama; hapus lagu |
| **Kelola User** | Lihat daftar user (username, email, role, kuota, jumlah lagu); ubah role; atur kuota per user; hapus user (seluruh lagunya ikut terhapus). Admin tidak dapat menghapus atau menurunkan role akunnya sendiri |
| **Kelola Chord** | Melalui modal pada `/chords`: tambah chord (nama unik + pengucapan huruf/angka/spasi wajib); ubah nama/pengucapan (audio dibuat ulang); unggah/ganti diagram (§5.10); hapus chord. Chord yang masih dipakai placement tidak dapat dihapus |
| **Kelola Artis** | Tambah, ubah, hapus artis. Nama artis unik. Artis yang masih dipakai lagu tidak dapat dihapus |
| **Kelola Kategori** | Tambah, ubah, hapus kategori (nama unik + tipe: mood, lokasi, atau genre). Menghapus kategori melepasnya dari lagu-lagu terkait |

### 5.10 Diagram Chord

- Skema tabel `chord_diagrams` mendukung relasi satu-ke-banyak; pada antarmuka modal `/chords` saat ini admin mengunggah/mengganti **satu gambar diagram** per chord (menggantikan diagram lama dalam transaksi aman).
- Hanya format PNG dan JPG/JPEG (SVG/WEBP tidak diterima); MIME type dan ukuran (maks `chordcue.chord_diagram_max_mb`) divalidasi di server; nama file diacak; disimpan lewat Laravel Filesystem.
- Menghapus chord menghapus seluruh diagramnya beserta file gambarnya.
- Chord yang dibuat otomatis oleh transpose belum punya diagram sampai admin menambahkannya.
- Diagram ditampilkan **hanya** di halaman Pustaka Chord (§5.11). Editor dan Player tidak menampilkan diagram.
- Diagram tidak mempengaruhi jadwal Player.

### 5.11 Pustaka Chord (Halaman Referensi & Kelola Chord)

Halaman referensi untuk melihat chord beserta diagramnya. Terbuka untuk semua pengunjung (Guest, User, Admin); bagi Guest dan User bersifat hanya-baca, sedangkan bagi Admin halaman `/chords` juga menampilkan tombol **Tambah Chord** dan **Edit** (via modal) untuk mengelola data chord dan diagramnya (§5.9).

- Menampilkan daftar chord dari tabel `chords` dalam tata letak **2 kolom**: grid **25 kartu chord per halaman** di sisi kiri dan **panel pratinjau sticky** di sisi kanan yang menampilkan nama chord, cara baca, dan gambar diagram chord terpilih.
- Chord yang belum punya diagram tetap ditampilkan dengan gambar *fallback* standar (`diagrams/No_Image_Available.jpg`) dari accessor model tanpa menyimpan baris dummy di tabel `chord_diagrams`.
- Dilengkapi **kolom pencarian teks** (`?q=`) yang mencocokkan nama chord.
- Halaman ini berbeda dari daftar chord di editor (§5.4), yang hanya menampilkan nama chord dan kolom pencarian cepat.

---

## 6. Model Data

### 6.1 Diagram Entitas (ERD)

```mermaid
erDiagram
    users ||--o{ songs : "memiliki"
    artists ||--o{ songs : "membawakan"
    songs ||--o{ category_song : "ditandai"
    categories ||--o{ category_song : "mengelompokkan"
    songs ||--o{ song_sections : "terdiri dari"
    song_sections ||--o{ lyric_lines : "berisi"
    lyric_lines ||--o{ chord_placements : "memuat"
    chords ||--o{ chord_placements : "dipakai pada"
    chords ||--o{ chord_diagrams : "memiliki"

    users {
        bigint id PK
        string username UK
        string email UK
        string password
        enum role "user | admin"
        tinyint song_limit "default 5"
        string remember_token "nullable"
        timestamp created_at
        timestamp updated_at
    }
    artists {
        bigint id PK
        string name UK
    }
    categories {
        bigint id PK
        string name UK
        enum type "mood | location | genre"
    }
    category_song {
        bigint category_id PK, FK
        bigint song_id PK, FK
    }
    songs {
        bigint id PK
        bigint user_id FK
        bigint artist_id FK
        string title
        string default_key "nullable"
        smallint bpm "40-240, default 80"
        tinyint time_signature_numerator "default 4"
        tinyint time_signature_denominator "default 4"
        string backing_track_path "nullable"
        decimal backing_track_offset "detik, nullable"
        enum visibility "public | private"
        timestamp created_at
        timestamp updated_at
    }
    song_sections {
        bigint id PK
        bigint song_id FK
        string name
        int sequence
    }
    lyric_lines {
        bigint id PK
        bigint song_section_id FK
        int line_number
        text content
    }
    chords {
        bigint id PK
        string name UK
        string pronunciation
        string file_path "audio TTS, nullable"
    }
    chord_diagrams {
        bigint id PK
        bigint chord_id FK
        string file_path "gambar diagram, nullable"
    }
    chord_placements {
        bigint id PK
        bigint lyric_line_id FK
        bigint chord_id FK
        int position "nullable, indeks huruf"
        int start_beat "nullable, beat global"
    }
```

Tabel standar Laravel/Breeze (`sessions`, `password_reset_tokens`, `jobs`, `failed_jobs`, `cache`, dan sejenisnya) tidak digambarkan.

### 6.2 Kamus Data

**`users`**

| Kolom | Tipe | Keterangan |
|---|---|---|
| `username` | varchar(120) | Unik |
| `email` | varchar(255) | Unik; dipakai untuk login |
| `password` | varchar(255) | Hash bawaan Laravel |
| `role` | enum `user`, `admin` | Bawaan `user` |
| `song_limit` | tinyint unsigned | Kuota lagu; bawaan 5; diabaikan untuk admin |
| `remember_token` | varchar(100), null | Untuk "Remember me" |

**`artists`** — `name` unik (varchar 120).

**`categories`** — `name` unik (varchar 120, unik lintas tipe); `type` enum `mood`, `location`, `genre`.

**`category_song`** — pivot many-to-many lagu ↔ kategori; kunci utama gabungan (`category_id`, `song_id`).

**`songs`**

| Kolom | Keterangan |
|---|---|
| `user_id` | Pemilik lagu |
| `artist_id` | Opsional (`NULL`), FK → `artists.id` (`ON DELETE RESTRICT, ON UPDATE CASCADE`) |
| `title` | varchar(120), wajib |
| `default_key` | Nada dasar asli lagu, opsional |
| `bpm` | smallint unsigned, 40–240, bawaan 80 |
| `time_signature_numerator` / `_denominator` | tinyint unsigned, wajib, bawaan 4/4; nilai diizinkan `4/4`, `3/4`, `2/4`, `6/8`; pembilang = jumlah beat per bar |
| `backing_track_path` | Path file backing track MP3; `null` jika tidak ada |
| `backing_track_offset` | decimal(6,3) detik (`>= 0`); terisi jika `backing_track_path` terisi |
| `visibility` | Bawaan `private` |

**`song_sections`** — `sequence` menentukan urutan section dalam lagu.

**`lyric_lines`** — `song_section_id` menunjuk section induk; `line_number` menentukan urutan baris dalam section; `content` wajib terisi.

**`chords`**

| Kolom | Keterangan |
|---|---|
| `name` | Nama chord, unik (mis. `F#m7`) |
| `pronunciation` | Teks yang diucapkan TTS (mis. `Fis minor tujuh`) |
| `file_path` | Path audio TTS; `NULL` selama audio belum tersedia |

**`chord_diagrams`**

| Kolom | Keterangan |
|---|---|
| `id` | Kunci utama, auto increment |
| `chord_id` | Chord pemilik diagram |
| `file_path` | Path gambar diagram (`nullable`) |

**`chord_placements`**

| Kolom | Keterangan |
|---|---|
| `lyric_line_id` | Baris tempat placement berada |
| `chord_id` | Chord yang dipakai |
| `position` | Indeks karakter (mulai 0) pada `lyric_lines.content`; `NULL` = belum ditempatkan di Editor Simple |
| `start_beat` | Nomor beat global (mulai 1); `NULL` = belum ditempatkan di Editor Beat |

**Aturan relasi (foreign key)**

| Relasi | Saat data induk dihapus |
|---|---|
| `users` → `songs` | CASCADE |
| `songs` → `song_sections` | CASCADE |
| `song_sections` → `lyric_lines` | CASCADE |
| `lyric_lines` → `chord_placements` | CASCADE |
| `songs` → `category_song` | CASCADE |
| `categories` → `category_song` | CASCADE |
| `chords` → `chord_diagrams` | CASCADE |
| `chords` → `chord_placements` | RESTRICT (chord yang dipakai tidak dapat dihapus baik di aplikasi maupun DB) |
| `artists` → `songs` | RESTRICT (artis yang dipakai tidak dapat dihapus) |

**Catatan data**

- **Keunikan koordinat placement ditegakkan aplikasi, bukan constraint database.** `start_beat` unik per lagu (lintas baris) dan `position` unik per baris (lihat §7.3); nilai `NULL` tidak dianggap tabrakan.
- `sequence` dan `line_number` tidak diberi constraint unik di database agar penyusunan ulang urutan tidak terbentur; aplikasi menjaga urutan tanpa duplikat.
- Hanya tabel `users` dan `songs` yang memiliki `created_at` dan `updated_at`; tabel lainnya tidak memiliki timestamps.
- Kolom `chords.file_path`, `chord_diagrams.file_path`, dan `songs.backing_track_path` berisi path **relatif terhadap disk penyimpanan** (Laravel Filesystem), bukan URL penuh atau path lokal; URL dibentuk oleh lapisan penyimpanan saat data dikirim ke klien.
- Saat data induk dihapus (lagu, user, chord), file terkait (backing track, audio chord, gambar diagram) ikut dihapus. Penghapusan berantai di database tidak menyentuh file, sehingga penghapusan file ditangani aplikasi.

---

## 7. Aturan & Algoritma Inti

### 7.1 Notasi

- `B` = jumlah beat per bar = `time_signature_numerator`.
- Bar bernomor mulai 1. Untuk beat global `b`:
  - `bar(b) = floor((b − 1) / B) + 1`
  - `beatDalamBar(b) = ((b − 1) mod B) + 1`
- Beat global dari bar `k` dan beat ke-`j` dalam bar: `b = (k − 1) × B + j`.

### 7.2 Grid Editor Beat (Render per Baris)

Grid dihitung **saat render** dari data tersimpan; tidak ada kolom tambahan di database. Nilai `start_beat` yang tersimpan selalu global.

Untuk setiap baris lirik, urut sesuai urutan global baris:

1. `bariTerpakaiTertinggi` = nomor bar tertinggi yang dipakai placement ber-`start_beat` pada **semua baris sebelumnya** (0 jika belum ada).
2. Jika baris **punya** placement ber-`start_beat`:
   - `barAwal = bar(start_beat terkecil di baris ini)`
   - `barAkhirTerpakai = bar(start_beat terbesar di baris ini)`
3. Jika baris **belum punya**: `barAwal = bariTerpakaiTertinggi + 1`, dan `barAkhirTerpakai = barAwal − 1`.
4. Bar yang ditampilkan: `barAwal` sampai `barAkhirTerpakai + 1`. Bar terakhir adalah **bar kosong** sebagai area untuk menaruh chord berikutnya.
5. Penomoran pada penggaris tiap baris dimulai dari "Bar 1" di `barAwal`. Beat global sebuah sel: `(barAwal − 1 + barLokal − 1) × B + beatDalamBar`.

**Bar kosong adalah jeda tampilan**: ia tidak menambah atau melompati beat global. Bar kosong sebuah baris memiliki nomor beat yang sama dengan bar awal baris berikutnya yang belum punya chord.

**Contoh** (4/4, `B = 4`):

| Kondisi | Hasil tampilan |
|---|---|
| Baris 1 punya chord di beat 1, 3, 5 | Bar terpakai 1–2; tampil Bar 1–3 (Bar 3 kosong, beat 9–12) |
| Baris 2 belum punya chord | `barAwal = 3`; tampil Bar 3 (beat 9–12) |
| Chord ditaruh di beat 9 pada Baris 1 | Baris 2 tidak lagi bisa memakai beat 9 (tabrakan; harus konfirmasi timpa) |
| Setelah Baris 1 punya chord di beat 9 | Baris 1 tampil Bar 1–4; Baris 2 (belum punya chord) bergeser tampil dari bar 4 (beat 13–16) |

### 7.3 Penempatan Chord

- Placement baru boleh dibuat dengan salah satu koordinat saja (`position` atau `start_beat`).
- Validasi: `position` bilangan bulat 0 sampai `panjang(content) − 1`; `start_beat` bilangan bulat ≥ 1.
- Sebelum menyimpan, server memeriksa tabrakan: untuk `start_beat`, adakah placement lain dengan `start_beat` sama pada lagu yang sama (lintas baris); untuk `position`, adakah placement lain pada baris yang sama dengan `position` sama. Pemeriksaan dan penyimpanan terjadi sebagai satu operasi atomik.
- Jika ada tabrakan, server membalas `409 Conflict` beserta placement yang bertabrakan; klien meminta konfirmasi, lalu mengirim ulang dengan `force: true`. Dengan `force`, placement lama dihapus bersamaan (atomik) dengan penyimpanan placement baru.
- `start_beat` sebuah placement tidak dibatasi oleh urutan baris; Player memainkan semua placement lengkap berdasarkan nilai `start_beat`-nya.

### 7.4 Jadwal Sesi Player (Count-In, Offset, Penjadwalan)

**Parameter sesi**

```
B           = time_signature_numerator
bpmSesi     = tempo sesi (bawaan: songs.bpm)
spb         = 60 / bpmSesi                  // detik per beat
countIn     = B × spb                       // durasi 1 birama
adaBacking  = lagu punya backing track DAN bpmSesi == songs.bpm
```

**Garis waktu dasar** (`t0` = waktu `AudioContext` saat Play ditekan ditambah buffer kecil, mis. 0,1 detik):

```
Jika adaBacking:
    leadTime_dasar        = max(offset, countIn)
    mulaiLagu_dasar       = t0 + leadTime_dasar
    mulaiCountIn_dasar    = mulaiLagu_dasar − countIn
    offsetStartTime_dasar = mulaiLagu_dasar − offset
    backingStart_dasar    = offsetStartTime_dasar       // file diputar dari awal
Jika tidak adaBacking:                                  // tanpa backing track, atau tempo diubah
    leadTime_dasar        = max(offset, countIn)        // bila offset >= 0; atau countIn bila < 0
    mulaiLagu_dasar       = t0 + leadTime_dasar
    mulaiCountIn_dasar    = mulaiLagu_dasar − countIn
    backing track di-mute, tidak ikut dijadwalkan
```

**Persiapan awal chord pertama (`T_persiapan`):**

Apabila lagu memiliki placement lengkap, sistem menghitung kebutuhan persiapan awal chord pertama:

```
T_persiapan = max(countIn, D1 + Mcue)
delta       = max(0, T_persiapan − leadTime_dasar)
```

dengan `D1` adalah durasi ucapan efektif TTS chord pertama dan `Mcue` adalah `chordcue.cue_margin_ms`. Jika `delta > 0`, seluruh anchor awal (`waktuLead`, `mulaiLagu`, `mulaiCountIn`, `waktuMulaiOffset`, dan `waktuAudioMulaiBacking`) digeser seragam sebesar `delta` oleh `sesuaikanAnchorPersiapanAwal()`, sehingga relasi waktu `(mulaiLagu − waktuAudioMulaiBacking)` tetap sama persis dengan mekanisme offset dasar.

Penyelarasan otomatis `waktuLead = max(nilaiOffset, durasiCountInDetik)` menjamin baik offset `>= 1 birama` maupun offset `< 1 birama` (termasuk `0` detik) tetap bertemu tepat pada Beat 1.

**Contoh** (4/4, 90 BPM → 1 birama = 2,667 detik, offset 5 detik):

| Waktu sejak Play | Kejadian |
|---|---|
| 0 detik | Backing track mulai |
| 2,333 detik | Count-in (metronom) mulai |
| 5,000 detik | Beat 1 lagu: suara chord dan highlight berjalan |

Tanpa backing track: count-in mulai di 0 detik, beat 1 lagu di 2,667 detik (atau bertambah `delta` bila `D1 + Mcue > countIn`).

**Penjadwalan tiap sumber**

| Sumber | Jadwal |
|---|---|
| Metronom | Klik pada `mulaiLagu + (nomorBeat − 1) × detikPerBeat` untuk `nomorBeat` dari `−B + 1` sampai `beatAkhir` lagu. Beat pertama tiap bar diberi aksen |
| Suara chord | Untuk tiap placement lengkap berurutan dengan `start_beat = b`: `waktuBeat = mulaiLagu + (b − 1) × detikPerBeat`, `waktuMulaiIdeal = waktuBeat − D_speech − Mcue`, dan `waktuMulai = max(waktuMulaiIdeal, batasMulaiMinimal)` dengan `batasMulaiMinimal = waktuDasar` (chord pertama) atau `max(waktuDasar, waktuBeatSebelumnya)` (chord berikutnya). Jika audio TTS chord gagal dimuat/kosong, suara chord dilewati tanpa menggeser target beat chord lain. Durasi klip tidak mengikuti tempo sesi |
| Backing track | Dimulai pada `waktuAudioMulaiBacking` |

**Akhir lagu**: jika ada placement lengkap, beat terakhir adalah akhir bar yang memuat `start_beat` tertinggi (`ceil(startBeatTertinggi / B) × B`); jika tanpa placement lengkap tetapi ada backing track, mengikuti akhir bar durasi backing track; jika tanpa keduanya, berjalan dalam mode metronom kontinyu hingga pengguna menekan Stop.

**Mute**: tiap sumber melewati `GainNode` sendiri (`gainMetronom`, `gainSuaraChord`, `gainBackingTrack`) di bawah `gainUtama`; mute mengatur gain menjadi 0 tanpa menghentikan penjadwalan.

**Highlight**: chord aktif dan status "sudah dimainkan" dihitung dari jadwal yang sama dengan jadwal bunyi (membandingkan `AudioContext.currentTime` dengan `waktuBeat`), bukan dari timer terpisah.

### 7.5 Transposer

Masukan: nama chord dan jumlah semitone `n` (−11 sampai +11).

1. **Urai** nama chord: `akar` (huruf A–G) + `aksidental` opsional (`#` atau `b`) + `sufiks` + `bass` opsional (setelah `/`, berformat sama dengan akar). Contoh: `F#m7/C#` → akar `F#`, sufiks `m7`, bass `C#`.
2. **Geser** akar (dan bass bila ada) dengan indeks semitone `C=0, C#=1, D=2, D#=3, E=4, F=5, F#=6, G=7, G#=8, A=9, A#=10, B=11`: `indeksBaru = (indeks + n) mod 12`.
3. **Tulis nama**: memakai sharp (`C C# D D# E F F# G G# A A# B`), kecuali akar asal memakai flat (`b`), maka hasilnya memakai flat (`C Db D Eb E F Gb G Ab A Bb B`).
4. Sufiks tidak berubah.
5. Nama yang **tidak dapat diurai** dibiarkan apa adanya.
6. Cari hasilnya di tabel `chords` berdasarkan `name`. Jika tidak ada, buat chord baru (`pronunciation` dari §7.6, `file_path` kosong) dan antrikan job TTS.

Parser pada langkah 1 juga diekspos sebagai `ChordTransposer::extractRoot()` untuk kebutuhan ekstraksi nada akar.

Proses ini hanya membaca data lagu; tidak ada `UPDATE` pada `chord_placements` maupun data lagu lainnya.

### 7.6 Pembentukan Pengucapan (PronunciationGenerator)

Aturan pelafalan chord Bahasa Indonesia disimpan seluruhnya di **`config/pronunciation.php`** (tanpa kata yang di-hardcode di PHP) dan dibaca oleh class `PronunciationGenerator`. Mengubah aturan berarti mengubah file konfigurasi tersebut lalu menjalankan perintah `php artisan chords:regenerate-pronunciation --apply` dan `php artisan chords:generate-audio --force` jika ingin memperbarui chord yang sudah ada. Untuk memperbaiki pengucapan chord tertentu secara manual, admin mengubah kolom `pronunciation` lewat Kelola Chord.

**Struktur ringkas `config/pronunciation.php` (bawaan Bahasa Indonesia)**

```php
return [
    'notes'                   => ['A' => 'A', /* ... */ 'G' => 'G'],
    'accidentals'             => ['#' => 'is', '♯' => 'is', 'b' => 'es', '♭' => 'es'],
    'spaced_accidental_notes' => ['A', 'E'],
    'use_irregular_flats'     => false,
    'irregular_flats'         => ['E' => 'Es', 'A' => 'As'],
    'slash'                   => 'on',
    'symbols'                 => [
        'major' => 'mayor', 'maj' => 'mayor', 'M' => 'mayor', 'Δ' => 'mayor',
        'minor' => 'minor', 'min' => 'minor', 'm' => 'minor', '-' => 'minor',
        'dim'   => 'dim',   'o' => 'dim', '°' => 'dim', 'half-dim' => 'half dim', 'ø' => 'half dim',
        'aug'   => 'aug',   '+' => 'aug', 'alt' => 'alt',
        'sus'   => 'sus',   'add' => 'add', 'dom' => 'dom', 'omit' => 'omit', 'no' => 'no',
    ],
    'suffix_accidental_style' => 'indonesian', // 'indonesian' (kres/mol), 'is_es', atau 'english'
    'numbers_as_words'        => true,         // 7 -> tujuh, 11 -> sebelas, 13 -> tiga belas
    'split_numbers'           => ['6/9' => ['6', '9'], '69' => ['6', '9']],
    'tts_respelling_enabled'  => true,         // opsional khusus audio TTS, tidak disimpan ke DB
    'tts_respelling'          => ['aug' => 'augg'],
];
```

**Algoritma**

1. Jika chord berupa slash chord (`/...` diikuti nada `A–G` + aksidental opsional), pisahkan chord utama dan nada bass; hubungkan dengan `slash` (`on`).
2. Nada akar dan nada bass menggabungkan aksidental ke nama nada untuk konsonan (`C#` → `Cis`, `Bb` → `Bes`, `B#` → `Bis`, `Cb` → `Ces`), sedangkan nada vokal di `spaced_accidental_notes` (`A`, `E`) diberi spasi (`A#` → `A is`, `Ab` → `A es`, `E#` → `E is`, `Eb` → `E es`). Jika `use_irregular_flats` diaktifkan, `Eb` → `Es` dan `Ab` → `As`.
3. Bagian suffix dipindai dari kiri menggunakan UTF-8 greedy longest-match: angka majemuk (`split_numbers` seperti `6/9`, `69`), simbol multi-karakter (`half-dim`, `major`, `minor`, `omit`, `maj`, `sus`, dst.), aturan tanda `-` setelah angka sebagai flat suffix (`C7-5` → `mol`, sedangkan `C-7` → `minor`), aksidental suffix (`suffix_accidentals` sesuai `suffix_accidental_style`), simbol satu karakter, dan rangkaian digit (`numbers` sesuai `numbers_as_words` dengan fallback per digit).
4. Hasil digabung dengan spasi. Saat audio dibuat di `GenerateChordAudio`, metode terpisah `applyTtsRespelling()` diterapkan hanya bila `tts_respelling_enabled` bernilai `true`.

Contoh: `F#m7` → `Fis minor tujuh`; `Cmaj7` → `C mayor tujuh`; `F#m7b5` → `Fis minor tujuh mol lima`; `C#/D` → `Cis on D`; `G/Bb` → `G on Bes`; `Eb` → `E es`; `Ab` → `A es`; `E#` → `E is`; `A#` → `A is`; `Bb` → `Bes`.

Chord yang dibuat admin secara manual tidak memakai algoritma ini; admin mengetik pengucapannya sendiri.

### 7.7 Hak Akses (Policy)

- **Lihat/putar lagu**: `public`, atau pemilik, atau admin.
- **Buat lagu**: user login dengan kuota tersisa; admin tanpa batas.
- **Edit/hapus lagu, struktur, placement, backing track**: pemilik atau admin.
- **Rute `/admin/*`**: hanya role `admin`.
- Akses ditolak mengembalikan `403`.

---

## 8. Alur Pengguna

### 8.1 Membuat Lagu dan Menyusun Chord

```mermaid
flowchart TD
    A(["User login"]) --> B{"Kuota masih tersisa?"}
    B -- "Tidak" --> B1["Tombol Buat Lagu nonaktif disertai pesan kuota penuh"]
    B -- "Ya" --> C["Isi metadata lagu"]
    C --> D["Simpan lagu"]
    D --> E["Halaman editor lagu"]
    E --> F["Susun section dan baris lirik"]
    F --> G["Editor Simple: tempatkan chord di atas huruf"]
    F --> H["Editor Beat: tempatkan chord di grid beat"]
    G --> I["Chord tanpa beat masuk daftar belum ditempatkan di Editor Beat"]
    H --> J["Chord tanpa posisi huruf masuk daftar belum ditempatkan di Editor Simple"]
    I --> K["Lengkapi beat di Editor Beat"]
    J --> L["Lengkapi posisi huruf di Editor Simple"]
    K --> M["Placement lengkap: tampil dan diputar di Player"]
    L --> M
    E --> N["Opsional: upload backing track dan atur offset"]
    E --> O["Atur visibilitas public atau private"]
```

### 8.2 Menempatkan Chord di Editor

```mermaid
flowchart TD
    A["User drag chord ke sasaran"] --> B{"Sumber chord?"}
    B -- "Daftar chord" --> C["Buat placement baru pada baris tujuan"]
    B -- "Daftar belum ditempatkan atau titik lain" --> D["Isi atau ubah koordinat placement yang ada"]
    C --> E{"Editor yang dipakai?"}
    D --> E
    E -- "Editor Simple" --> F["Koordinat yang diubah: position"]
    E -- "Editor Beat" --> G["Koordinat yang diubah: start_beat global dari sel grid"]
    F --> H{"Titik sudah dipakai placement lain?"}
    G --> H
    H -- "Tidak" --> I["Simpan hanya koordinat tersebut"]
    H -- "Ya" --> J["Server balas 409 dan UI minta konfirmasi timpa"]
    J -- "Batal" --> K["Tidak ada perubahan"]
    J -- "Timpa" --> L["Placement lama dihapus, koordinat baru disimpan"]
    I --> M["Tampilan editor diperbarui"]
    L --> M
```

### 8.3 Upload Backing Track

```mermaid
flowchart TD
    A["Pemilik memilih file dan mengisi offset dalam detik"] --> B{"Format MP3 dan ukuran sesuai batas?"}
    B -- "Tidak" --> X["Tolak dengan pesan kesalahan"]
    B -- "Ya" --> C{"Offset valid (0 s/d 999.999 dtk, maks 3 desimal)?"}
    C -- "Tidak" --> Y["Tolak dengan pesan validasi offset"]
    C -- "Ya" --> D["Simpan file dan offset pada lagu"]
```

### 8.4 Sesi Latihan di Player

```mermaid
flowchart TD
    A["Buka Player"] --> B["Muat timeline lagu dan hitung kesiapan audio dari disk & file_path chord"]
    B --> C{"Semua audio chord yang dipakai siap?"}
    C -- "Belum" --> D{"Batas tunggu 60 detik terlewati?"}
    D -- "Belum" --> B
    D -- "Sudah" --> E["Preload aset tersedia (degradasi anggun: jalur audio gagal dinonaktifkan tanpa memblokir Play)"]
    C -- "Ya" --> E
    E --> F["Play aktif"]
    F --> G["Opsional saat berhenti: atur tempo sesi atau transpose"]
    G --> H["User klik Play"]
    F --> H
    H --> I{"Ada backing track valid dan tempo sesi sama dengan BPM lagu?"}
    I -- "Ya" --> J["Hitung anchor (waktuLead = max(offset, countIn) + delta persiapan awal); backing & count-in bertemu tepat di Beat 1"]
    I -- "Tidak" --> K["Backing track di-mute, count-in + delta persiapan awal sebelum Beat 1"]
    J --> L["Metronom, suara chord, sorotan, dan auto-scroll berjalan sesuai jadwal"]
    K --> L
    L --> M["Chord aktif disorot, chord yang sudah lewat berubah warna"]
    M --> N{"Lagu selesai atau user klik Stop?"}
    N -- "Belum" --> M
    N -- "Ya" --> O["Hentikan semua audio dan reset tampilan"]
```

### 8.5 Transpose

```mermaid
flowchart TD
    A["User ubah transpose N antara -11 dan +11"] --> B["Minta timeline dengan parameter transpose"]
    B --> C["Server hitung nama chord baru untuk tiap placement lengkap"]
    C --> D{"Chord hasil sudah ada di tabel chords?"}
    D -- "Ya" --> F["Kembalikan timeline tertranspose tanpa mengubah data lagu"]
    D -- "Tidak" --> E["Buat chord baru: pronunciation dari PronunciationGenerator, file_path kosong, antrikan job TTS"]
    E --> F
    F --> G{"Audio semua chord siap?"}
    G -- "Belum" --> H["Player menunggu dan cek ulang berkala sampai batas tunggu"]
    H --> G
    G -- "Ya" --> I["Render ulang chord sheet dan Play aktif"]
```

### 8.6 Admin Menambah Chord dan Pembuatan Audio

```mermaid
flowchart TD
    A["Admin isi nama dan pronunciation"] --> B{"Nama sudah ada?"}
    B -- "Ya" --> C["Tolak: nama chord harus unik"]
    B -- "Tidak" --> D["Simpan chord dengan file_path kosong"]
    D --> E["Antrikan job generate audio"]
    E --> F["Worker memanggil edge-tts dengan voice dari konfigurasi"]
    F --> G{"Berhasil?"}
    G -- "Ya" --> H["Isi file_path dengan path audio"]
    G -- "Gagal setelah 3 percobaan" --> I["file_path tetap kosong, kegagalan tercatat di failed_jobs, admin dapat generate ulang"]
```

---

## 9. Halaman & Endpoint

### 9.1 Halaman (Blade)

| URL | Halaman | Akses |
|---|---|---|
| `/` | Katalog dan pencarian lagu publik | Guest, User, Admin |
| `/songs/{lagu}` | Player | Lagu publik: semua; lagu privat: pemilik/admin |
| `/chords` | Pustaka Chord (referensi chord & diagram; mode Admin menyertakan modal Kelola Chord via `POST/PUT/DELETE /chords`) | Guest, User, Admin |
| `/register`, `/login`, `/profile` | Registrasi, login, dan profil (Breeze) | Guest / Auth |
| `/my/songs` | Lagu saya, sisa kuota, dan modal Buat Lagu Baru (`POST /songs`, `DELETE /songs/{lagu}`) | User, Admin |
| `/songs/{lagu}/edit`, `/songs/{lagu}/editor/simple` | Editor Simple (metadata, section, lirik, posisi chord pada huruf, backing track) | Pemilik, Admin |
| `/songs/{lagu}/editor/beat` | Editor Beat (grid ketukan global) | Pemilik, Admin |
| `/admin/songs` | Kelola lagu | Admin |
| `/admin/users` | Kelola user (cari, filter role, edit role & kuota via `PATCH /admin/users/{pengguna}`, hapus via `DELETE`) | Admin |
| `/admin/artists` | Kelola artis (CRUD `POST/PUT/DELETE /admin/artists/{artis}`) | Admin |
| `/admin/categories` | Kelola kategori (CRUD `POST/PUT/DELETE /admin/categories/{kategori}`) | Admin |

Halaman editor merender data awal dari server (Blade), termasuk daftar chord (nama saja, tanpa diagram), dan memperbarui data lewat AJAX. Halaman admin berupa CRUD form Blade biasa.

### 9.2 Endpoint AJAX (JSON)

Seluruhnya memakai session dan token CSRF.

| Method | Endpoint | Fungsi | Akses |
|---|---|---|---|
| GET | `/songs/{lagu}/timeline?transpose=N` | Data Player (lihat §9.3); `transpose` −11..11, bawaan 0 | Sesuai visibilitas |
| PATCH | `/songs/{lagu}` | Simpan metadata lagu, kategori, dan unggah backing track MP3 opsional | Pemilik, Admin |
| POST | `/songs/{lagu}/sections` | Tambah section | Pemilik, Admin |
| PATCH | `/sections/{section}` | Ubah nama/urutan section | Pemilik, Admin |
| DELETE | `/sections/{section}` | Hapus section | Pemilik, Admin |
| POST | `/sections/{section}/lines` | Tambah baris lirik | Pemilik, Admin |
| PATCH | `/lines/{baris}` | Ubah isi/urutan baris | Pemilik, Admin |
| DELETE | `/lines/{baris}` | Hapus baris | Pemilik, Admin |
| POST | `/lines/{baris}/placements` | Buat placement: `chord_id` + `position` atau `start_beat`; opsional `force` | Pemilik, Admin |
| PATCH | `/placements/{penempatan}` | Isi/pindah koordinat: `position` atau `start_beat`; opsional `force` | Pemilik, Admin |
| POST | `/placements/{penempatan}/release` | Lepas koordinat: `coordinate` = `position` atau `start_beat` (hapus jika keduanya kosong) | Pemilik, Admin |
| DELETE | `/placements/{penempatan}` | Hapus placement | Pemilik, Admin |
| POST | `/songs/{lagu}/backing-track` | Upload file (multipart) dan `offset` | Pemilik, Admin |
| PATCH | `/songs/{lagu}/backing-track/offset` | Ubah `offset` (`0` s/d `999.999`) | Pemilik, Admin |
| DELETE | `/songs/{lagu}/backing-track` | Hapus backing track dan offset | Pemilik, Admin |

**Kode respons**: `200/201` berhasil; `403` tidak berhak; `409` tabrakan koordinat (berisi id placement yang bertabrakan); `422` validasi gagal.

### 9.3 Bentuk Respons Timeline

```json
{
  "song": {
    "id": 12,
    "title": "Judul Lagu",
    "artist": "Nama Artis",
    "key": "Am",
    "bpm": 90,
    "time_signature": { "numerator": 4, "denominator": 4 },
    "backing_track": { "url": "https://contoh.com/files/backing-tracks/abc123.mp3", "offset": 5.0 },
    "backing_track_offset": 5.0
  },
  "transpose": 0,
  "audio_ready": true,
  "pending_chords": 0,
  "sections": [
    {
      "name": "Verse",
      "lines": [
        {
          "id": 31,
          "content": "Contoh isi baris lirik",
          "placements": [
            {
              "id": 101,
              "chord": { "name": "Am", "audio_url": "https://contoh.com/files/chord-audio/7.mp3" },
              "position": 0,
              "start_beat": 1
            }
          ]
        }
      ]
    }
  ]
}
```

- `backing_track` bernilai `null` jika lagu tidak punya backing track.
- `backing_track.url` dan `chord.audio_url` dibentuk oleh lapisan penyimpanan (bukan path lokal tetap); host-nya bergantung pada disk yang dipakai.
- `key` berasal dari `songs.default_key`.
- `placements` memuat placement yang memiliki `position` (untuk dirender di chord sheet Player); penjadwalan audio dan perhitungan `audio_ready` / `pending_chords` hanya menghitung placement **lengkap** (`position` dan `start_beat` keduanya terisi).
- `key` dan `chord.name` sudah dalam bentuk tertranspose sesuai parameter.
- `chord.audio_url` bernilai `null` jika `chords.file_path` kosong atau berkas fisik tidak ditemukan pada disk `tts.disk`. `audio_ready` bernilai `true` jika semua `chord.audio_url` pada placement lengkap terisi; `pending_chords` adalah jumlah chord unik yang audionya belum siap.

---

## 10. Kebutuhan Non-Fungsional

### 10.1 Presisi Timing

- Semua bunyi dijadwalkan lewat `AudioContext.currentTime` / `source.start()`. Dilarang memicu bunyi langsung dari `setTimeout` atau `setInterval`; timer hanya dipakai untuk mekanisme lookahead yang menjadwalkan bunyi ke depan.
- Toleransi penyimpangan metronom: kurang dari 1 ms per beat pada sesi 5 menit.
- Aset audio di-preload secara asinkron dengan kebijakan degradasi anggun: kegagalan mengunduh/mendekode audio TTS chord maupun *backing track* hanya menonaktifkan jalur terkait tanpa memblokir Play, metronom, sorotan chord, maupun gulir otomatis.
- `AudioContext` dilanjutkan (`resume`) dari aksi klik Play, sesuai kebijakan autoplay browser.
- Durasi count-in dihitung ulang pada setiap Play dari `time_signature_numerator` dan tempo sesi saat itu.

### 10.2 File

- Backing track: **MP3**; validasi MIME type dan ekstensi di server; maksimum `chordcue.backing_track_max_mb` (bawaan 15 MB); nama file diacak.
- Audio chord: MP3 hasil `afaya/edge-tts` (`TTS_DRIVER=php`, bawaan) atau fallback CLI Python (`TTS_DRIVER=python`) di `GenerateChordAudio`.
- Diagram chord: gambar PNG atau JPG/JPEG (SVG tidak diterima); maksimum `chordcue.chord_diagram_max_mb` (bawaan 2 MB); nama file diacak.
- Semua file disimpan lewat Laravel Filesystem pada penyimpanan yang persisten; kode tidak mengasumsikan path atau URL lokal tertentu. Penghapusan file ditangani aplikasi (lihat §6.2).
- Jika file dilayani dari domain yang berbeda dari aplikasi (mis. object storage atau CDN), domain tersebut harus mengirim header CORS agar mesin audio dapat memuat file lewat `fetch`.

### 10.3 Keamanan

- Semua aksi tulis melewati Policy dan validasi sisi server; pemeriksaan di UI hanya untuk kenyamanan.
- Perlindungan CSRF pada seluruh form dan request AJAX.
- Lagu privat tidak muncul di katalog maupun hasil pencarian, dan tidak dapat dibuka via URL oleh selain pemilik/admin.

### 10.4 Keandalan Antrian

- Job pembuatan audio dicoba maksimal 3 kali; kegagalan terakhir tercatat di `failed_jobs` dan `chords.file_path` tetap kosong.
- Pembuatan chord otomatis oleh transpose aman terhadap permintaan bersamaan: dua permintaan untuk chord yang sama menghasilkan satu chord (nama chord unik).

---

## 11. Glosarium

| Istilah | Arti |
|---|---|
| **Chord sheet** | Lagu beserta lirik, chord, dan posisinya |
| **Placement** | Satu penempatan chord pada satu baris lirik, dengan koordinat `position` dan `start_beat` |
| **Position** | Posisi chord terhadap huruf pada baris lirik (indeks karakter, mulai 0) |
| **Beat** | Satu ketukan dasar; jumlah beat per bar = pembilang time signature |
| **Beat global** | Nomor beat dihitung dari awal lagu (beat pertama = 1), nilai yang tersimpan di `chord_placements.start_beat` |
| **Bar (birama)** | Kelompok beat sebanyak pembilang time signature |
| **Belum ditempatkan** | Placement yang salah satu koordinatnya masih kosong; muncul pada daftar di editor yang koordinatnya kosong |
| **Lepas** | Mengosongkan satu koordinat placement tanpa menghapus placement |
| **Bar kosong** | Bar tambahan di akhir tiap baris pada Editor Beat sebagai area menaruh chord berikutnya; hanya jeda tampilan, tidak mempengaruhi beat global |
| **Offset** | Detik (`0` s/d `999.999`) dari awal file backing track sampai beat pertama lagu; diselaraskan otomatis dengan count-in melalui `hitungAnchorWaktu()` |
| **Count-in** | Hitungan metronom selama 1 birama tepat sebelum beat pertama lagu |
| **Tempo sesi** | BPM sementara untuk satu sesi di Player; tidak disimpan |
| **Transpose sesi** | Pergeseran nada sementara untuk satu sesi di Player; tidak mengubah data lagu |
| **Backing track** | File audio pengiring MP3 (1 per lagu) yang diunggah pemilik lagu |
| **Aba-aba chord** | Suara TTS nama chord yang selesai tepat sebelum beat chord tersebut |
| **Diagram chord** | Gambar posisi jari untuk sebuah chord; satu chord dapat memiliki beberapa |
| **Pustaka Chord** | Halaman referensi chord (25 kartu/halaman + panel pratinjau diagram sticky) dengan kolom pencarian nama chord dan mode kelola khusus Admin |
| **Daftar chord** | Daftar pilihan chord di Editor Simple dan Editor Beat; hanya menampilkan nama chord dan dapat dicari berdasarkan penulisan nama |
| **Aturan pengucapan** | Pemetaan nada, aksidental, simbol, dan angka Bahasa Indonesia (mis. `C#` → `Cis`, `Bb` → `Bes`, `/` → `on`) di `config/pronunciation.php` untuk membentuk pengucapan chord otomatis |
| **Kategori bertipe** | Kategori lagu dengan tipe `mood`, `location`, atau `genre` |
