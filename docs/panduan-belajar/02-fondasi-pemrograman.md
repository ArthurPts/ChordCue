# 02 — Fondasi Pemrograman untuk Memahami Kode ChordCue

## Tujuan Pembelajaran

Setelah mempelajari bab ini, kamu mampu:

- Menjelaskan cara kerja komunikasi antara **Client** (browser) dan **Server** (Laravel) melalui protokol **HTTP** (`GET`, `POST`, `PATCH`, `PUT`, `DELETE`) dan format **JSON**.
- Membaca dan mengartikan simbol *syntax* PHP yang muncul di kode ChordCue (`$`, `->`, `::`, `public function`, type hint, nullable `?`, array `[]`, `foreach`).
- Membaca *syntax* JavaScript modern di ChordCue (`const`, `let`, `async`/`await`, `fetch`, arrow function `=>`, destructuring `{}`).

## Prasyarat

- Sudah membaca [01 — Pengenalan Proyek](01-pengenalan-proyek.md) agar paham konteks aplikasi ChordCue.

---

## 1. Pengenalan Konsep: Client, Server, HTTP, dan JSON

> **Analogi Restoran:**
> Bayangkan kamu (pengguna) duduk di meja makan sebagai **Client** (browser). Kamu tidak bisa langsung masuk ke dapur untuk mengambil bahan makanan di kulkas (**Database**). Sebagai gantinya, kamu menyampaikan pesanan ke pelayan (**Router & Controller** di server) menggunakan bahasa yang disepakati (**HTTP**). Dapur lalu menyiapkan pesanan: pelayan bisa membawakan sepiring makanan siap santap (**halaman HTML dari Blade**), atau membawakan kotak berisi data bahan mentah terbungkus rapi (**JSON**) agar kamu olah di meja (**JavaScript / Alpine.js**).

Di ChordCue, komunikasi HTTP memakai beberapa **method** yang punya arti berbeda:

| HTTP Method | Arti Singkat | Contoh Nyata di `routes/web.php` |
|---|---|---|
| `GET` | Mengambil / membaca halaman atau data | `GET /songs/1` (buka Player), `GET /songs/1/timeline` (ambil data JSON) |
| `POST` | Membuat data baru atau mengirim aksi baru | `POST /songs` (buat lagu baru), `POST /lines/1/placements` (taruh chord) |
| `PATCH` | Mengubah **sebagian** data yang sudah ada | `PATCH /songs/1/backing-track/offset` (ubah nilai offset saja) |
| `PUT` | Memperbarui data secara penuh (form HTML/update) | `PUT /chords/5` (simpan edit chord di Pustaka Chord) |
| `DELETE` | Menghapus data | `DELETE /songs/1` (hapus lagu), `DELETE /placements/9` (hapus chord di lirik) |

---

## 2. Peta Lokasi File Contoh untuk Bab Ini

> **Konvensi Penamaan Variabel (`NAMING_GUIDE.md`):** Seluruh variabel buatan sendiri di PHP, Blade, dan JavaScript/Alpine pada proyek ChordCue memakai **Bahasa Indonesia `camelCase`** (seperti `$lagu`, `$querySection`, `ambilTimeline()`, `sedangMemuat`), sedangkan nama bawaan **Laravel, kolom database, key JSON API, dan API browser** tetap **Bahasa Inggris** (`$request`, `loadMissing`, `visibility`, `audio_ready`, `fetch`, `AbortController`). Aturan lengkapnya ada di `NAMING_GUIDE.md` di root proyek.

| File Sumber Asli | Baris yang Dibedah | Konsep yang Dipelajari |
|---|---|---|
| `app/Http/Controllers/SongController.php` | Baris 31–55 | Class, method PHP, parameter, return type, `$`, `->`, `::`, array, `view()` |
| `resources/js/alpine/player.js` | Baris 338–371 | `async`/`await`, `AbortController`, `fetch()`, `try/catch`, `response.json()`, `Boolean()` |

