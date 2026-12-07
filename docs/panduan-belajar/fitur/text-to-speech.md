# Fitur 7 — Text-to-Speech (`PronunciationGenerator` & `edge-tts`)

## Tujuan Pembelajaran

Setelah mempelajari modul ini, kamu mampu:

- Menelusuri seluruh kamus dan aturan pelafalan chord Bahasa Indonesia di `config/pronunciation.php` dan algoritma `PronunciationGenerator`.
- Memahami bagaimana `GenerateChordAudio` menjalankan pustaka PHP native `afaya/edge-tts` (`andresayac/edge-tts-php`, driver bawaan `php`) serta fallback opsional CLI Python (`TTS_DRIVER=python`) lewat Laravel Queue, menamai berkas MP3 dengan aman, menangani retry/timeout, dan memperbarui `chords.file_path`.
- Menggunakan tiga perintah Artisan operasional (`serve:all`, `chords:generate-audio`, `chords:regenerate-pronunciation`) serta `php artisan queue:retry`.

## Prasyarat

- Memahami model `Chord` ([Bab 05](../05-database-dan-relasi.md)) dan arsitektur Queue ([Bab 04](../04-arsitektur-dan-struktur-proyek.md)).

---

## 1. Pengenalan Konsep: Dari Simbol `"F#m7b5"` Menjadi Berkas `fkresm7b5.mp3`

> **Analogi Penerjemah & Penyiar Studio:**
> Mesin suara Microsoft (`edge-tts` dengan suara `id-ID-ArdiNeural`) tidak mengerti notasi musik seperti `"F#m7b5"` atau `"E/G#"` — jika dikirim langsung, ia bisa membacanya *"ef pagar em tujuh be lima"*. Oleh karena itu, **`PronunciationGenerator`** bertindak sebagai penerjemah naskah yang mengubah simbol musik menjadi teks Bahasa Indonesia alami (*"Fis minor tujuh mol lima"*, *"E on Gis"*), lalu **`GenerateChordAudio`** mengirim naskah tersebut ke penyiar `edge-tts` di ruang rekaman latar belakang (*queue worker*) dan menyimpan hasil suaranya sebagai file MP3 permanen.

---

## 2. Peta Lokasi File

| Path | Baris Kunci | Fungsi |
|---|---|---|
| `config/pronunciation.php` | L11–185 | Kamus lengkap nada, aksidental, simbol kualitas, angka, split numbers, dan `tts_respelling` |
| `app/Services/PronunciationGenerator.php` | L48–506 | Mesin pembuat teks pelafalan (*greedy longest-match*) + lapisan opsional `applyTtsRespelling()` |
| `config/tts.php` | L11–97 | Pengaturan `TTS_ENABLED`, `TTS_DRIVER` (`php`/`python`), `TTS_VOICE`, `TTS_RATE`, `TTS_TRIES`, `TTS_TIMEOUT`, `TTS_DISK`, serta override protokol opsional |
| `app/Jobs/GenerateChordAudio.php` | L24–265 | Job `ShouldQueue, ShouldBeUnique` (`$uniqueFor = 120`): penamaan file aman (`fileName`), sintesis PHP native `afaya/edge-tts` (`synthesizeViaPhpPackage`), fallback Python CLI (`synthesizeViaPythonCli`), simpan ke disk Laravel & DB |
| `app/Console/Commands/ServeAllCommand.php` | L17–127 | Menjalankan `serve` + `queue:listen` dengan `.env` segar |
| `app/Console/Commands/GenerateChordAudioCommand.php` | L9–52 | `php artisan chords:generate-audio [--force] [--sync]` |
| `app/Console/Commands/RegenerateChordPronunciationCommand.php` | L15–115 | `php artisan chords:regenerate-pronunciation [--dry-run|--apply]` |

---

## 3. Diagram Alur Queue TTS (Dengan `QUEUE_CONNECTION=database`)

```mermaid
flowchart TD
    Trigger["Pemicu: Admin Tambah/Edit Chord,<br/>Transpose Player, ChordSeeder, atau chords:generate-audio"] --> Dispatch["GenerateChordAudio::dispatch($idChord, $paksaBuatUlang)"]
    Dispatch --> JobsTable[("Tabel jobs (MySQL)")]
    JobsTable --> Worker["Queue Worker (php artisan serve:all / queue:work)"]
    Worker --> CheckFile{"file_path ada & file fisik ada<br/>(kecuali $paksaBuatUlang=true)?"}
    CheckFile -->|"Ya"| Skip["Selesai tanpa memanggil edge-tts"]
    CheckFile -->|"Tidak"| Fmt["Ambil chords.pronunciation -> formatTextForTts() (aug -> augg)"]
    Fmt --> Synth["Sintesis MP3 via afaya/edge-tts PHP native (atau fallback CLI Python) -> Storage::disk()->put()"]
    Synth --> Verify{"Sukses & ukuran > 0 byte?"}
    Verify -->|"Ya"| SaveDB["Update chords.file_path + hapus file lama jika berubah"]
    Verify -->|"Tidak (maks 3x, backoff 5s, 20s)"| Failed[("Tabel failed_jobs -> bisa php artisan queue:retry all")]
```

