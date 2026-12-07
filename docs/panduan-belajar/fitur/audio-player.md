# Fitur 6 — Audio Player, Penjadwalan Web Audio & *Auto-Scroll*

## Tujuan Pembelajaran

Setelah mempelajari modul ini, kamu mampu:

- Menjelaskan arsitektur *multi-track* Web Audio API di `resources/js/audio/audio-engine.js` (`AudioContext`, `GainNode`, `OscillatorNode`, `AudioBufferSourceNode`).
- Membedah algoritma penjadwalan waktu: `computeAnchors()`, persiapan awal chord pertama `adjustAnchorsForInitialPreparation()` ($T_{\text{persiapan}} = \max(B, D_1 + M)$), `measureSpeechEnd()` (*RMS speech-end detection*), dan `computeChordScheduleTime()`.
- Memahami kebijakan ketahanan aset (*graceful TTS preload & decode*) di `AudioEngine` dan `chordsheetPlayer`.
- Memahami cara kerja `AutoScrollController` berbasis `requestAnimationFrame` dan penonaktifan otomatis saat user menggulir manual.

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
| `resources/views/songs/player.blade.php` | L1–519 | HTML Player, *Tape Deck* HUD sticky, tombol kontrol, slider `.ui-slider`, pembacaan `config('chordcue.*')` |
| `resources/js/alpine/player.js` | L1–741 | Komponen Alpine `chordsheetPlayer`: fetch `/timeline`, polling kesiapan audio, status UI, wrapper `AudioEngine` & `AutoScrollController` |
| `resources/js/audio/audio-engine.js` | L1–1079 | Mesin Web Audio murni (tanpa Alpine): RMS, anchor timing, preload, decode, jadwal bunyi, loop visual |
| `resources/js/player/auto-scroll.js` | L1–651 | Gulir otomatis monotonik per baris visual mengikuti jam `AudioEngine.getClockSnapshot()` |
| `config/chordcue.php` | L24–61 | `cue_margin_ms` (`1000`), `speech_silence_threshold_db` (`-40.0`), `chord_cue_trim_ms` (`0`), polling `3s`/`60s` |

---

## 3. Diagram Alur Lengkap Halaman Player (`Play → Stop`)

```mermaid
flowchart TD
    Open["User buka /songs/{id}"] --> Fetch["fetchTimeline() -> GET /songs/{id}/timeline?transpose=N"]
    Fetch --> Ready{"audio_ready dari server?"}
    Ready -->|"false (worker masih proses TTS)"| Poll["startPollingAudio() tiap 3 dtk, maks 60 dtk"]
    Poll -->|"audio_ready = true"| Preload["preloadTimelineAssets() unduh MP3 ke ArrayBuffer"]
    Ready -->|"true"| Preload
    Preload --> CheckEssential{"Backing track (jika ada) sukses diunduh?"}
    CheckEssential -->|"Gagal"| Block["preloadFailed = true -> Status 'Gagal menyiapkan aset audio penting'"]
    CheckEssential -->|"Sukses (gagal TTS chord dilewati)"| EnablePlay["Status 'Siap diputar' -> Tombol Putar aktif"]
    EnablePlay --> ClickPlay["User klik Putar -> initContext() & ensureBuffersDecoded()"]
    ClickPlay --> Anchors["computeAnchors() + adjustAnchorsForInitialPreparation()"]
    Anchors --> Schedule["Jadwalkan Metronom + Backing Track + Suara Chord TTS"]
    Schedule --> Loops["Visual RAF loop + AutoScrollController"]
    Loops -->|"Sampai akhir bar atau klik Berhenti"| Stop["engine.stop() & autoScroller.stop() -> Reset UI"]
```

---

## 4. Bedah Kode Line-by-Line: Mesin Audio (`audio-engine.js`)

### A. Mengukur Akhir Ucapan Aktif dengan RMS (`measureSpeechEnd`, L18–45)

File MP3 hasil `edge-tts` sering memiliki hening (*padding/trailing silence*) di ujung akhir sekitar 0,2–0,5 detik. Jika kita memakai `buffer.duration` mentah, aba-aba chord akan selesai terlalu cepat dari ketukan! Fungsi ini memindai buffer dari belakang per jendela 10 milidetik (`0.01` detik):

