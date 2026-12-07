/**
 * ChordCue Web Audio Engine
 *
 * Modul Vanilla JS mandiri untuk penjadwalan presisi audio lirik, metronom count-in,
 * aba-aba ucapan chord (TTS), dan sinkronisasi backing track menggunakan Web Audio API.
 *
 * Mematuhi CHORDCUE_RULES.md §8 dan SPESIFIKASI_SISTEM_ChordCue.md §7.4 & §10.1.
 */

/**
 * Mengukur detik ketika suara ucapan benar-benar selesai di dalam AudioBuffer
 * menggunakan pemindaian RMS per 10 ms dari akhir buffer untuk membuang trailing silence MP3.
 *
 * @param {AudioBuffer|{getChannelData:Function, sampleRate:number, duration:number}} bufferAudio
 * @param {number} ambangDb
 * @returns {number}
 */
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

/**
 * Menghitung seluruh anchor waktu sinkronisasi antara countdown offset, count-in metronom 1 bar,
 * dan Beat 1 lagu agar kedua hitungan mundur selalu selesai bersamaan di Beat 1.
 *
 * @param {Object} paramAnchor
 * @returns {Object}
 */
export function hitungAnchorWaktu({
    waktuDasar = 0,
    nilaiBpm = 80,
    beatPerBar = 4,
    nilaiOffset = 0,
    adaFileBacking = false,
    apakahBackingTrackBisu = false,
    bpmLagu = null,
} = {}) {
    const beatPerBarAman = Number(beatPerBar || 4);
    const bpmAman = Number(nilaiBpm || 80);
    const detikPerBeat = 60.0 / bpmAman;
    const durasiBar = beatPerBarAman * detikPerBeat;
    const durasiCountInDetik = durasiBar;

    const offsetAngka = Number(nilaiOffset || 0);
    const bpmLaguAsli = Number(bpmLagu || bpmAman);
    const apakahBpmCocok = Math.abs(bpmAman - bpmLaguAsli) < 0.01;
    // Penjadwalan backing track hanya bergantung pada keberadaan file dan kesesuaian BPM;
    // status mute dikendalikan melalui gainBackingTrack agar pengguna bebas mute/unmute kapan saja.
    const adaBacking = Boolean(adaFileBacking) && apakahBpmCocok;

    let waktuLead = durasiCountInDetik;
    let mulaiLagu = waktuDasar + durasiCountInDetik;
    let mulaiCountIn = waktuDasar;
    let waktuMulaiOffset = waktuDasar + durasiCountInDetik;
    let waktuAudioMulaiBacking = waktuDasar + durasiCountInDetik;
    let offsetBufferBacking = 0;

    if (offsetAngka >= 0) {
        // Offset >= 0 selalu menggerakkan countdown menuju Beat 1 (dengan atau tanpa backing track).
        waktuLead = Math.max(offsetAngka, durasiCountInDetik);
        mulaiLagu = waktuDasar + waktuLead;
        mulaiCountIn = mulaiLagu - durasiCountInDetik;
        waktuMulaiOffset = mulaiLagu - offsetAngka;
        waktuAudioMulaiBacking = adaBacking ? waktuMulaiOffset : mulaiLagu;
        offsetBufferBacking = 0;
    } else {
        // Offset negatif: awalan audio backing track dipotong mulai dari Beat 1.
        waktuLead = durasiCountInDetik;
        mulaiLagu = waktuDasar + waktuLead;
        mulaiCountIn = waktuDasar;
        waktuMulaiOffset = mulaiLagu;
        waktuAudioMulaiBacking = mulaiLagu;
        offsetBufferBacking = adaBacking ? Math.abs(offsetAngka) : 0;
    }

    return {
        detikPerBeat,
        durasiBar,
        durasiCountInDetik,
        waktuLead,
        mulaiLagu,
        mulaiCountIn,
        waktuMulaiOffset,
        waktuAudioMulaiBacking,
        offsetBufferBacking,
        adaBacking,
        apakahBackingTrackBisu: Boolean(apakahBackingTrackBisu),
    };
}

/**
 * Menghitung waktu mulai dan akhir ucapan aba-aba chord (Tstart = Tbeat - Dspeech - Mcue)
 * dengan batas bawah batasMulaiMinimal = max(waktuDasar, waktuBeatSebelumnya) agar chord rapat tidak
 * bersuara mendahului ketukan chord sebelumnya.
 *
 * @param {Object} paramJadwal
 * @returns {Object}
 */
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

/**
 * Menambahkan waktu persiapan awal untuk chord pertama tanpa mengubah mekanisme dasar hitungAnchorWaktu().
 * Persamaan (4.1): T_persiapan = max(T_countIn, D1 + M_cue)
 * Persamaan (4.2): delta       = max(0, T_persiapan - T_lead_dasar)
 * Relasi waktu antara Beat 1, offset backing track, dan posisi start backing tetap dipertahankan.
 *
 * @param {Object} paramPersiapan
 * @returns {Object}
 */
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

