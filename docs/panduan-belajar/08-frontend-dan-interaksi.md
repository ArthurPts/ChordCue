# 08 — Frontend dan Interaksi (Blade, Tailwind Tokens, Alpine.js, Web Audio)

## Tujuan Pembelajaran

Setelah mempelajari bab ini, kamu mampu:

- Menjelaskan bagaimana template **Blade** mengirimkan data PHP ke **Alpine.js** (misalnya lewat `@js(...)`).
- Memahami sistem tema gelap **"Stage & Tape Deck"** di `resources/css/tokens.css`, `tailwind.config.js`, dan `resources/css/app.css`.
- Membedah kode `editor-shared.js` baris demi baris (`kirimPermintaanJson`, `simpanMetadata`, `ubahPratinjauAudio`, `simpanOffset`) dan memahami mengapa file ini dipakai bersama oleh Simple Editor & Beat Editor.

## Prasyarat

- Memahami komunikasi HTTP & `async/await` ([Bab 02](02-fondasi-pemrograman.md)) serta Controller backend ([Bab 07](07-backend-dan-routing.md)).

---

## 1. Pengenalan Konsep: Bagaimana HTML Server Bertemu JavaScript Reaktif?

> **Analogi Panggung Teater:**
> **Blade** adalah kru tata panggung yang menyiapkan seluruh properti, naskah lirik awal, dan daftar lagu di atas panggung sebelum tirai dibuka. Begitu tirai dibuka (halaman selesai dimuat di browser), **Alpine.js** menjadi dalang yang mengatur perpindahan lampu, modal pop-up, pencarian chord langsung, dan pengiriman pesan AJAX ke belakang panggung (`fetch`), sementara **Web Audio Engine** (`audio-engine.js`) menjadi operator sound system dengan ketukan super presisi.

---

## 2. Peta Lokasi File Frontend

| File | Peran |
|---|---|
| `resources/views/layouts/app.blade.php` & `guest.blade.php` | Kerangka HTML (`lang="id"`, tag `<meta name="csrf-token">`, pemuat `@vite(...)`, navbar) |
| `resources/css/tokens.css` & `app.css` | Variabel warna/font/radius tema gelap + custom `.ui-progress` dan `.ui-slider` |
| `tailwind.config.js` | Whitelist token Tailwind (warna, spacing, radius `8/10/12/999px`) |
| `resources/js/app.js` | Pendaftaran global `Alpine.data('playerChordSheet' / 'editorSimple' / 'editorBeat')` |
| `resources/js/alpine/editor-shared.js` | *Mixin* bersama Simple & Beat Editor (metadata, upload audio, preview audio, offset) |
| `resources/js/alpine/simple-editor.js` & `beat-editor.js` | State & *drag-and-drop* masing-masing editor |
| `resources/js/alpine/player.js` | State UI halaman Player, polling audio, kontrol BPM/transpose/mute |
| `resources/js/audio/audio-engine.js` | Mesin Web Audio API (independen dari Alpine) |
| `resources/js/player/auto-scroll.js` | Pengguliran layar otomatis tersinkronisasi ke `MesinAudio.ambilCuplikanJam()` |

---

## 3. Sistem Desain Visual: Tailwind Whitelist & CSS Tokens

Perhatikan sesuatu yang unik di `tailwind.config.js`: konfigurasi proyek **mengganti** `theme` secara langsung (bukan hanya `extend`), sehingga warna bawaan Tailwind seperti `bg-gray-800` atau sudut `rounded-xl` **tidak tersedia** agar tampilan terkunci konsisten pada tema gelap **"Stage & Tape Deck"**:

- **Palet warna utama (`resources/css/tokens.css` L13–33):**
  - Kanvas utama `bg-base` (`#0A0F1A`) → 60% area halaman.
  - Permukaan kartu/modal `bg-surface-1` (`#111826`), input/filter `bg-surface-2` (`#182133`), elemen terangkat `bg-surface-3` (`#212C42`), garis batas `border-subtle` (`#2A3752`).
  - Aksen primer `bg-accent` / `text-accent` (`#5B8DEF`) dengan teks kontras `text-accent-on` (`#0A0F1A`).
- **Tipografi & Radius:** `font-sans` untuk teks UI dan `font-mono` untuk metrik musik (BPM, birama, chord, fret); sudut hanya `rounded-sm` (`8px`), `rounded-md` (`10px`), `rounded-lg` (`12px`), dan `rounded-full` (`999px`).
- **Custom Slider & Progress (`resources/css/app.css` L45–104):** Slider BPM pada Player menumpuk `<input type="range" class="ui-slider">` transparan tepat di atas elemen `<progress class="ui-progress">`, sehingga panjang batang berwarna di bawah thumb selalu presisi tanpa *inline CSS* `style="width: ...%"`.

