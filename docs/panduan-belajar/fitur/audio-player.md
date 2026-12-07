# Fitur 6 — Audio Player, Penjadwalan Web Audio & *Auto-Scroll*

## Tujuan Pembelajaran

Setelah mempelajari modul ini, kamu mampu:

- Menjelaskan arsitektur *multi-track* Web Audio API di `resources/js/audio/audio-engine.js` (`AudioContext`, `GainNode`, `OscillatorNode`, `AudioBufferSourceNode`).
- Membedah algoritma penjadwalan waktu: `hitungAnchorWaktu()`, persiapan awal chord pertama `sesuaikanAnchorPersiapanAwal()` ($T_{\text{persiapan}} = \max(B, D_1 + M)$), `ukurAkhirUcapan()` (*RMS speech-end detection*), dan `hitungWaktuJadwalChord()`.
- Memahami kebijakan ketahanan aset (*graceful degradation* saat preload/decode TTS maupun *backing track*) di `MesinAudio` dan `playerChordSheet`.
- Memahami cara kerja `PengendaliGulirOtomatis` berbasis `requestAnimationFrame` dan penonaktifan otomatis saat user menggulir manual.

## Prasyarat

- Memahami komunikasi `fetch()` dan `async/await` ([Bab 02](../02-fondasi-pemrograman.md)) serta endpoint `/timeline` ([fitur/timeline-dan-beat.md](timeline-dan-beat.md)).

---

## 1. Pengenalan Konsep: Mengapa Tidak Memakai `<audio>` Biasa untuk Metronom & Aba-Aba?

> **Analogi Konduktor Orkestra dengan Jam Atom:**
> Jika kamu memakai `setTimeout()` atau tiga tag `<audio>` HTML terpisah, timer browser bisa meleset puluhan milidetik setiap kali tab sibuk menggambar tampilan — akibatnya metronom akan terasa goyah (*clock drift*) dan ucapan *"G minor"* bisa telat masuk!
> Sebaliknya, **Web Audio API** memiliki jam perangkat keras sendiri (`AudioContext.currentTime`) yang berjalan langsung di utas pemrosesan suara (*audio thread*) komputer. Di ChordCue, kita menyalakan `AudioContext` saat tombol **Putar** diklik, lalu menitipkan jadwal bunyi ke masa depan (`source.start(scheduleTime)`) agar ketukan metronom, aba-aba chord, dan *backing track* menyatu persis hingga hitungan milidetik.

---

## 2. Peta Lokasi File

| Path | Baris Kunci | Tanggung Jawab |
|---|---|---|
| `resources/views/songs/player.blade.php` | L1–531 | HTML Player, *Tape Deck* HUD sticky, tombol kontrol, slider `.ui-slider`, pembacaan `config('chordcue.*')` |
| `resources/js/alpine/player.js` | L1–824 | Komponen Alpine `playerChordSheet`: fetch `/timeline`, polling kesiapan audio, status UI, wrapper `MesinAudio` & `PengendaliGulirOtomatis` |
| `resources/js/audio/audio-engine.js` | L1–1111 | Mesin Web Audio murni (`MesinAudio`, tanpa Alpine): RMS, anchor timing, preload, decode, jadwal bunyi, loop visual |
| `resources/js/player/auto-scroll.js` | L1–651 | Gulir otomatis monotonik per baris visual mengikuti jam `MesinAudio.ambilCuplikanJam()` |
| `config/chordcue.php` | L24–61 | `cue_margin_ms` (`1000`), `speech_silence_threshold_db` (`-40.0`), `chord_cue_trim_ms` (`0`), polling `3s`/`60s` |

---

## 3. Diagram Alur Lengkap Halaman Player (`Play → Stop`)

```mermaid
flowchart TD
    Open["User buka /songs/{lagu}"] --> Fetch["ambilTimeline() -> GET /songs/{lagu}/timeline?transpose=N"]
    Fetch --> Ready{"audio_ready dari server?"}
    Ready -->|"false (worker masih proses TTS)"| Poll["mulaiPollingAudio() tiap 3 dtk, maks 60 dtk"]
    Poll -->|"audio_ready = true atau timeout 60 dtk"| Preload["pramuatAset() -> pramuatAsetTimeline() unduh MP3 ke ArrayBuffer"]
    Ready -->|"true"| Preload
    Preload --> Degrade["Gagal fetch/decode TTS atau backing track hanya menonaktifkan jalur terkait"]
    Degrade --> EnablePlay["Status siap diputar (atau degradasi anggun) -> Tombol Putar aktif"]
    EnablePlay --> ClickPlay["User klik Putar -> inisialisasiKonteks() & pastikanBufferTerdekode()"]
    ClickPlay --> Anchors["hitungAnchorWaktu() + sesuaikanAnchorPersiapanAwal()"]
    Anchors --> Schedule["Jadwalkan Metronom + Backing Track + Suara Chord TTS"]
    Schedule --> Loops["Visual RAF loop + PengendaliGulirOtomatis"]
    Loops -->|"Sampai akhir bar atau klik Berhenti"| Stop["mesinAudio.hentikan() & pengendaliGulir.hentikan() -> Reset UI"]
```