---

## 4. Bedah Kode Line-by-Line

### A. Pembentukan Teks Pelafalan (`app/Services/PronunciationGenerator.php` L48–88)

```php
    public function generate(string $namaChord): string
    {
        $teksBersih = trim($namaChord);
        if ($teksBersih === '') {
            return '';
        }

        $configAktif = $this->loadConfig();

        // 1. Cek pemisahan slash bass chord (contoh: 'C#/D', 'G/Bb', 'F#m7/C#')
        // Catatan: '6/9' bukan slash bass chord karena setelah '/' berupa angka, bukan nada [A-G]
        $chordUtama = $teksBersih;
        $bagianBas = null;

        if (preg_match('/^(.*?)\/([A-G][#b♯♭]?)$/u', $teksBersih, $cocokGarisMiring)) {
            $chordUtama = $cocokGarisMiring[1];
            $bagianBas = $cocokGarisMiring[2];
        }

        $daftarToken = [];

        // 2. Parse nada akar (root note) dan aksidental pada main chord
        if (preg_match('/^([A-G])([#b♯♭]?)(.*)$/u', $chordUtama, $cocokNadaDasar)) {
            $hurufNadaDasar = $cocokNadaDasar[1];
            $aksidentalNadaDasar = $cocokNadaDasar[2];
            $akhiranChord = $cocokNadaDasar[3];

            $daftarToken[] = $this->buildNoteToken($hurufNadaDasar, $aksidentalNadaDasar, $configAktif);

            // 3. Parse bagian suffix (kualitas, ekstensi, alterasi, angka)
            if (trim($akhiranChord) !== '') {
                $daftarTokenAkhiran = $this->tokenizeSuffix($akhiranChord, $configAktif);
                foreach ($daftarTokenAkhiran as $token) {
                    $daftarToken[] = $token;
                }
            }
        }
```

- **Aturan penting dari `config/pronunciation.php`:**
  1. **Nada Akar & Bass:** Konsonan (`B, C, D, F, G`) digabung (`C#` → `Cis`, `Bb` → `Bes`); vokal (`A, E`) dipisah spasi via `spaced_accidental_notes` (`A#` → `A is`, `Eb` → `E es`, `Ab` → `A es`).
  2. **Suffix *Greedy Longest-Match*:** `major`/`maj` dicocokkan lebih dulu daripada `m`; angka `6/9` dan `69` dipecah menjadi `'enam sembilan'`; `-` setelah angka (mis. `C7-5`) dibaca `'mol'`, sedangkan `-` setelah nada akar (mis. `C-7`) dibaca `'minor'`; aksidental di tengah suffix memakai `'kres'` dan `'mol'` (mis. `F#m7b5` → `'Fis minor tujuh mol lima'`).
  3. **Lapisan Fonetik TTS (`applyTtsRespelling`, L123–157):** `config/pronunciation.php` mengaktifkan `'aug' => 'augg'` **hanya saat audio disintesis**, sehingga tampilan teks `"aug"` di tabel database dan Pustaka Chord tetap bersih.

### B. Penamaan File Aman & Eksekusi Sintesis (`app/Jobs/GenerateChordAudio.php` L61–230)

```php
    public static function fileName(string $namaChord): string
    {
        // "F#m" -> "fkresm", "Bb" -> "bb", "D/F#" -> "donfkres", "G/B" -> "gonb" (cegah bentrok "Gb")
        return Str::of($namaChord)
            ->replace(['#', '♯'], 'kres')
            ->replace('/', 'on')
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '')
            ->toString();
    }
```

- **Mengapa tidak langsung memakai `Str::slug($namaChord)`?**
  Jika `#` dihapus begitu saja oleh slug, `C` dan `C#` akan sama-sama menghasilkan `c.mp3`! Dan jika `/` dihapus begitu saja, slash chord `G/B` akan menghasilkan `gb.mp3` yang bentrok dengan chord **Gb** (`Gb`)! Mengganti `#` → `kres` dan `/` → `on` menjamin setiap chord punya nama berkas `.mp3` yang unik dan aman di Windows/Linux (`g/b` → `gonb.mp3`, `gb` → `gb.mp3`).