---

## 4. Bedah Kode Line-by-Line: Jembatan Blade → Alpine (`editor-shared.js`)

### A. Menggabungkan State Bersama (`gabungMixinEditor`) — `resources/js/alpine/editor-shared.js` L14–19

```js
export function gabungMixinEditor(objekDasar, objekEkstensi) {
    const hasilGabung = {};
    Object.defineProperties(hasilGabung, Object.getOwnPropertyDescriptors(objekDasar));
    Object.defineProperties(hasilGabung, Object.getOwnPropertyDescriptors(objekEkstensi));
    return hasilGabung;
}
```

- **Mengapa tidak cukup `Object.assign(objekDasar, objekEkstensi)`?**
  Di JavaScript, `Object.assign` mengevaluasi properti **`get ...()`** (seperti `get beatPerBar()` di `beat-editor.js`) sekali saja dan mengubahnya jadi nilai statis! Dengan `Object.getOwnPropertyDescriptors`, *getter* dinamis milik Simple Editor dan Beat Editor tetap reaktif setiap kali state berubah.

### B. Helper AJAX CSRF-Safe (`kirimPermintaanJson`) — `resources/js/alpine/editor-shared.js` L141–171

```js
        async kirimPermintaanJson(urlTujuan, metodeHttp, isiPermintaan = null, apakahFormData = false) {
            const daftarHeader = {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': this.tokenCsrf,
            };

            const opsiPermintaan = {
                method: metodeHttp,
                headers: daftarHeader,
                credentials: 'same-origin',
            };

            if (isiPermintaan !== null) {
                if (apakahFormData) {
                    opsiPermintaan.body = isiPermintaan;
                } else {
                    daftarHeader['Content-Type'] = 'application/json';
                    opsiPermintaan.body = JSON.stringify(isiPermintaan);
                }
            }

            const responsHttp = await fetch(urlTujuan, opsiPermintaan);
            let dataRespons = {};
            try {
                dataRespons = await responsHttp.json();
            } catch (galat) {
                dataRespons = {};
            }

            return { status: responsHttp.status, ok: responsHttp.ok, data: dataRespons };
        },
```

| Baris | Kode | Penjelasan Pemula |
|---|---|---|
| 142–145 | `'X-CSRF-TOKEN': this.tokenCsrf` | Laravel memblokir setiap request `POST/PATCH/DELETE` tanpa token CSRF yang cocok. Token ini dibaca dari `<meta name="csrf-token">` di `layouts/app.blade.php`. |
| 153–159 | `if (apakahFormData) { opsiPermintaan.body = isiPermintaan; } else { ... JSON.stringify(isiPermintaan); }` | Saat mengunggah file MP3 (`simpanMetadata`), kita kirim `FormData` **tanpa** menuliskan header `Content-Type` manual agar browser otomatis mengisi boundary `multipart/form-data`. Saat kirim data teks/angka (seperti placement), kita ubah jadi JSON string. |
| 162–168 | `try { dataRespons = await responsHttp.json(); } catch ...` | Pengaman bila server mengembalikan HTML error (mis. `500`) alih-alih JSON sehingga tidak melempar error parsing yang tidak tertangkap. |

### C. Penanganan Promise Preview Audio & Baseline Offset (`editor-shared.js` L264–267 & L294–309)

```js
// L264-267 (setelah simpanMetadata sukses):
if (dataRespons.song.backing_track_offset !== undefined && dataRespons.song.backing_track_offset !== null) {
    this.inputOffset = Math.max(0, Number(dataRespons.song.backing_track_offset)).toFixed(3);
    this.offsetAwalTersimpan = Math.max(0, Number(dataRespons.song.backing_track_offset));
}

// L294-309 (ubahPratinjauAudio):
async ubahPratinjauAudio() {
    const elemenAudio = this.$refs.elemenAudioBacking;
    if (!elemenAudio || !this.urlBackingTrack) return;
    if (elemenAudio.paused) {
        try {
            await elemenAudio.play();
            this.audioSedangPutar = true;
        } catch (galat) {
            this.audioSedangPutar = false;
            this.galatAudio = 'Pratinjau audio tidak dapat diputar. Periksa format atau izin browser.';
        }
    } else {
        elemenAudio.pause();
        this.audioSedangPutar = false;
    }
},
```