---

## 4. Bedah Kode Line-by-Line: Mesin Audio (`audio-engine.js`)

### A. Mengukur Akhir Ucapan Aktif dengan RMS (`ukurAkhirUcapan`, L18–45)

File MP3 hasil `edge-tts` sering memiliki hening (*padding/trailing silence*) di ujung akhir sekitar 0,2–0,5 detik. Jika kita memakai `bufferAudio.duration` mentah, aba-aba chord akan selesai terlalu cepat dari ketukan! Fungsi ini memindai buffer dari belakang per jendela 10 milidetik (`0.01` detik):

```js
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

- **Penjelasan:** `Math.pow(10, -40 / 20) = 0.01` mengonversi ambang desibel (`-40 dBFS`) ke amplitudo linier. Loop mundur dari akhir array sampel audio (`indeksAkhir = dataSampel.length`) menghitung *Root Mean Square* ($\sqrt{\frac{1}{N}\sum x_i^2}$) tiap 10 ms. Begitu ketemu potongan yang lebih keras dari ambang sunyi (`nilaiRms > ambangAmplitudo`), posisi detik itulah (`indeksAkhir / bufferAudio.sampleRate`) akhir ucapan sebenarnya!

### B. Menghitung Anchor Dasar (`hitungAnchorWaktu`) & Persiapan Awal (`sesuaikanAnchorPersiapanAwal`)

**Lokasi:** `resources/js/audio/audio-engine.js` L54–114 & L152–186

```js
export function sesuaikanAnchorPersiapanAwal({
    anchorDasar,
    durasiCountInDetik,
    persiapanAbaAbaPertamaDetik,
} = {}) {
    if (!anchorDasar) {
        return anchorDasar;
    }

    const waktuLeadDasarDetik = Math.max(0, Number(anchorDasar.waktuLead || 0));
    const durasiCountInAktif = Math.max(
        0,
        Number(durasiCountInDetik ?? anchorDasar.durasiCountInDetik ?? 0)
    );
    const kebutuhanAbaAbaPertamaDetik = Math.max(0, Number(persiapanAbaAbaPertamaDetik || 0));
    const persiapanDibutuhkanDetik = Math.max(durasiCountInAktif, kebutuhanAbaAbaPertamaDetik);
    const geseranPersiapanDetik = Math.max(0, persiapanDibutuhkanDetik - waktuLeadDasarDetik);

    if (geseranPersiapanDetik <= 0) {
        return {
            ...anchorDasar,
            geseranPersiapanDetik: 0,
        };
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
```

- **Mengapa algoritma ini sangat penting?**
  Misalkan tempo lagu sangat cepat (**200 BPM**, birama 4/4), sehingga durasi 1 birama *count-in* ($B$) hanya **1,2 detik**, sedangkan ucapan chord pertama (*"F kres minor tujuh"*) berdurasi $D_1 = 1{,}4\text{ s}$ ditambah *cue margin* $M = 1{,}0\text{ s}$ membutuhkan **$D_1 + M = 2{,}4\text{ s}$**.
  1. `hitungAnchorWaktu()` tetap menghitung anchor dasar dari `durasiCountInDetik` dan `nilaiOffset` seperti desain semula.
  2. `sesuaikanAnchorPersiapanAwal()` menghitung $T_{\text{persiapan}} = \max(B, D_1 + M)$ dan selisih $\Delta = \max(0, T_{\text{persiapan}} - \text{waktuLead}_{\text{dasar}})$.
  3. Seluruh anchor (`waktuLead`, `mulaiLagu`, `mulaiCountIn`, `waktuMulaiOffset`, `waktuAudioMulaiBacking`) digeser **seragam** sebesar $\Delta$, sehingga hubungan waktu `(mulaiLagu - waktuAudioMulaiBacking)` tetap **100% identik** sementara aba-aba chord pertama tidak terpotong!

### C. Penjadwalan Chord Berikutnya (`hitungWaktuJadwalChord`, L124–141)

```js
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

- Di dalam `MesinAudio::putar()` (L860–901), untuk setiap placement lengkap:
  - `waktuBeat = mulaiLagu + (start_beat - 1) * detikPerBeat`.
  - `batasMulaiMinimal` bernilai `this.waktuDasar` untuk chord pertama (`indeksPenempatan === 0`), atau `Math.max(this.waktuDasar, waktuBeatSebelumnya)` untuk chord berikutnya agar aba-aba chord rapat tidak mendahului ketukan chord sebelumnya.
  - Apabila `bufferChord` TTS gagal dimuat/didekode (`!bufferChord`), baris 879 (`if (bufferChord && waktuJadwal < this.waktuSelesaiLagu)`) melewatinya tanpa menggeser jadwal chord lain!

### D. Kebijakan Preload & Decode Degradasi Anggun (`pramuatAsetTimeline`, `pastikanBufferTerdekode`, `bisaDiputar`)

Implementasi aktual menerapkan **degradasi anggun penuh**: kegagalan memuat/mendekode audio TTS chord **maupun** *backing track* (serta *timeout* polling audio TTS) hanya menonaktifkan jalur audio yang bermasalah tanpa memblokir tombol Putar, metronom, sorotan chord, dan *auto-scroll*:
1. Di `pramuatAsetTimeline()` (`audio-engine.js` L395–511): kegagalan `ambilBufferAudio()` untuk URL chord dicatat ke `daftarUrlChordGagal` & `daftarUrlGagal` (dan menandai `apakahAudioChordTakTersedia` bila tak satu pun berhasil), sementara kegagalan unduh *backing track* menandai `apakahBackingTrackGagal = true`; fungsi tetap mengembalikan `{ berhasil: true, ... }` (L498).
2. Di `pastikanBufferTerdekode()` (L339–385): baik dekode tiap MP3 chord (L343–357) maupun dekode *backing track* (L360–373) dibungkus `try/catch` terpisah — berkas korup dilewati dengan `console.warn` tanpa mematikan metronom.
3. Di `bisaDiputar()` (L520–522): cukup memeriksa `return Boolean(this.dataTimeline);`, sehingga selama data timeline tersedia, pemutaran tetap dapat dimulai.
4. Di `player.js` L289–292: status kegagalan fatal hanya muncul bila `this.pramuatGagal` bernilai `true` (`'Gagal menyiapkan data pemutaran lagu.'`).

---

## 5. *Auto-Scroll* Tersinkronisasi (`resources/js/player/auto-scroll.js`)

- Menggunakan arsitektur **Opsi C** (`susunAnchorGulirBeat`, L110–169):
  - Mengukur koordinat Y elemen `#placement-{id}` di DOM.
  - Menggabungkan chord pada baris visual yang sama agar guliran halus dan monotonik (tidak *stop-and-go* atau mundur bila ada chord sedikit melompat).
  - Menahan layar di `posisiYAwal` selama *count-in*/*pre-roll*, menggulir proporsional terhadap tempo dari Beat 1 hingga akhir ucapan chord terakhir, dan berhenti otomatis jika `prefers-reduced-motion` aktif (default) atau jika user menggulir halaman secara manual (*wheel*, *touch*, tombol panah/PgUp/PgDn).

---

## 6. Simulasi Eksekusi Nyata (Teruji Langsung)

Pada pengujian live di Chrome DevTools (`php artisan serve:all`, bundle produksi terbaru `app-BSLrK9rB.js`):
1. **Lagu `"Sempurna"` (`/songs/1`, 80 BPM):** Memuat 20 file MP3 chord (`200 OK`), klik **Putar** → *count-in* 1 bar (3 detik) → maju ke `Bar 3 • Beat 2` → klik **Berhenti** mereset status ke `"Siap diputar"`.
2. **Tempo cepat `200 BPM`:** `sesuaikanAnchorPersiapanAwal` menggeser persiapan awal agar aba-aba chord pertama tetap muat → playback berjalan mulus ke `Bar 3 • Beat 4`.
3. **Transpose `+1`:** Ketika server belum menyelesaikan audio TTS hasil transpose, Player menampilkan `"Menyiapkan audio chord (16)..."` dan melakukan polling hingga worker selesai dan status menjadi `"Siap diputar"` / `"Audio Siap"`.

---

## 7. Error & Debugging Audio Player

- **Polling `"Menyiapkan audio chord (N)..."` berlanjut hingga timeout 60s:** Berarti server terus mengembalikan `audio_ready: false`. Pastikan `php artisan serve:all` (worker antrean) berjalan jika `.env` memakai `QUEUE_CONNECTION=database`. Setelah 60s (`player.js` L422–428), `batasPollingTercapai = true` dan `pramuatAset()` tetap dijalankan sehingga tombol Putar tetap aktif dalam mode degradasi anggun (metronom & *auto-scroll*).
- **Suara tidak keluar meski status `Bar 1 • Beat 1` berjalan:** Cek apakah tombol mute jalur (Metronom / Suara Chord / Backing Track) aktif, atau cek apakah *backing track* otomatis di-mute karena tempo sesi (`bpmSesi`) diubah berbeda dari BPM asli lagu (`player.js` L552–554 & L593–602).
- **Periksa semua timing JS:** Jalankan `node --test tests/js/timing.test.mjs tests/js/auto-scroll.test.mjs`.

---

## 8. Latihan & Kuis

### Latihan
1. **Dasar:** Buka `resources/js/audio/audio-engine.js` L258–281 (`inisialisasiKonteks`) dan tuliskan 4 `GainNode` yang dibuat di sana beserta hubungannya.
2. **Menengah:** Buka `resources/js/alpine/player.js` L589–607 (`aturBpm`) dan temukan bagaimana status `apakahBackingTrackBisu` otomatis berubah ketika `bpmSesi !== bpmLagu`.

### Kuis
1. Mengapa pada persamaan $T_{\text{persiapan}} = \max(B, D_1 + M)$ pergeseran $\Delta$ harus diterapkan seragam ke `mulaiLagu`, `mulaiCountIn`, `waktuMulaiOffset`, dan `waktuAudioMulaiBacking` sekaligus?
2. Apa yang terjadi sekarang jika 1 file MP3 chord (`C#m7`) atau berkas *backing track* gagal diunduh/didekode dari server?

#### Kunci Jawaban
1. **Latihan 1:** `gainUtama` terhubung ke `konteksAudio.destination`; kemudian `gainMetronom`, `gainSuaraChord`, dan `gainBackingTrack` semuanya terhubung ke `gainUtama`.
2. **Latihan 2:** Jika user mengubah BPM sesi menjadi berbeda dari `bpmLagu`, status mute lama disimpan ke `backingTrackBisuSebelumUbahTempo` lalu `apakahBackingTrackBisu` dipaksa `true` (karena Web Audio `AudioBufferSourceNode` tidak melakukan *time-stretching* pada MP3 backing track). Saat BPM dikembalikan sama dengan `bpmLagu`, status mute lama dipulihkan.
3. **Kuis 1:** Agar selisih `mulaiLagu - waktuAudioMulaiBacking` tetap sama persis dengan `backing_track_offset` lagu, sehingga musik pengiring tetap jatuh tepat pada Beat 1!
4. **Kuis 2:** `pramuatAsetTimeline()` mencatat URL yang gagal ke `daftarUrlChordGagal` (atau menandai `apakahBackingTrackGagal = true`) tetapi tetap mengembalikan `berhasil: true`, `bisaDiputar()` mengembalikan `true`, dan saat pemutaran jalur yang gagal dilewati sementara metronom, sorotan chord, *auto-scroll*, dan jalur lain yang valid tetap berjalan normal.

---

## Rangkuman & Checklist

- `MesinAudio` mengelola penjadwalan Web Audio API presisi tanpa bergantung pada Alpine.js, dilengkapi `ukurAkhirUcapan`, `hitungAnchorWaktu`, `sesuaikanAnchorPersiapanAwal`, dan `hitungWaktuJadwalChord`.
- Kebijakan degradasi anggun memastikan kegagalan preload/dekode audio TTS per-chord maupun *backing track* tidak memblokir Play, metronom, maupun *auto-scroll*.

- [ ] Saya memahami peran `AudioContext.currentTime`, `GainNode`, dan `ukurAkhirUcapan()`.
- [ ] Saya dapat menjelaskan rumus $T_{\text{persiapan}}$ dan mengapa pergeseran $\Delta$ menjaga sinkronisasi offset backing track.
- [ ] Saya mengerti mekanisme degradasi anggun ketika audio TTS atau *backing track* gagal dimuat/didekode.