- **Catatan perilaku `sync` vs `database` (L109–112):** Di `database` queue, Laravel Worker yang mengulang hingga 3 kali (`backoff() = [5, 20]` detik) lalu mencatat kegagalan ke `failed_jobs`. Jika env diset ke `sync`, baris 109–112 (`$apakahBerjalanDiWorker` & `$maksPercobaan`) menjalankan loop retry internal di dalam satu proses agar tetap mencoba `tts.tries` kali.

---

## 5. Perintah Artisan Terkait Audio & Pelafalan

```powershell
# Menjalankan web server + worker antrean TTS sekaligus (membaca ulang .env)
php artisan serve:all

# Mengisi audio MP3 untuk semua chord yang kolom file_path-nya masih NULL
php artisan chords:generate-audio

# Membuat ulang semua audio (termasuk yang sudah punya file) secara langsung tanpa queue
php artisan chords:generate-audio --force --sync

# Melihat pratinjau pembaruan teks pelafalan jika config/pronunciation.php diubah
php artisan chords:regenerate-pronunciation
php artisan chords:regenerate-pronunciation --apply

# Menjalankan ulang job TTS yang gagal dari tabel failed_jobs
php artisan queue:retry all
```

---

## 6. Error & Debugging

- **HTTP 429 (*Too Many Requests*) saat generate massal:** Layanan Microsoft Edge TTS menerapkan batas frekuensi permintaan per IP. Mode antrean (`QUEUE_CONNECTION=database`) otomatis menjadwalkan ulang dengan `backoff() = [5, 20]` detik, sementara mode `chords:generate-audio --sync` menerapkan jeda 600 ms antar chord dan jeda percobaan ulang internal bila menerima 429.
- **Fallback darurat ke Python CLI (`TTS_DRIVER=python`):** Jika protokol `afaya/edge-tts` bermasalah sebelum rilis paket baru, kamu dapat menyetel override `TTS_WSS_URL` / `TTS_SEC_MS_GEC_VERSION`, atau beralih sementara ke `TTS_DRIVER=python` (`GenerateChordAudio::processEnv()` menyuntikkan `SystemRoot`, `SYSTEMROOT`, dan `WINDIR` di Windows).
- **Audio chord tidak kunjung terisi saat tambah chord:** Pastikan `TTS_ENABLED=true` di `.env`, ekstensi PHP `json` & `openssl` aktif, dan `php artisan serve:all` (worker) berjalan jika `QUEUE_CONNECTION=database`.

---

## 7. Latihan & Kuis

### Latihan
1. Jalankan `php artisan chords:regenerate-pronunciation` (tanpa `--apply`) di terminal dan amati tabel pratinjau *dry-run* yang ditampilkan.
2. Uji `PronunciationGenerator` lewat unit test: `php artisan test tests/Unit/PronunciationGeneratorTest.php`.

### Kuis
1. Mengapa fungsi `applyTtsRespelling()` (`aug -> augg`) tidak dipanggil di dalam `PronunciationGenerator::generate()`?
2. Mengapa `GenerateChordAudio::fileName('E/G#')` menghasilkan `eongkres`?

#### Kunci Jawaban
1. Agar teks yang disimpan ke kolom `chords.pronunciation` dan ditampilkan ke pengguna di Pustaka Chord tetap ejaan wajar (`aug`), sementara ejaan `augg` hanya dikirim ke mesin suara `edge-tts` agar pengucapannya terdengar tepat.
2. `#` diganti `kres` (`E/Gkres`), `/` diganti `on` (`EonGkres`), lalu `lower()` mengubahnya menjadi `eongkres` → `chords/audio/eongkres.mp3`.

---

## Rangkuman & Checklist

- `PronunciationGenerator` menerjemahkan notasi chord ke Bahasa Indonesia murni dari `config/pronunciation.php`, disertai lapisan `tts_respelling` khusus suara TTS.
- `GenerateChordAudio` menyintesis MP3 via `edge-tts` secara aman, anti-bentrok nama file, dan dapat dipantau/dipulihkan lewat Artisan CLI.

- [ ] Saya dapat menjelaskan mengapa `A#` dibaca `"A is"` sedangkan `C#` dibaca `"Cis"`.
- [ ] Saya memahami tujuan `fileName()` mengganti `#` → `kres` dan `/` → `on`.
- [ ] Saya mengerti cara kerja antrean `jobs`, `failed_jobs`, `serve:all`, dan `chords:generate-audio`.