export class MesinAudio {
    constructor(opsiMesin = {}) {
        this.marginAbaAbaMs = Number(opsiMesin.cueMarginMs ?? 1000);
        this.ambangSunyiSuaraDb = Number(opsiMesin.speechSilenceThresholdDb ?? -40.0);
        this.potongAbaAbaChordMs = Number(opsiMesin.chordCueTrimMs ?? 0);
        this.saatStatusChordBerubah = opsiMesin.saatStatusChordBerubah || null;
        this.saatDetakBeat = opsiMesin.saatDetakBeat || null;
        this.saatDetakIntro = opsiMesin.saatDetakIntro || null;
        this.saatDetakCountIn = opsiMesin.saatDetakCountIn || null;
        this.saatStatusPutarBerubah = opsiMesin.saatStatusPutarBerubah || null;
        this.saatLaguSelesai = opsiMesin.saatLaguSelesai || null;
        this.saatStatusAsetBerubah = opsiMesin.saatStatusAsetBerubah || null;

        this.konteksAudio = null;
        this.gainUtama = null;
        this.gainMetronom = null;
        this.gainSuaraChord = null;
        this.gainBackingTrack = null;

        // Status Mute & Ketersediaan Aset Opsional
        this.apakahMetronomBisu = false;
        this.apakahSuaraChordBisu = false;
        this.apakahBackingTrackBisu = false;
        this.apakahBackingTrackGagal = false;
        this.apakahAudioChordTakTersedia = false;

        // Buffer audio yang di-cache
        this.petaBufferChordMentah = new Map(); // audio_url -> ArrayBuffer
        this.petaBufferChord = new Map(); // audio_url -> AudioBuffer
        this.petaAkhirUcapanDetik = new Map(); // audio_url -> detik akhir ucapan aktif
        this.bufferBackingTrackMentah = null; // ArrayBuffer
        this.bufferBackingTrack = null; // AudioBuffer
        this.urlBackingTrackTermuat = null;

        // Data Sesi Aktif
        this.dataTimeline = null;
        this.nilaiBpm = 80;
        this.pembilangBar = 4;
        this.penyebutBar = 4;
        this.offsetBackingTrack = 0.0; // Detik

        // State Penjadwalan
        this.sedangMemutar = false;
        this.apakahMetronomKontinyu = false;
        this.waktuDasar = 0; // Waktu konteksAudio saat sesi dimulai
        this.mulaiLagu = 0;
        this.mulaiCountIn = 0;
        this.waktuMulaiOffset = 0;
        this.waktuLead = 0;
        this.waktuSelesaiLagu = 0;
        this.beatAkhir = 0;

        this.intervalJagaMs = 25.0; // Interval pemeriksaan timer (ms)
        this.jendelaJadwalDetik = 0.5; // Jendela lookahead scheduling (detik)
        this.idIntervalPenjadwal = null;
        this.idFrameVisual = null;
        this.nomorBeatVisualTerakhir = null;
        this.persepuluhDetikTerakhir = null;
        this.hitunganBeatSaatIni = 0;

        // Antrean kejadian penjadwalan
        this.daftarBeatTerjadwal = [];
        this.daftarChordTerjadwal = [];
        this.sumberBackingAktif = null;
        this.daftarSumberAktif = [];
    }

    /**
     * Inisialisasi AudioContext dan node routing.
     */
    inisialisasiKonteks() {
        if (!this.konteksAudio) {
            const KelasKonteksAudio = window.AudioContext || window.webkitAudioContext;
            this.konteksAudio = new KelasKonteksAudio();

            this.gainUtama = this.konteksAudio.createGain();
            this.gainUtama.connect(this.konteksAudio.destination);

            this.gainMetronom = this.konteksAudio.createGain();
            this.gainMetronom.connect(this.gainUtama);

            this.gainSuaraChord = this.konteksAudio.createGain();
            this.gainSuaraChord.connect(this.gainUtama);

            this.gainBackingTrack = this.konteksAudio.createGain();
            this.gainBackingTrack.connect(this.gainUtama);

            this.perbaruiGainBisu();
        }

        if (this.konteksAudio.state === 'suspended') {
            this.konteksAudio.resume();
        }
    }

    /**
     * Mengatur nilai mute pada masing-masing gain node.
     */
    perbaruiGainBisu() {
        if (!this.konteksAudio) return;
        const waktuSekarang = this.konteksAudio.currentTime;

        if (this.gainMetronom) {
            this.gainMetronom.gain.setValueAtTime(this.apakahMetronomBisu ? 0 : 1, waktuSekarang);
        }
        if (this.gainSuaraChord) {
            this.gainSuaraChord.gain.setValueAtTime(this.apakahSuaraChordBisu ? 0 : 1, waktuSekarang);
        }
        if (this.gainBackingTrack) {
            this.gainBackingTrack.gain.setValueAtTime(this.apakahBackingTrackBisu ? 0 : 1, waktuSekarang);
        }
    }

    aturBisuMetronom(apakahBisu) {
        this.apakahMetronomBisu = Boolean(apakahBisu);
        this.perbaruiGainBisu();
    }

    aturBisuSuaraChord(apakahBisu) {
        this.apakahSuaraChordBisu = Boolean(apakahBisu);
        this.perbaruiGainBisu();
    }

    aturBisuBackingTrack(apakahBisu) {
        this.apakahBackingTrackBisu = Boolean(apakahBisu);
        this.perbaruiGainBisu();
    }

    /**
     * Mengunduh data biner audio dari URL tanpa membuat atau mengaktifkan AudioContext.
     * Mencegah peringatan kebijakan autoplay browser sebelum ada interaksi klik Putar.
     *
     * @param {string} urlAudio
     * @returns {Promise<ArrayBuffer>}
     */
    async ambilBufferAudio(urlAudio) {
        const responsAudio = await fetch(urlAudio);
        if (!responsAudio.ok) {
            throw new Error(`Gagal mengunduh audio dari ${urlAudio} (status: ${responsAudio.status})`);
        }
        const bufferArray = await responsAudio.arrayBuffer();
        if (!bufferArray || bufferArray.byteLength === 0) {
            throw new Error(`Berkas audio kosong dari ${urlAudio}`);
        }
        return bufferArray;
    }