```js
export function measureSpeechEnd(buffer, thresholdDb = -40.0) {
    if (!buffer || typeof buffer.getChannelData !== 'function' || !buffer.sampleRate) {
        return Number(buffer?.duration || 0);
    }

    const data = buffer.getChannelData(0);
    if (!data || data.length === 0) {
        return Number(buffer.duration || 0);
    }

    const thresholdAmp = Math.pow(10, Number(thresholdDb) / 20);
    const win = Math.max(1, Math.round(buffer.sampleRate * 0.01));

    for (let end = data.length; end > 0; end -= win) {
        const start = Math.max(0, end - win);
        let sum = 0;
        for (let i = start; i < end; i++) {
            const sample = data[i];
            sum += sample * sample;
        }
        const rms = Math.sqrt(sum / (end - start));
        if (rms > thresholdAmp) {
            return end / buffer.sampleRate;
        }
    }

    return Number(buffer.duration || 0);
}
```

- **Penjelasan:** `Math.pow(10, -40 / 20) = 0.01` mengonversi ambang desibel (`-40 dBFS`) ke amplitudo linier. Loop mundur dari akhir array sampel audio (`end = data.length`) menghitung *Root Mean Square* ($\sqrt{\frac{1}{N}\sum x_i^2}$) tiap 10 ms. Begitu ketemu potongan yang lebih keras dari ambang sunyi (`rms > thresholdAmp`), posisi detik itulah (`end / sampleRate`) akhir ucapan sebenarnya!

### B. Menghitung Anchor Dasar (`computeAnchors`) & Persiapan Awal (`adjustAnchorsForInitialPreparation`)

**Lokasi:** `resources/js/audio/audio-engine.js` L54–116 & L154–191

```js
export function adjustAnchorsForInitialPreparation({
    anchors,
    countInDurationSec,
    countInDuration,
    firstCuePreparationSec,
} = {}) {
    if (!anchors) {
        return anchors;
    }

    const baseLeadTimeSec = Math.max(0, Number(anchors.leadTime || 0));
    const resolvedCountInSec = Math.max(
        0,
        Number(countInDurationSec ?? countInDuration ?? anchors.countInDurationSec ?? anchors.countInDuration ?? 0)
    );
    const firstCueNeedSec = Math.max(0, Number(firstCuePreparationSec || 0));
    const requiredPreparationSec = Math.max(resolvedCountInSec, firstCueNeedSec);
    const preparationShiftSec = Math.max(0, requiredPreparationSec - baseLeadTimeSec);

    if (preparationShiftSec <= 0) {
        return {
            ...anchors,
            preparationShift: 0,
            preparationShiftSec: 0,
        };
    }

    return {
        ...anchors,
        leadTime: baseLeadTimeSec + preparationShiftSec,
        mulaiLagu: anchors.mulaiLagu + preparationShiftSec,
        mulaiCountIn: anchors.mulaiCountIn + preparationShiftSec,
        offsetStartTime: anchors.offsetStartTime + preparationShiftSec,
        backingStartAudioTime: anchors.backingStartAudioTime + preparationShiftSec,
        preparationShift: preparationShiftSec,
        preparationShiftSec,
    };
}
```

- **Mengapa algoritma ini sangat penting?**
  Misalkan tempo lagu sangat cepat (**200 BPM**, birama 4/4), sehingga durasi 1 birama *count-in* ($B$) hanya **1,2 detik**, sedangkan ucapan chord pertama (*"F kres minor tujuh"*) berdurasi $D_1 = 1{,}4\text{ s}$ ditambah *cue margin* $M = 1{,}0\text{ s}$ membutuhkan **$D_1 + M = 2{,}4\text{ s}$**.
  1. `computeAnchors()` tetap menghitung anchor dasar dari `countInDuration` dan `backingTrackOffset` seperti desain semula.
  2. `adjustAnchorsForInitialPreparation()` menghitung $T_{\text{persiapan}} = \max(B, D_1 + M)$ dan selisih $\Delta = \max(0, T_{\text{persiapan}} - \text{leadTime}_{\text{dasar}})$.
  3. Seluruh anchor (`leadTime`, `mulaiLagu`, `mulaiCountIn`, `offsetStartTime`, `backingStartAudioTime`) digeser **seragam** sebesar $\Delta$, sehingga hubungan waktu `(mulaiLagu - backingStartAudioTime)` tetap **100% identik** sementara aba-aba chord pertama tidak terpotong!