- **Perbaikan bug (29 Nov 2026):**
  1. Sebelumnya `offsetAwalTersimpan` hanya diisi saat halaman pertama dimuat, sehingga tombol **Reset** offset mengembalikan ke nilai lama meski user baru saja menyimpan offset baru. Sekarang diperbarui di `simpanMetadata()` (L266) dan `simpanOffset()` (L447).
  2. Browser modern mengembalikan **Promise** dari `elemenAudio.play()`; dengan `async/await` + `try/catch`, penolakan autoplay atau error file audio tidak membuat tombol preview macet di status "sedang diputar".

---

## 5. Simulasi Interaksi Frontend: Dari Klik User ke Perubahan UI

1. Pada `resources/views/chords/index.blade.php` (L13–20), halaman menyimpan state inline Alpine `chordTerpilih` dan method `pilihChord(itemChord)`.
2. Ketika pengguna mengklik salah satu `<x-chords.chord-card>` (`resources/views/components/chords/chord-card.blade.php` L6–11), directive `@click="pilihChord({ id, name, pronunciation, diagram_url })"` mengubah `chordTerpilih` di memori browser tanpa request ulang ke server!
3. Panel pratinjau sticky di sebelah kanan (`chords/index.blade.php` L150–182) yang terikat ke `x-text="chordTerpilih ? chordTerpilih.name : '—'"`, `x-text="chordTerpilih ? chordTerpilih.pronunciation : ''"`, dan `:src="chordTerpilih.diagram_url || ..."` otomatis berganti seketika.

---

## 6. Error & Debugging Frontend

- **Alpine `ReferenceError` / komponen tidak aktif:** Pastikan nama pada `x-data="namaKomponen(...)"` persis sama dengan pendaftaran di `resources/js/app.js` dan Vite sudah di-build (`npm.cmd run build`).
- **Sinkronisasi offset antar-halaman Editor → Player:** Karena Editor dan Player adalah halaman navigasi penuh yang terpisah, nilai offset terbaru disimpan ke database lewat `PATCH /songs/{lagu}/backing-track/offset` lalu dimuat ulang saat membuka Player (`GET /songs/{lagu}/timeline`). *(Catatan: `player.blade.php` L40 juga menyediakan listener `@backing-track-offset-updated.window="aturOffset($event.detail.offset)"` bila suatu saat dipicu event kustom dalam halaman yang sama.)*

---

## 7. Latihan & Kuis

### Latihan
1. Buka `resources/views/layouts/app.blade.php` baris 1–33 dan temukan tag `<meta name="csrf-token">` serta pemanggilan `@vite(...)`.
2. Buka `resources/views/components/chords/create-chord-modal.blade.php` dan temukan bagaimana input pelafalan membersihkan simbol selain huruf, angka, dan spasi di sisi klien.

### Kuis
1. Mengapa `tailwind.config.js` di ChordCue menghapus kelas warna bawaan Tailwind dan menggantinya dengan token seperti `bg-surface-1` dan `text-ink`?
2. Mengapa method `simpanMetadata()` di `editor-shared.js` mengirim `POST` dengan field `_method = PATCH` alih-alih langsung method HTTP `PATCH`?

#### Kunci Jawaban
1. Untuk menjaga konsistensi mutlak desain tema gelap "Stage & Tape Deck" (`tokens.css` & `01-docs/design-system/DESIGN_GUIDE.md`) dan mencegah munculnya warna arbitrer atau kontras teks yang gagal uji AA.
2. Karena di PHP/Laravel, request HTTP `PATCH` dengan body `multipart/form-data` (untuk unggahan file MP3) tidak diparse otomatis oleh PHP seperti `POST`; mengirim `POST` dengan `_method=PATCH` (*method spoofing* standar Laravel) memungkinkan unggahan file tetap berjalan ke rute `PATCH /songs/{lagu}`.

---

## Rangkuman & Checklist

- Blade menyiapkan struktur halaman & `@js(...)`; Alpine mengendalikan reaktivitas UI dan komunikasi AJAX `fetch()` ber-CSRF; modul Vanilla JS (`audio-engine.js`, `auto-scroll.js`) mengelola timing presisi.
- **Lanjut ke:** [09 — Audit Fitur Aplikasi](09-audit-fitur-aplikasi.md) dan modul fitur di [fitur/index.md](fitur/index.md).

- [ ] Saya mengerti cara `@vite`, `tokens.css`, dan `tailwind.config.js` bekerja bersama.
- [ ] Saya dapat membaca fungsi `kirimPermintaanJson()` dan memahami kapan memakai `FormData` vs JSON.
- [ ] Saya memahami peran `gabungMixinEditor` dalam mempertahankan *getter* reaktif Alpine.