    /**
     * Mendecode seluruh ArrayBuffer hasil preload menjadi Web Audio AudioBuffer.
     * Wajib dipanggil setelah AudioContext diinisialisasi oleh user gesture (klik Putar).
     */
    async pastikanBufferTerdekode() {
        this.inisialisasiKonteks();

        for (const [urlAudio, bufferMentah] of this.petaBufferChordMentah.entries()) {
            try {
                if (!this.petaBufferChord.has(urlAudio)) {
                    const bufferTerdekode = await this.konteksAudio.decodeAudioData(bufferMentah.slice(0));
                    this.petaBufferChord.set(urlAudio, bufferTerdekode);
                }
                if (!this.petaAkhirUcapanDetik.has(urlAudio)) {
                    const bufferChord = this.petaBufferChord.get(urlAudio);
                    this.petaAkhirUcapanDetik.set(urlAudio, ukurAkhirUcapan(bufferChord, this.ambangSunyiSuaraDb));
                }
            } catch (galat) {
                // Gagal decode audio TTS per-chord tidak memblokir Play, metronom, maupun backing track.
                console.warn(`Gagal mendecode audio TTS chord (${urlAudio}), chord dilewati:`, galat);
                this.petaBufferChord.delete(urlAudio);
                this.petaAkhirUcapanDetik.delete(urlAudio);
            }
        }

        if (this.bufferBackingTrackMentah && !this.bufferBackingTrack) {
            try {
                this.bufferBackingTrack = await this.konteksAudio.decodeAudioData(
                    this.bufferBackingTrackMentah.slice(0)
                );
                this.apakahBackingTrackGagal = false;
            } catch (galat) {
                // Kegagalan decode backing track menonaktifkan fitur backing track saja tanpa memblokir Play/metronom.
                console.warn('Gagal mendecode backing track, musik pengiring dinonaktifkan:', galat);
                this.bufferBackingTrack = null;
                this.bufferBackingTrackMentah = null;
                this.apakahBackingTrackGagal = true;
            }
        }

        if (this.petaBufferChordMentah.size > 0 && this.petaBufferChord.size === 0) {
            this.apakahAudioChordTakTersedia = true;
        }

        if (this.saatStatusAsetBerubah) {
            this.saatStatusAsetBerubah({
                apakahBackingTrackGagal: this.apakahBackingTrackGagal,
                apakahAudioChordTakTersedia: this.apakahAudioChordTakTersedia,
            });
        }
    }