---

## 3. Bedah Kode PHP Line-by-Line

Berikut potongan kode **asli** dari proyek:

**File:** `app/Http/Controllers/SongController.php`  
**Lokasi:** Baris 31–55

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
        return view('songs.player', [
            'lagu' => $lagu,
        ]);
    }
```

### Penjelasan Baris demi Baris

| Baris | Kode Asli | Arti Sederhana |
|---|---|---|
| 31 | `public function show(Song $lagu): View` | Mendefinisikan *method* `show` yang dapat dipanggil dari luar class (`public`), menerima 1 objek `$lagu` bertipe model `Song` (dari route binding `{lagu}`), dan wajib mengembalikan objek `View` (`: View`). |
| 34 | `Gate::authorize('view', $lagu);` | Memanggil method statis (`::`) `authorize` pada class `Gate`. Ini mengecek ke `SongPolicy::view()`: jika user tidak berhak melihat lagu privat, program langsung berhenti dan mengirim error HTTP `403`. |
| 37–49 | `$lagu->loadMissing([...]);` | Memakai panah objek (`->`) untuk memanggil method `loadMissing()` pada objek `$lagu`. Ia meminta Eloquent mengambil relasi (`artist`, `categories`, `sections`, `lines`, dan `placements.chord`) **jika belum dimuat**. |
| 40–48 | `'sections' => function ($querySection) { ... }` | Memasangkan kunci `'sections'` dengan fungsi anonim (*closure*) untuk mengurutkan `sections` berdasarkan `sequence`, `lines` berdasarkan `line_number`, serta memuat `placements.chord`. |
| 52–54 | `return view('songs.player', ['lagu' => $lagu]);` | Mengembalikan (`return`) hasil render template Blade `resources/views/songs/player.blade.php`, sambil menitipkan variabel `$lagu` ke dalam tampilan tersebut. |

### Kamus Syntax PHP Dasar yang Muncul

- **Tanda `$` (`$lagu`, `$queryBaris`):** Di PHP, **semua nama variabel wajib diawali tanda `$`**. Tanpa `$`, PHP mengiranya sebagai konstanta atau nama class.
- **Tanda `->` vs `::`:**
  - `->` (*object operator*) dipakai untuk memanggil milik **satu objek tertentu** yang sudah ada, contoh: `$lagu->title` (ambil judul lagu ini) atau `$lagu->loadMissing(...)`.
  - `::` (*scope resolution operator*) dipakai untuk memanggil **method statis milik class** secara langsung tanpa membuat objek dulu, contoh: `Gate::authorize(...)` atau `Chord::where(...)`.
- **Array asosiatif `['kunci' => 'nilai']`:** Kumpulan data berpasangan kunci-nilai. Di baris 53, `'lagu' => $lagu` artinya di file Blade nanti tersedia variabel bernama `$lagu`.
- **Nullable `?` (contoh `?User $pengguna` atau `?string`):** Tanda tanya di depan tipe data berarti nilainya **boleh `null` (kosong)** — misalnya `$pengguna` bernilai `null` saat pengunjung belum login (*guest*).
- **Perulangan `foreach`:** Mengulang setiap elemen di daftar secara berurutan, misalnya `foreach ($lagu->sections as $itemSection)` memproses satu per satu bagian lagu dari awal sampai akhir.

**Apa dampaknya jika diubah?**
- Jika baris 34 (`Gate::authorize('view', $lagu);`) dihapus, maka siapa pun (termasuk Guest) bisa membuka URL `/songs/5` walaupun lagu itu berstatus `private`!
- Jika baris 41 (`$querySection->orderBy('sequence');`) dihapus, urutan bagian lagu (*Intro, Verse, Chorus*) bisa tampil acak mengikuti urutan penyimpanan di database.

---

## 4. Bedah Kode JavaScript Line-by-Line

Sekarang lihat potongan kode asli dari sisi browser (frontend):

**File:** `resources/js/alpine/player.js`  
**Lokasi:** Baris 338–371

```js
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
                if (idPermintaan !== this.urutanPermintaanTimeline) {
                    return;
                }

                this.dataTimeline = dataRespons;
                this.tampilanKunciDasar = (dataRespons.song?.key && String(dataRespons.song.key).trim() !== '') ? dataRespons.song.key : '-';
                this.audioSiap = Boolean(dataRespons.audio_ready);
                this.jumlahChordMenunggu = Number(dataRespons.pending_chords || 0);