### C. Penjadwalan Chord Berikutnya (`computeChordScheduleTime`, L121–138)

```js
export function computeChordScheduleTime({
    waktuBeat,
    speechDuration,
    cueMarginSec = 1.0,
    minStartTime = 0,
}) {
    const safeMargin = Math.max(0, Number(cueMarginSec || 0));
    const safeSpeech = Math.max(0, Number(speechDuration || 0));
    const idealStart = waktuBeat - safeSpeech - safeMargin;
    const startTime = Math.max(idealStart, minStartTime);
    const speechEndTime = startTime + safeSpeech;

    return {
        startTime,
        speechEndTime,
        actualMarginSec: waktuBeat - speechEndTime,
    };
}
```

- Di dalam `AudioEngine::play()` (L820–861), untuk setiap placement lengkap:
  - `waktuBeat = mulaiLagu + (start_beat - 1) * spb`.
  - `minStartTime` bernilai `this.t0` untuk chord pertama (`i === 0`), atau `Math.max(this.t0, prevBeatTime)` untuk chord berikutnya agar aba-aba chord rapat tidak mendahului ketukan chord sebelumnya.
  - Apabila `buffer` TTS gagal dimuat/didekode (`!buffer`), baris 839 (`if (buffer && scheduleTime < this.waktuSelesaiLagu)`) melewatinya tanpa menggeser jadwal chord lain!

### D. Kebijakan Preload & Decode TTS Opsional (`preloadTimelineAssets`, `ensureBuffersDecoded`, `canPlay`)

Perubahan kebijakan terbaru (30 Nov 2026) memastikan **gagal memuat/mendekode audio TTS chord tidak memblokir Play, metronom, maupun backing track**:
1. Di `preloadTimelineAssets()` (`audio-engine.js` L364–457): kegagalan `fetchAudioArrayBuffer()` untuk URL chord dicatat ke `failedChordUrls`, namun `result.success` hanya bernilai `false` bila `timelineData.audio_ready` bernilai `false` atau **backing track** lagu gagal dimuat (`backingValid === false`).
2. Di `ensureBuffersDecoded()` (L328–354): tiap file MP3 chord dibungkus `try/catch` saat `decodeAudioData()` (jika rusak, dilewati dengan `console.warn`), sedangkan dekode *backing track* tetap wajib.
3. Di `canPlay()` (L466–503): tetap mewajibkan `timelineData.audio_ready === true` bila ada placement lengkap dan tetap mewajibkan buffer *backing track* bila lagu memilikinya, tetapi tidak lagi menuntut semua `chordBuffers` tersedia.
4. Di `player.js` L277–279: pesan kegagalan preload diperjelas menjadi `'Gagal menyiapkan aset audio penting. Pemutaran dinonaktifkan.'`.

---

## 5. *Auto-Scroll* Tersinkronisasi (`resources/js/player/auto-scroll.js`)