    /**
     * Melakukan preload unduhan audio untuk semua suara chord dan backing track
     * tanpa menyentuh AudioContext sebelum tombol Putar diklik.
     *
     * @param {Object} dataTimelineMasuk
     * @param {Function} saatProgres (jumlahTermuat, totalAset)
     * @returns {Promise<Object>}
     */
    async pramuatAsetTimeline(dataTimelineMasuk, saatProgres = null) {
        this.dataTimeline = dataTimelineMasuk;

        const daftarUrlUnik = new Set();
        let adaUrlAudioKosong = false;
        let jumlahPenempatanLengkap = 0;

        if (dataTimelineMasuk.sections) {
            for (const itemSection of dataTimelineMasuk.sections) {
                if (itemSection.lines) {
                    for (const itemBaris of itemSection.lines) {
                        if (itemBaris.placements) {
                            for (const itemPenempatan of itemBaris.placements) {
                                if (itemPenempatan.position !== null && itemPenempatan.start_beat !== null) {
                                    jumlahPenempatanLengkap++;
                                    if (itemPenempatan.chord && itemPenempatan.chord.audio_url) {
                                        daftarUrlUnik.add(itemPenempatan.chord.audio_url);
                                    } else {
                                        adaUrlAudioKosong = true;
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

        const urlBackingTrack = dataTimelineMasuk.song?.backing_track?.url;
        const totalAset = daftarUrlUnik.size + (urlBackingTrack ? 1 : 0);
        let jumlahTermuat = 0;
        const daftarUrlGagal = [];
        const daftarUrlChordGagal = [];

        // Preload seluruh file audio chord ke memori ArrayBuffer
        for (const urlAudio of daftarUrlUnik) {
            if (!this.petaBufferChord.has(urlAudio) && !this.petaBufferChordMentah.has(urlAudio)) {
                try {
                    const bufferMentah = await this.ambilBufferAudio(urlAudio);
                    this.petaBufferChordMentah.set(urlAudio, bufferMentah);
                } catch (galat) {
                    console.error(`Gagal preload chord audio: ${urlAudio}`, galat);
                    daftarUrlGagal.push(urlAudio);
                    daftarUrlChordGagal.push(urlAudio);
                }
            }
            jumlahTermuat++;
            if (saatProgres) saatProgres(jumlahTermuat, totalAset);
        }

        // Preload backing track jika ada
        if (urlBackingTrack) {
            const perluUnduhBacking =
                this.urlBackingTrackTermuat !== urlBackingTrack ||
                (!this.bufferBackingTrackMentah && !this.bufferBackingTrack);

            if (perluUnduhBacking) {
                try {
                    this.bufferBackingTrackMentah = await this.ambilBufferAudio(urlBackingTrack);
                    this.bufferBackingTrack = null;
                    this.urlBackingTrackTermuat = urlBackingTrack;
                } catch (galat) {
                    console.error(`Gagal preload backing track: ${urlBackingTrack}`, galat);
                    this.bufferBackingTrackMentah = null;
                    this.bufferBackingTrack = null;
                    this.urlBackingTrackTermuat = null;
                    daftarUrlGagal.push(urlBackingTrack);
                }
            }
            jumlahTermuat++;
            if (saatProgres) saatProgres(jumlahTermuat, totalAset);
        } else {
            this.bufferBackingTrackMentah = null;
            this.bufferBackingTrack = null;
            this.urlBackingTrackTermuat = null;
        }

        let jumlahChordTermuat = 0;
        for (const urlAudio of daftarUrlUnik) {
            if (this.petaBufferChord.has(urlAudio) || this.petaBufferChordMentah.has(urlAudio)) {
                jumlahChordTermuat++;
            }
        }

        const apakahBackingTrackGagal = Boolean(
            urlBackingTrack && !this.bufferBackingTrack && !this.bufferBackingTrackMentah
        );
        const apakahAudioChordTakTersedia = jumlahPenempatanLengkap > 0 && (
            !Boolean(dataTimelineMasuk.audio_ready) || jumlahChordTermuat === 0
        );

        this.apakahBackingTrackGagal = apakahBackingTrackGagal;
        this.apakahAudioChordTakTersedia = apakahAudioChordTakTersedia;

        if (this.saatStatusAsetBerubah) {
            this.saatStatusAsetBerubah({
                apakahBackingTrackGagal,
                apakahAudioChordTakTersedia,
            });
        }

        // Kebijakan degradasi anggun: kegagalan audio TTS chord maupun backing track tidak memblokir tombol Putar;
        // hanya fitur audio terkait yang dinonaktifkan, sementara metronom dan auto-scroll tetap aktif.
        const berhasil = true;

        return {
            jumlahTermuat,
            totalAset,
            daftarUrlGagal,
            daftarUrlChordGagal,
            adaUrlAudioKosong,
            jumlahPenempatanLengkap,
            apakahBackingTrackGagal,
            apakahAudioChordTakTersedia,
            berhasil,
        };
    }

    /**
     * Memeriksa apakah syarat minimum pemutaran terpenuhi pada MesinAudio.
     * Kegagalan audio chord TTS maupun backing track hanya menonaktifkan jalur audio terkait
     * tanpa memblokir tombol Putar, metronom, sorotan chord, maupun auto-scroll.
     *
     * @returns {boolean}
     */
    bisaDiputar() {
        return Boolean(this.dataTimeline);
    }

    /**
     * Memperbarui data timeline dan parameter sesi (BPM, Transpose).
     */
    aturDataSesi(dataTimelineMasuk, bpmSesi = null) {
        this.dataTimeline = dataTimelineMasuk;
        const dataLagu = dataTimelineMasuk.song || {};
        this.nilaiBpm = Number(bpmSesi || dataLagu.bpm || 80);
        this.pembilangBar = Number(dataLagu.time_signature?.numerator || 4);
        this.penyebutBar = Number(dataLagu.time_signature?.denominator || 4);

        const offsetMentah = dataLagu.backing_track_offset ?? dataLagu.backing_track?.offset;
        this.offsetBackingTrack = offsetMentah !== null && offsetMentah !== undefined ? Number(offsetMentah) : 0.0;
    }

    /**
     * Mengambil durasi efektif akhir ucapan chord (D_speech) dengan trim opsional.
     *
     * @param {string|null} urlAudio
     * @param {AudioBuffer|null} bufferAudio
     * @returns {number}
     */
    ambilDurasiAbaAbaEfektif(urlAudio, bufferAudio) {
        const akhirTerdeteksi = urlAudio && this.petaAkhirUcapanDetik.has(urlAudio)
            ? this.petaAkhirUcapanDetik.get(urlAudio)
            : (bufferAudio ? ukurAkhirUcapan(bufferAudio, this.ambangSunyiSuaraDb) : 0.6);

        return Math.max(0.05, akhirTerdeteksi - (this.potongAbaAbaChordMs / 1000.0));
    }

    /**
     * Menghitung anchor penjadwalan aktif saat ini menggunakan hitungAnchorWaktu().
     *
     * @returns {Object}
     */
    ambilAnchorSaatIni() {
        return hitungAnchorWaktu({
            waktuDasar: this.waktuDasar,
            nilaiBpm: this.nilaiBpm,
            beatPerBar: this.pembilangBar,
            nilaiOffset: this.offsetBackingTrack,
            adaFileBacking: Boolean(this.bufferBackingTrack),
            apakahBackingTrackBisu: this.apakahBackingTrackBisu,
            bpmLagu: Number(this.dataTimeline?.song?.bpm || this.nilaiBpm),
        });
    }

    /**
     * Mengembalikan cuplikan read-only jam audio aktif untuk modul auto-scroll.
     *
     * @returns {Object}
     */
    ambilCuplikanJam() {
        const chordTerakhir = this.daftarChordTerjadwal.length > 0
            ? this.daftarChordTerjadwal[this.daftarChordTerjadwal.length - 1]
            : null;

        const daftarAnchorChord = [];
        for (const itemChordTerjadwal of this.daftarChordTerjadwal) {
            daftarAnchorChord.push({
                idPenempatan: itemChordTerjadwal.idPenempatan,
                start_beat: itemChordTerjadwal.start_beat,
            });
        }

        return {
            sedangMemutar: this.sedangMemutar,
            waktuSaatIni: this.konteksAudio ? this.konteksAudio.currentTime : 0,
            waktuBeatSatu: this.mulaiLagu,
            nilaiBpm: this.nilaiBpm,
            beatAkhir: this.beatAkhir,
            waktuSelesaiLagu: this.waktuSelesaiLagu,
            apakahMetronomKontinyu: this.apakahMetronomKontinyu,
            adaChord: this.daftarChordTerjadwal.length > 0,
            waktuAkhirUcapanChordTerakhir: chordTerakhir ? (chordTerakhir.waktuMulai + chordTerakhir.durasiUcapan) : null,
            daftarAnchorChord,
        };
    }

    /**
     * Menyesuaikan nilai offset backing track secara dinamis.
     * Jika sesi sedang berjalan, anchor penjadwalan dikalibrasi ulang tanpa memutus audio context.
     *
     * @param {number} offsetBaru
     */
    aturOffsetBackingTrack(offsetBaru) {
        this.offsetBackingTrack = Number(offsetBaru);

        if (this.sedangMemutar && this.dataTimeline) {
            const anchorDasar = this.ambilAnchorSaatIni();
            const marginAbaAbaDetik = Math.max(0, Number(this.marginAbaAbaMs ?? 1000) / 1000.0);
            const jadwalPertama = this.daftarChordTerjadwal.length > 0 ? this.daftarChordTerjadwal[0] : null;
            const persiapanAbaAbaPertamaDetik = jadwalPertama
                ? (jadwalPertama.durasiUcapan + marginAbaAbaDetik)
                : 0;

            const anchorAktif = sesuaikanAnchorPersiapanAwal({
                anchorDasar,
                durasiCountInDetik: anchorDasar.durasiCountInDetik,
                persiapanAbaAbaPertamaDetik,
            });

            this.mulaiLagu = anchorAktif.mulaiLagu;
            this.mulaiCountIn = anchorAktif.mulaiCountIn;
            this.waktuMulaiOffset = anchorAktif.waktuMulaiOffset;
            this.waktuLead = anchorAktif.waktuLead;

            // Update remaining events in queue
            this.kalibrasiUlangJadwal();
        }
    }

    /**
     * Mengatur ulang anchor waktu event yang belum berbunyi ketika offset berubah live.
     */
    kalibrasiUlangJadwal() {
        if (!this.dataTimeline) return;
        const detikPerBeat = 60.0 / this.nilaiBpm;
        const marginAbaAbaDetik = Math.max(0, Number(this.marginAbaAbaMs ?? 1000) / 1000.0);
        let waktuBeatSebelumnya = this.waktuDasar;

        for (let indeksChord = 0; indeksChord < this.daftarChordTerjadwal.length; indeksChord++) {
            const acaraChord = this.daftarChordTerjadwal[indeksChord];
            const waktuBeat = this.mulaiLagu + (acaraChord.start_beat - 1) * detikPerBeat;
            const batasMulaiMinimal = indeksChord === 0 ? this.waktuDasar : Math.max(this.waktuDasar, waktuBeatSebelumnya);
            const { waktuMulai } = hitungWaktuJadwalChord({
                waktuBeat,
                durasiUcapan: acaraChord.durasiUcapan,
                marginAbaAbaDetik,
                batasMulaiMinimal,
            });

            acaraChord.waktuBeat = waktuBeat;
            acaraChord.waktuMulai = waktuMulai;

            const chordBerikutnya = this.daftarChordTerjadwal[indeksChord + 1];
            const beatBerikutnya = chordBerikutnya ? chordBerikutnya.start_beat : (this.beatAkhir || acaraChord.start_beat) + 1;
            acaraChord.waktuSelesaiAktif = this.mulaiLagu + (beatBerikutnya - 1) * detikPerBeat;
            waktuBeatSebelumnya = waktuBeat;
        }

        for (const acaraBeat of this.daftarBeatTerjadwal) {
            acaraBeat.waktuDetak = this.mulaiLagu + (acaraBeat.nomorBeat - 1) * detikPerBeat;
        }
    }

    /**
     * Menghasilkan bunyi klik sintetis metronom berkualitas tinggi (synthesized Web Audio).
     */
    bunyikanKlikMetronom(waktuKlik, apakahAksen = false) {
        if (!this.konteksAudio || !this.sedangMemutar) return;

        const osilatorKlik = this.konteksAudio.createOscillator();
        const amplopGain = this.konteksAudio.createGain();

        // Frekuensi lebih tinggi untuk downbeat (beat 1 bar)
        osilatorKlik.frequency.setValueAtTime(apakahAksen ? 1200 : 800, waktuKlik);
        osilatorKlik.type = 'triangle';

        amplopGain.gain.setValueAtTime(1.0, waktuKlik);
        amplopGain.gain.exponentialRampToValueAtTime(0.001, waktuKlik + 0.04);

        osilatorKlik.connect(amplopGain);
        amplopGain.connect(this.gainMetronom);

        osilatorKlik.start(waktuKlik);
        osilatorKlik.stop(waktuKlik + 0.05);

        this.daftarSumberAktif.push(osilatorKlik);
    }

    /**
     * Memulai sesi latihan dari awal.
     * Menolak memulai pemutaran (termasuk metronom) apabila syarat pemutaran belum terpenuhi.
     *
     * @returns {Promise<boolean>}
     */
    async putar() {
        if (!this.dataTimeline) {
            return false;
        }

        if (!this.bisaDiputar()) {
            this.hentikan();
            return false;
        }

        // Inisialisasi dan resume AudioContext secara sinkron dari interaksi klik Putar
        this.inisialisasiKonteks();
        this.hentikan(); // Hentikan jika sedang berjalan

        if (this.konteksAudio.state === 'suspended') {
            await this.konteksAudio.resume();
        }

        try {
            await this.pastikanBufferTerdekode();
        } catch (galat) {
            console.error('Gagal mendecode aset audio:', galat);
            this.hentikan();
            return false;
        }

        this.sedangMemutar = true;
        this.nomorBeatVisualTerakhir = null;
        this.persepuluhDetikTerakhir = null;
        this.hitunganBeatSaatIni = 0;
        const jedaAmanBuffer = 0.1; // Buffer awal audio context
        this.waktuDasar = this.konteksAudio.currentTime + jedaAmanBuffer;

        const beatPerBar = this.pembilangBar;
        const anchorDasar = this.ambilAnchorSaatIni();

        // Persiapkan daftar semua placement lengkap
        const semuaPenempatan = [];
        if (this.dataTimeline.sections) {
            for (const itemSection of this.dataTimeline.sections) {
                if (itemSection.lines) {
                    for (const itemBaris of itemSection.lines) {
                        if (itemBaris.placements) {
                            for (const itemPenempatan of itemBaris.placements) {
                                if (itemPenempatan.position !== null && itemPenempatan.start_beat !== null) {
                                    semuaPenempatan.push(itemPenempatan);
                                }
                            }
                        }
                    }
                }
            }
        }

        // Urutkan placement berdasarkan nomor beat global
        semuaPenempatan.sort((itemA, itemB) => itemA.start_beat - itemB.start_beat);

        const marginAbaAbaDetik = Math.max(0, Number(this.marginAbaAbaMs ?? 1000) / 1000.0);

        // Persiapan awal chord pertama terpisah dari hitungAnchorWaktu():
        // T_persiapan = max(T_countIn, D1 + M_cue), tanpa mengubah relasi offset backing terhadap Beat 1.
        const penempatanPertama = semuaPenempatan.length > 0 ? semuaPenempatan[0] : null;
        const urlPertama = penempatanPertama?.chord?.audio_url || null;
        const bufferPertama = urlPertama ? this.petaBufferChord.get(urlPertama) : null;
        const durasiPertama = (penempatanPertama && bufferPertama)
            ? this.ambilDurasiAbaAbaEfektif(urlPertama, bufferPertama)
            : 0;
        const persiapanAbaAbaPertamaDetik = (penempatanPertama && bufferPertama)
            ? (durasiPertama + marginAbaAbaDetik)
            : 0;

        const anchorTersesuai = sesuaikanAnchorPersiapanAwal({
            anchorDasar,
            durasiCountInDetik: anchorDasar.durasiCountInDetik,
            persiapanAbaAbaPertamaDetik,
        });

        const {
            detikPerBeat,
            waktuLead,
            mulaiLagu,
            mulaiCountIn,
            waktuMulaiOffset,
            waktuAudioMulaiBacking,
            offsetBufferBacking,
            adaBacking,
        } = anchorTersesuai;

        this.waktuLead = waktuLead;
        this.mulaiLagu = mulaiLagu;
        this.mulaiCountIn = mulaiCountIn;
        this.waktuMulaiOffset = waktuMulaiOffset;

        // Hitung akhir lagu (§7.4):
        // - Jika ada placement chord: akhir bar yang memuat start_beat tertinggi
        // - Jika tanpa chord & ada backing track: panjang durasi backing track
        // - Jika tanpa chord & tanpa backing track: mode metronom kontinyu hingga Stop ditekan
        let beatAkhir = beatPerBar;
        if (semuaPenempatan.length > 0) {
            this.apakahMetronomKontinyu = false;
            let beatTertinggi = 1;
            for (const itemPenempatan of semuaPenempatan) {
                if (itemPenempatan.start_beat > beatTertinggi) {
                    beatTertinggi = itemPenempatan.start_beat;
                }
            }
            const totalBar = Math.ceil(beatTertinggi / beatPerBar);
            beatAkhir = totalBar * beatPerBar;
            this.waktuSelesaiLagu = this.mulaiLagu + beatAkhir * detikPerBeat;
        } else if (adaBacking && this.bufferBackingTrack) {
            this.apakahMetronomKontinyu = false;
            const sisaDetikBacking = Math.max(detikPerBeat, this.bufferBackingTrack.duration - this.offsetBackingTrack);
            const totalBar = Math.max(1, Math.ceil((sisaDetikBacking / detikPerBeat) / beatPerBar));
            beatAkhir = totalBar * beatPerBar;
            this.waktuSelesaiLagu = this.mulaiLagu + beatAkhir * detikPerBeat;
        } else {
            this.apakahMetronomKontinyu = true;
            beatAkhir = beatPerBar * 2;
            this.waktuSelesaiLagu = Infinity;
        }

        // 1. Persiapkan & jadwalkan beat metronom dari count-in (-beatPerBar+1 sampai beatAkhir)
        this.daftarBeatTerjadwal = [];
        for (let nomorBeat = -beatPerBar + 1; nomorBeat <= beatAkhir; nomorBeat++) {
            const waktuDetak = this.mulaiLagu + (nomorBeat - 1) * detikPerBeat;
            const apakahCountIn = nomorBeat <= 0;
            const nomorBar = apakahCountIn ? 0 : Math.floor((nomorBeat - 1) / beatPerBar) + 1;
            const beatDalamBar = apakahCountIn ? (nomorBeat + beatPerBar) : ((nomorBeat - 1) % beatPerBar) + 1;
            const apakahAksen = beatDalamBar === 1;

            const jadwalkanDiAwal = !this.apakahMetronomKontinyu && waktuDetak >= this.waktuDasar - 0.001;
            if (jadwalkanDiAwal) {
                this.bunyikanKlikMetronom(Math.max(waktuDetak, this.waktuDasar), apakahAksen);
            }

            this.daftarBeatTerjadwal.push({
                nomorBeat,
                waktuDetak,
                nomorBar,
                beatDalamBar,
                apakahAksen,
                sudahDipicu: jadwalkanDiAwal,
            });
        }

        // 2. Putar backing track jika ada
        if (adaBacking) {
            this.sumberBackingAktif = this.konteksAudio.createBufferSource();
            this.sumberBackingAktif.buffer = this.bufferBackingTrack;
            this.sumberBackingAktif.connect(this.gainBackingTrack);

            // Backing track mulai tepat pada waktuAudioMulaiBacking (offset selesai bersamaan dengan count-in)
            this.sumberBackingAktif.start(waktuAudioMulaiBacking, offsetBufferBacking);
        }

        // 3. Jadwalkan seluruh suara chord TTS: Tstart = Tbeat - D_speech - Mcue
        this.beatAkhir = beatAkhir;
        this.daftarChordTerjadwal = [];
        let waktuBeatSebelumnya = this.waktuDasar;

        for (let indeksPenempatan = 0; indeksPenempatan < semuaPenempatan.length; indeksPenempatan++) {
            const itemPenempatan = semuaPenempatan[indeksPenempatan];
            const urlAudio = itemPenempatan.chord?.audio_url || null;
            const bufferChord = urlAudio ? this.petaBufferChord.get(urlAudio) : null;
            const durasiUcapan = this.ambilDurasiAbaAbaEfektif(urlAudio, bufferChord);

            const waktuBeat = this.mulaiLagu + (itemPenempatan.start_beat - 1) * detikPerBeat;
            const batasMulaiMinimal = indeksPenempatan === 0 ? this.waktuDasar : Math.max(this.waktuDasar, waktuBeatSebelumnya);
            const { waktuMulai: waktuJadwal } = hitungWaktuJadwalChord({
                waktuBeat,
                durasiUcapan,
                marginAbaAbaDetik,
                batasMulaiMinimal,
            });

            const penempatanBerikutnya = semuaPenempatan[indeksPenempatan + 1];
            const beatBerikutnya = penempatanBerikutnya ? penempatanBerikutnya.start_beat : beatAkhir + 1;
            const waktuSelesaiAktif = this.mulaiLagu + (beatBerikutnya - 1) * detikPerBeat;

            if (bufferChord && waktuJadwal < this.waktuSelesaiLagu) {
                const sumberAudio = this.konteksAudio.createBufferSource();
                sumberAudio.buffer = bufferChord;
                sumberAudio.connect(this.gainSuaraChord);
                sumberAudio.start(waktuJadwal);
                this.daftarSumberAktif.push(sumberAudio);
            }

            this.daftarChordTerjadwal.push({
                idPenempatan: itemPenempatan.id,
                namaChord: itemPenempatan.chord?.name || '',
                urlAudio,
                start_beat: itemPenempatan.start_beat,
                bufferChord,
                durasiUcapan,
                waktuMulai: waktuJadwal,
                waktuBeat,
                waktuSelesaiAktif,
                statusSaatIni: 'normal',
            });

            waktuBeatSebelumnya = waktuBeat;
        }

        if (this.saatStatusPutarBerubah) {
            this.saatStatusPutarBerubah('playing');
        }

        // Jalankan loop lookahead segera hanya jika mode metronom kontinyu aktif
        if (this.apakahMetronomKontinyu) {
            this.jalankanLoopPenjadwal();
            this.idIntervalPenjadwal = setInterval(() => this.jalankanLoopPenjadwal(), this.intervalJagaMs);
        }

        // Jalankan loop visual 60fps tersinkronisasi langsung dengan AudioContext.currentTime
        this.idFrameVisual = requestAnimationFrame(() => this.jalankanLoopVisual());

        return true;
    }

    /**
     * Loop lookahead khusus untuk memperpanjang ketukan pada mode metronom kontinyu.
     */
    jalankanLoopPenjadwal() {
        if (!this.sedangMemutar || !this.konteksAudio || !this.apakahMetronomKontinyu) return;

        const waktuSaatIni = this.konteksAudio.currentTime;
        const batasJadwal = waktuSaatIni + this.jendelaJadwalDetik;
        const detikPerBeat = 60.0 / this.nilaiBpm;
        const beatPerBar = this.pembilangBar;

        if (this.daftarBeatTerjadwal.length > 0) {
            let beatTerakhir = this.daftarBeatTerjadwal[this.daftarBeatTerjadwal.length - 1];

            while (beatTerakhir.waktuDetak <= batasJadwal + 1.0) {
                const nomorBerikutnya = beatTerakhir.nomorBeat + 1;
                const waktuDetak = this.mulaiLagu + (nomorBerikutnya - 1) * detikPerBeat;
                const nomorBar = Math.floor((nomorBerikutnya - 1) / beatPerBar) + 1;
                const beatDalamBar = ((nomorBerikutnya - 1) % beatPerBar) + 1;
                const objekBeatBerikutnya = {
                    nomorBeat: nomorBerikutnya,
                    waktuDetak,
                    nomorBar,
                    beatDalamBar,
                    apakahAksen: beatDalamBar === 1,
                    sudahDipicu: false,
                };
                this.daftarBeatTerjadwal.push(objekBeatBerikutnya);
                beatTerakhir = objekBeatBerikutnya;
            }
        }

        for (const itemBeat of this.daftarBeatTerjadwal) {
            if (!itemBeat.sudahDipicu && itemBeat.waktuDetak <= batasJadwal) {
                if (itemBeat.waktuDetak >= waktuSaatIni - 0.05) {
                    this.bunyikanKlikMetronom(Math.max(itemBeat.waktuDetak, waktuSaatIni), itemBeat.apakahAksen);
                }
                itemBeat.sudahDipicu = true;
            }
        }

        // Bersihkan ketukan yang sudah terlewati agar memori tetap stabil
        while (this.daftarBeatTerjadwal.length > 32 && this.daftarBeatTerjadwal[0].sudahDipicu && this.daftarBeatTerjadwal[0].waktuDetak < waktuSaatIni - detikPerBeat) {
            this.daftarBeatTerjadwal.shift();
        }
    }

    /**
     * Loop pembaruan antarmuka visual (counter birama/ketukan, highlight chord, akhir lagu)
     * yang membaca AudioContext.currentTime langsung agar bebas timer drift.
     */
    jalankanLoopVisual() {
        if (!this.sedangMemutar || !this.konteksAudio) return;

        const waktuSaatIni = this.konteksAudio.currentTime;

        // 1. Akhiri sesi tepat di akhir birama terakhir lagu (untuk lagu berdurasi terbatas)
        if (!this.apakahMetronomKontinyu && waktuSaatIni >= this.waktuSelesaiLagu) {
            this.hentikan();
            if (this.saatLaguSelesai) {
                this.saatLaguSelesai();
            }
            return;
        }

        // 2. Perbarui indikator beat/birama aktif berdasarkan AudioContext.currentTime
        const waktuEfektif = Math.max(waktuSaatIni, this.waktuDasar);
        const detakPersepuluh = Math.round(Math.max(0, this.mulaiLagu - waktuEfektif) * 10);

        if (waktuSaatIni < this.mulaiCountIn) {
            if (this.saatDetakIntro && detakPersepuluh !== this.persepuluhDetikTerakhir) {
                this.persepuluhDetikTerakhir = detakPersepuluh;
                const sisaKeCountIn = Math.max(0, this.mulaiCountIn - waktuEfektif);
                const sisaKeLagu = Math.max(0, this.mulaiLagu - waktuEfektif);
                this.saatDetakIntro(sisaKeCountIn, sisaKeLagu, this.offsetBackingTrack > 0);
            }
        } else if (this.saatDetakBeat && this.daftarBeatTerjadwal.length > 0) {
            let beatAktif = null;
            for (let indeksBeat = 0; indeksBeat < this.daftarBeatTerjadwal.length; indeksBeat++) {
                const itemBeat = this.daftarBeatTerjadwal[indeksBeat];
                if (waktuSaatIni >= itemBeat.waktuDetak) {
                    beatAktif = itemBeat;
                } else {
                    break;
                }
            }

            if (beatAktif && beatAktif.nomorBeat !== this.nomorBeatVisualTerakhir) {
                this.nomorBeatVisualTerakhir = beatAktif.nomorBeat;
                this.hitunganBeatSaatIni = beatAktif.nomorBeat <= 0
                    ? beatAktif.nomorBeat + this.pembilangBar
                    : beatAktif.beatDalamBar;
                this.saatDetakBeat(beatAktif.nomorBeat, beatAktif.nomorBar, beatAktif.apakahAksen);
            }

            if (
                waktuSaatIni < this.mulaiLagu &&
                this.offsetBackingTrack > 0 &&
                this.saatDetakCountIn &&
                detakPersepuluh !== this.persepuluhDetikTerakhir
            ) {
                this.persepuluhDetikTerakhir = detakPersepuluh;
                const sisaOffset = Math.max(0, this.mulaiLagu - waktuEfektif);
                const offsetSudahMulai = waktuEfektif >= this.waktuMulaiOffset;
                const waktuMenujuMulaiOffset = Math.max(0, this.waktuMulaiOffset - waktuEfektif);
                this.saatDetakCountIn(
                    this.hitunganBeatSaatIni || 1,
                    this.pembilangBar,
                    sisaOffset,
                    offsetSudahMulai,
                    waktuMenujuMulaiOffset
                );
            }
        }

        // 3. Perbarui sorotan visual chord aktif dan sudah dimainkan
        for (const itemChordTerjadwal of this.daftarChordTerjadwal) {
            if (waktuSaatIni >= itemChordTerjadwal.waktuBeat && waktuSaatIni < itemChordTerjadwal.waktuSelesaiAktif) {
                if (itemChordTerjadwal.statusSaatIni !== 'active') {
                    itemChordTerjadwal.statusSaatIni = 'active';
                    if (this.saatStatusChordBerubah) {
                        this.saatStatusChordBerubah(itemChordTerjadwal.idPenempatan, 'active');
                    }
                }
            } else if (waktuSaatIni >= itemChordTerjadwal.waktuSelesaiAktif) {
                if (itemChordTerjadwal.statusSaatIni !== 'played') {
                    itemChordTerjadwal.statusSaatIni = 'played';
                    if (this.saatStatusChordBerubah) {
                        this.saatStatusChordBerubah(itemChordTerjadwal.idPenempatan, 'played');
                    }
                }
            }
        }

        this.idFrameVisual = requestAnimationFrame(() => this.jalankanLoopVisual());
    }

    /**
     * Menghentikan seluruh audio playback dan mereset status.
     */
    hentikan() {
        if (this.idIntervalPenjadwal) {
            clearInterval(this.idIntervalPenjadwal);
            this.idIntervalPenjadwal = null;
        }

        if (this.idFrameVisual) {
            cancelAnimationFrame(this.idFrameVisual);
            this.idFrameVisual = null;
        }

        this.nomorBeatVisualTerakhir = null;
        this.persepuluhDetikTerakhir = null;
        this.hitunganBeatSaatIni = 0;

        if (this.sumberBackingAktif) {
            try {
                this.sumberBackingAktif.stop();
                this.sumberBackingAktif.disconnect();
            } catch (galat) {
                // Ignore if already stopped
            }
            this.sumberBackingAktif = null;
        }

        for (const sumberAktif of this.daftarSumberAktif) {
            try {
                sumberAktif.stop();
                sumberAktif.disconnect();
            } catch (galat) {
                // Ignore
            }
        }
        this.daftarSumberAktif = [];

        this.sedangMemutar = false;
        this.apakahMetronomKontinyu = false;

        // Reset status chord visual ke normal
        if (this.daftarChordTerjadwal) {
            for (const itemChordTerjadwal of this.daftarChordTerjadwal) {
                if (itemChordTerjadwal.statusSaatIni !== 'normal' && this.saatStatusChordBerubah) {
                    this.saatStatusChordBerubah(itemChordTerjadwal.idPenempatan, 'normal');
                }
                itemChordTerjadwal.statusSaatIni = 'normal';
            }
        }

        if (this.saatStatusPutarBerubah) {
            this.saatStatusPutarBerubah('stopped');
        }
    }
}