```

### Penjelasan Baris demi Baris

| Baris | Kode Asli | Arti Sederhana |
|---|---|---|
| 338 | `async ambilTimeline() {` | Membuat fungsi asinkron (`async`) bernama `ambilTimeline` di dalam komponen Alpine `playerChordSheet`. Kata kunci `async` mengizinkan kita memakai `await` di dalamnya. |
| 339–345 | `const idPermintaan = ++this.urutanPermintaanTimeline;` & `new AbortController()` | Membatalkan request `/timeline` sebelumnya jika user menekan transpose beberapa kali secara cepat (*rapid transpose*) dan memberi nomor urut agar respons lama tidak menimpa data terbaru. |
| 347–353 | `this.sedangMemuat = true;` ... | `this` merujuk ke objek Player saat ini. Baris ini menyalakan indikator loading dan mereset status *preload* serta flag kegagalan audio sebelumnya. |
| 355 | `try {` | Awal blok pengaman error: jika kode di dalam `try` gagal (mis. internet putus), program melompat ke blok `catch`, bukan crash diam-diam. |
| 356–358 | `const responsHttp = await fetch(\`/songs/${this.idLagu}/timeline?transpose=${this.transposeSaatIni}\`, { signal: pengendaliBatal.signal });` | `fetch(...)` mengirim HTTP GET ke server dengan `signal` dari `AbortController`. Backtick `` `...` `` (*template literal*) menyisipkan nilai variabel lewat `${...}`. Kata kunci `await` menunggu balasan server selesai tanpa membekukan halaman web. |
| 359–361 | `if (!responsHttp.ok) { throw new Error(...); }` | Jika status HTTP bukan sukses (mis. 403 atau 500), `responsHttp.ok` bernilai `false`, sehingga kita sengaja melempar error agar ditangani `catch`. |
| 363–366 | `const dataRespons = await responsHttp.json(); if (idPermintaan !== this.urutanPermintaanTimeline) { return; }` | Mengubah teks JSON balasan dari server menjadi objek JavaScript, lalu memastikan request ini masih yang paling baru sebelum menimpa state. |
| 369 | `this.tampilanKunciDasar = (dataRespons.song?.key && ...) ? dataRespons.song.key : '-';` | Operator `?.` (*optional chaining*) membaca `key` dengan aman tanpa error meski `dataRespons.song` belum ada. Tanda `? ... : ...` (*ternary*) memilih nilai kiri jika benar, atau `'-'` jika kosong. |

### Kamus Syntax JavaScript Dasar

- **`const` vs `let`:** `const` membuat variabel yang tidak akan di-assign ulang (paling sering dipakai); `let` dipakai untuk nilai yang memang akan berubah (mis. penghitung loop `for (let i = 0; ...)`).
- **Promise, `async`, dan `await`:** Mengambil data dari jaringan butuh waktu. `fetch()` mengembalikan **Promise** (janji bahwa data akan datang nanti). `await` menunda baris berikutnya sampai janji itu selesai terpenuhi.
- **DOM & Event:** **DOM** (*Document Object Model*) adalah struktur tag HTML di browser (`<button>`, `<div>`, `<span>`). Saat user mengklik tombol Putar, browser memicu **event** `click` yang menjalankan fungsi JS `putar()`.

---

## 5. Simulasi Alur Nyata: Mengubah Transpose +1 di Player

1. **Aksi pengguna:** Di `/songs/1`, kamu mengklik tombol `+1` (*Naikkan 1 semitone*).
2. **Event frontend:** Blade memanggil `@click="geserTranspose(1)"` → memanggil `aturTranspose(1)` di `player.js` baris 623–631 → mengubah `this.transposeSaatIni = 1` → memanggil `ambilTimeline()`.
3. **Request HTTP:** `fetch('/songs/1/timeline?transpose=1')` dikirim ke server.
4. **Pemrosesan server:** Laravel memanggil `SongTimelineController::show()` → menggeser seluruh chord (+1 semitone), mengembalikan JSON (`{ "transpose": 1, "audio_ready": true, "sections": [...] }`).
5. **Tampilan di browser:** Baris 363–371 di `player.js` menyimpan `dataRespons` ke `this.dataTimeline`, sehingga Alpine otomatis memperbarui teks chord di layar dari `C` menjadi `C#`.

---

## 6. Error & Debugging Dasar

- **Jika muncul error JS di Console Browser (`Uncaught SyntaxError` atau `TypeError: Cannot read properties of undefined`):**
  1. Buka Chrome DevTools (`F12`) → tab **Console** untuk melihat baris file yang bermasalah.
  2. Buka tab **Network** → filter **Fetch/XHR** → klik request `/timeline` → periksa tab **Response** dan **Status Code** (`200`, `403`, `422`, atau `500`).
- **Jika muncul error PHP / `500 Internal Server Error`:**
  1. Periksa berkas `storage/logs/laravel.log` di bagian paling bawah untuk melihat pesan error dan nomor baris file PHP yang tepat.

---

## 7. Latihan Praktik & Kuis

### Latihan Praktik
1. **Dasar:** Buka `app/Http/Controllers/ChordController.php` baris 110–130. Catat parameter method `update()` (beserta ada/tidaknya return type hint eksplisit) dan nama variabel yang diawali `$`.
2. **Menengah:** Buka `resources/js/alpine/editor-shared.js` baris 141–171 (`kirimPermintaanJson`). Temukan di baris berapa `fetch(...)` dipanggil dan header apa saja yang dikirim ke server.

### Kuis Pemahaman
1. Apa perbedaan utama antara `$lagu->sections` (panah tunggal `->`) dan `Song::where(...)` (titik dua ganda `::`)?
2. Mengapa `ambilTimeline()` di `player.js` menggunakan `async` dan `await`?
3. Apa fungsi `?.` pada ekspresi `dataRespons.song?.key` di JavaScript?

#### Kunci Jawaban & Pembahasan
1. `->` mengakses properti/method dari **objek instance** `$lagu`, sedangkan `::` memanggil method statis langsung pada **class** `Song` (query builder statis Eloquent).
2. Karena `fetch()` bekerja secara asinkron (menunggu respons jaringan dari server). Dengan `async/await`, kode menunggu respons JSON tanpa membuat browser macet (*freeze*).
3. *Optional chaining* (`?.`) mencegah *runtime error* jika `dataRespons.song` bernilai `null` atau `undefined` — hasilnya langsung `undefined` alih-alih melempar `TypeError`.

---

## Rangkuman & Checklist

- Browser (*client*) dan Laravel (*server*) bertukar HTML penuh (Blade) dan data terstruktur (JSON via `fetch`).
- Kode PHP memakai `$` untuk variabel, `->` untuk objek, `::` untuk method statis, dan type hint untuk keamanan tipe.
- Kode JavaScript memakai `async/await` dengan `try/catch` untuk memanggil API JSON dan memperbarui state UI.
- **Lanjut ke:** [03 — Teknologi yang Digunakan](03-teknologi-yang-digunakan.md).

- [ ] Saya dapat membedakan `GET`, `POST`, `PATCH`, `PUT`, dan `DELETE`.
- [ ] Saya memahami arti `public function`, `$`, `->`, `::`, dan `: View` di PHP.
- [ ] Saya memahami cara kerja `async`, `await`, dan `fetch()` di JavaScript.