- Menggunakan arsitektur **Opsi C** (`buildBeatScrollAnchors`, L110–169):
  - Mengukur koordinat Y elemen `#placement-{id}` di DOM.
  - Menggabungkan chord pada baris visual yang sama agar guliran halus dan monotonik (tidak *stop-and-go* atau mundur bila ada chord sedikit melompat).
  - Menahan layar di `yStart` selama *count-in*/*pre-roll*, menggulir proporsional terhadap tempo dari Beat 1 hingga akhir ucapan chord terakhir, dan berhenti otomatis jika `prefers-reduced-motion` aktif (default) atau jika user menggulir halaman secara manual (*wheel*, *touch*, tombol panah/PgUp/PgDn).

---

## 6. Simulasi Eksekusi Nyata (Teruji Langsung 30 Nov 2026)

Pada pengujian live di Chrome DevTools (`php artisan serve:all`, bundle `app-BZFSfz-z.js`):
1. **Lagu `"Sempurna"` (`/songs/1`, 80 BPM):** Memuat 20 file MP3 chord (`200 OK`), klik **Putar** → *count-in* 1 bar (3 detik) → maju ke `Bar 3 • Beat 2` → klik **Berhenti** mereset status ke `"Siap diputar"`.
2. **Tempo cepat `200 BPM`:** `adjustAnchorsForInitialPreparation` menggeser persiapan awal agar aba-aba chord pertama tetap muat → playback berjalan mulus ke `Bar 3 • Beat 4`.
3. **Transpose `+1`:** Ketika server belum menyelesaikan audio TTS hasil transpose, Player menampilkan `"Menyiapkan audio chord (16)..."` dan melakukan polling hingga worker selesai dan status menjadi `"Siap diputar"` / `"Audio Siap"`.

---

## 7. Error & Debugging Audio Player

- **Tombol Putar terkunci pada `"Menyiapkan audio chord (N)..."` hingga timeout 60s:** Berarti server mengembalikan `audio_ready: false`. Pastikan `php artisan serve:all` (worker antrean) berjalan jika `.env` memakai `QUEUE_CONNECTION=database`.
- **Suara tidak keluar meski status `Bar 1 • Beat 1` berjalan:** Cek apakah tombol mute jalur (Metronom / Suara Chord / Backing Track) aktif, atau cek apakah *backing track* otomatis di-mute karena tempo sesi (`sessionBpm`) diubah berbeda dari BPM asli lagu (`player.js` L469–471).
- **Periksa semua timing JS:** Jalankan `node --test tests/js/timing.test.mjs tests/js/auto-scroll.test.mjs`.

---

## 8. Latihan & Kuis

### Latihan
1. **Dasar:** Buka `resources/js/audio/audio-engine.js` L247–270 (`initContext`) dan tuliskan 4 `GainNode` yang dibuat di sana beserta hubungannya.
2. **Menengah:** Buka `resources/js/alpine/player.js` L506–524 (`setBpm`) dan temukan bagaimana status `isBackingTrackMuted` otomatis berubah ketika `sessionBpm !== songBpm`.

### Kuis
1. Mengapa pada persamaan $T_{\text{persiapan}} = \max(B, D_1 + M)$ pergeseran $\Delta$ harus diterapkan seragam ke `mulaiLagu`, `mulaiCountIn`, `offsetStartTime`, dan `backingStartAudioTime` sekaligus?
2. Apa yang terjadi sekarang jika 1 file MP3 chord (`C#m7`) gagal diunduh dari server sementara `audio_ready` bernilai `true` dan `backing_track` sukses dimuat?

#### Kunci Jawaban
1. **Latihan 1:** `masterGain` terhubung ke `audioContext.destination`; kemudian `metronomeGain`, `chordVoiceGain`, dan `backingTrackGain` semuanya terhubung ke `masterGain`.
2. **Latihan 2:** Jika user mengubah BPM sesi menjadi berbeda dari `songBpm`, status mute lama disimpan ke `wasBackingTrackMutedBeforeTempoChange` lalu `isBackingTrackMuted` dipaksa `true` (karena Web Audio `AudioBufferSourceNode` tidak melakukan *time-stretching* pada MP3 backing track). Saat BPM dikembalikan sama dengan `songBpm`, status mute lama dipulihkan.
3. **Kuis 1:** Agar selisih `mulaiLagu - backingStartAudioTime` tetap sama persis dengan `backing_track_offset` lagu, sehingga musik pengiring tetap jatuh tepat pada Beat 1!
4. **Kuis 2:** `preloadTimelineAssets()` mencatat URL yang gagal ke `failedChordUrls` tetapi tetap mengembalikan `success: true`, `canPlay()` mengembalikan `true`, dan saat pemutaran `C#m7` dilewati suaranya sementara metronom, backing track, dan chord lainnya tetap berjalan normal.

---

## Rangkuman & Checklist

- `AudioEngine` mengelola penjadwalan Web Audio API presisi tanpa bergantung pada Alpine.js, dilengkapi `measureSpeechEnd`, `computeAnchors`, `adjustAnchorsForInitialPreparation`, dan `computeChordScheduleTime`.
- Kegagalan preload/dekode audio TTS per-chord tidak memblokir Play, metronom, maupun backing track.

- [ ] Saya memahami peran `AudioContext.currentTime`, `GainNode`, dan `measureSpeechEnd()`.
- [ ] Saya dapat menjelaskan rumus $T_{\text{persiapan}}$ dan mengapa pergeseran $\Delta$ menjaga sinkronisasi offset backing track.
- [ ] Saya mengerti perbedaan pemblokiran oleh `audio_ready = false` vs kelonggaran pada aset TTS per-chord yang gagal dimuat.
