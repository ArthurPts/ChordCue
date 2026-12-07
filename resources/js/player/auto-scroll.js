/**
 * ChordCue Player Auto-Scroll Module (Opsi C — Interpolasi Linear Per-Segmen Beat -> DOM Y)
 *
 * Modul Vanilla JS mandiri untuk menggulir halaman Player secara otomatis mengikuti BPM
 * sejak Beat 1 (`mulaiLagu`) hingga chord terakhir selesai dibacakan oleh TTS.
 * Memetakan `start_beat` tiap baris visual chord (`#placement-{id}`) ke koordinat Y DOM
 * secara monotonik agar sorotan chord aktif selalu sejajar di area baca walau tinggi
 * section, wrapping baris, kepadatan chord, maupun urutan data beat bervariasi.
 *
 * Mematuhi CHORDCUE_RULES.md §8 (terpisah dari Alpine.js) dan AUTOSCROLL_PLAN.md.
 */

export const KUNCI_PENYIMPANAN_GULIR_OTOMATIS = 'chordcue.player.autoScroll';
export const PIKSEL_PER_BEAT_BAWAAN = 12;
const EPSILON_GULIR_PX = 0.5;
const TOLERANSI_GULIR_MANUAL_PX = 12;
const TOLERANSI_GABUNG_BARIS_PX = 8;
const JEDA_UBAH_UKURAN_MS = 150;
const TOMBOL_GULIR_MANUAL = new Set([
    'ArrowUp',
    'ArrowDown',
    'PageUp',
    'PageDown',
    'Home',
    'End',
    ' ',
]);

/**
 * Membatasi nilai numerik ke dalam rentang [batasBawah, batasAtas].
 *
 * @param {number} nilaiAngka
 * @param {number} batasBawah
 * @param {number} batasAtas
 * @returns {number}
 */
function batasiNilai(nilaiAngka, batasBawah, batasAtas) {
    return Math.min(batasAtas, Math.max(batasBawah, nilaiAngka));
}

/**
 * Menentukan status awal toggle Gulir Otomatis:
 * - Jika ada preferensi tersimpan di localStorage ('true' / 'false'), pakai itu.
 * - Jika belum ada: default ON, namun otomatis OFF bila `prefers-reduced-motion: reduce`.
 *
 * @param {Object} paramAwal
 * @returns {boolean}
 */
export function tentukanGulirOtomatisAwal({ nilaiTersimpan = null, preferensiKurangiGerak = false } = {}) {
    if (nilaiTersimpan === 'true') {
        return true;
    }
    if (nilaiTersimpan === 'false') {
        return false;
    }
    return !Boolean(preferensiKurangiGerak);
}

/**
 * Membaca preferensi awal Gulir Otomatis dari browser (localStorage + media query).
 *
 * @returns {boolean}
 */
export function bacaGulirOtomatisTersimpan() {
    let nilaiTersimpan = null;
    try {
        if (typeof window !== 'undefined' && window.localStorage) {
            nilaiTersimpan = window.localStorage.getItem(KUNCI_PENYIMPANAN_GULIR_OTOMATIS);
        }
    } catch (galat) {
        nilaiTersimpan = null;
    }

    let preferensiKurangiGerak = false;
    try {
        if (typeof window !== 'undefined' && typeof window.matchMedia === 'function') {
            preferensiKurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        }
    } catch (galat) {
        preferensiKurangiGerak = false;
    }

    return tentukanGulirOtomatisAwal({ nilaiTersimpan, preferensiKurangiGerak });
}

/**
 * Menyimpan preferensi Gulir Otomatis ke localStorage.
 *
 * @param {boolean} apakahAktif
 */
export function simpanGulirOtomatis(apakahAktif) {
    try {
        if (typeof window !== 'undefined' && window.localStorage) {
            window.localStorage.setItem(KUNCI_PENYIMPANAN_GULIR_OTOMATIS, apakahAktif ? 'true' : 'false');
        }
    } catch (galat) {
        // Abaikan bila localStorage diblokir mode privasi browser
    }
}

/**
 * Menyusun daftar anchor monotonik `[{ nilaiBeat, posisiY }, ...]` dari posisi DOM placement chord:
 * - Menggunakan filter suffix-minimum agar satu chord yang beat-nya tidak berurutan terhadap
 *   posisi baris tidak merusak seluruh anchor berikutnya.
 * - Menggabungkan chord pada baris horizontal yang sama (`±8px`) agar gulir halus tanpa stop-and-go.
 *
 * @param {Object} paramAnchor
 * @returns {Array<{nilaiBeat: number, posisiY: number}>}
 */
export function susunAnchorGulirBeat({
    daftarPosisiPenempatan = [],
    posisiYAwal = 0,
    posisiYAkhir = 0,
    anchorBacaY = 0,
    beatAkhirGulir = 1,
} = {}) {
    const beatAkhirAman = Math.max(1.01, Number(beatAkhirGulir || 1.01));
    const daftarAnchor = [{ nilaiBeat: 1, posisiY: posisiYAwal }];

    if (posisiYAkhir <= posisiYAwal) {
        return daftarAnchor;
    }

    // Urutkan placement berdasarkan start_beat naik dan hitung posisiYMentah ter-clamp
    const daftarTerurut = [...daftarPosisiPenempatan]
        .filter((itemPosisi) => itemPosisi && Number.isFinite(Number(itemPosisi.nilaiBeat)) && Number.isFinite(Number(itemPosisi.posisiAtasDokumen)))
        .sort((itemA, itemB) => Number(itemA.nilaiBeat) - Number(itemB.nilaiBeat))
        .map((itemPosisi) => ({
            nilaiBeat: Number(itemPosisi.nilaiBeat),
            posisiYMentah: batasiNilai(Number(itemPosisi.posisiAtasDokumen) - Number(anchorBacaY), posisiYAwal, posisiYAkhir),
        }));

    // Suffix-minimum mencegah satu placement out-of-order melonjak ke bawah dan menelan sisa anchor
    const daftarPosisiYHalus = new Array(daftarTerurut.length);
    for (let indeks = daftarTerurut.length - 1; indeks >= 0; indeks--) {
        daftarPosisiYHalus[indeks] = indeks === daftarTerurut.length - 1
            ? daftarTerurut[indeks].posisiYMentah
            : Math.min(daftarTerurut[indeks].posisiYMentah, daftarPosisiYHalus[indeks + 1]);
    }

    let posisiYTerakhir = posisiYAwal;

    for (let indeks = 0; indeks < daftarTerurut.length; indeks++) {
        const nilaiBeat = daftarTerurut[indeks].nilaiBeat;
        if (nilaiBeat <= 1 || nilaiBeat >= beatAkhirAman) {
            continue;
        }

        const kandidatY = daftarPosisiYHalus[indeks];

        // Hanya tambahkan anchor baru bila posisi Y benar-benar turun melewati toleransi 1 baris,
        // agar chord pada baris yang sama tidak menciptakan segmen datar (stop-and-go).
        if (kandidatY > posisiYTerakhir + TOLERANSI_GABUNG_BARIS_PX) {
            const anchorSebelumnya = daftarAnchor[daftarAnchor.length - 1];
            if (nilaiBeat > anchorSebelumnya.nilaiBeat) {
                daftarAnchor.push({ nilaiBeat, posisiY: kandidatY });
                posisiYTerakhir = kandidatY;
            }
        }
    }

    // Pastikan anchor akhir selalu berakhir di posisiYAkhir tepat pada beatAkhirGulir (atau sebelumnya jika sudah mencapai posisiYAkhir)
    const anchorTerakhir = daftarAnchor[daftarAnchor.length - 1];
    if (anchorTerakhir.posisiY < posisiYAkhir - 0.5) {
        daftarAnchor.push({ nilaiBeat: beatAkhirAman, posisiY: posisiYAkhir });
    }

    return daftarAnchor;
}

/**
 * Menghitung metrik & tabel anchor auto-scroll (Opsi C) dengan fallback otomatis ke Opsi B/A:
 * - Lagu dengan chord + elemen DOM `#placement-{id}`:
 *   - Garis baca (`anchorBacaY`) diselaraskan dengan posisi awal chord pertama agar tidak macet di awal lagu.
 *   - Batas akhir gulir (`posisiYAkhir`) dibatasi pada posisi chord beat terakhir (bukan lirik tanpa beat di bawahnya),
 *     sehingga lagu dengan chord parsial tidak melompat liar di akhir.
 *   - Dimulai di Beat 1 (`posisiYAwal`) dan berakhir tepat saat chord terakhir selesai dibacakan (`waktuAkhirUcapanChordTerakhir`).
 * - Lagu tanpa chord + backing track: 2 anchor `[(1, posisiYAwal), (1 + beatAkhir, posisiYAkhir)]` (linear penuh).
 * - Metronom kontinyu tanpa chord/backing track: kecepatan konstan `pikselPerBeatBawaan`.
 *
 * @param {Object} paramMetrik
 * @returns {Object}
 */
export function hitungMetrikGulirOtomatis({
    atasLembar = 0,
    bawahLembar = 0,
    bawahSticky = 0,
    tinggiViewport = 0,
    tinggiDokumen = 0,
    daftarPosisiPenempatan = [],
    cuplikanJam = {},
    pikselPerBeatBawaan = PIKSEL_PER_BEAT_BAWAAN,
} = {}) {
    const batasGulirMaks = Math.max(0, Number(tinggiDokumen) - Number(tinggiViewport));
    const posisiYAwal = batasiNilai(Number(atasLembar) - Number(bawahSticky) - 12, 0, batasGulirMaks);
    const posisiAkhirLembarY = batasiNilai(Number(bawahLembar) - Number(tinggiViewport) + 24, posisiYAwal, batasGulirMaks);

    const nilaiBpm = Math.max(1, Number(cuplikanJam?.nilaiBpm || 80));
    const waktuBeatSatu = Number(cuplikanJam?.waktuBeatSatu || 0);
    const detikPerBeat = 60.0 / nilaiBpm;

    const daftarPenempatanValid = Array.isArray(daftarPosisiPenempatan)
        ? daftarPosisiPenempatan
            .filter((itemPosisi) => itemPosisi && Number.isFinite(Number(itemPosisi.nilaiBeat)) && Number.isFinite(Number(itemPosisi.posisiAtasDokumen)))
            .sort((itemA, itemB) => Number(itemA.nilaiBeat) - Number(itemB.nilaiBeat))
        : [];

    const tinggiTerlihat = Math.max(120, Number(tinggiViewport) - Number(bawahSticky));
    const zonaBacaBawaan = batasiNilai(tinggiTerlihat * 0.22, 32, 120);
    let anchorBacaY = Number(bawahSticky) + zonaBacaBawaan;

    // Selaraskan anchorBacaY dengan posisi awal chord pertama di layar saat scrollY = posisiYAwal
    // agar transisi dari baris 1 ke baris 2 langsung mulus tanpa perlambatan awal.
    if (cuplikanJam?.adaChord && daftarPenempatanValid.length > 0) {
        const posisiYChordPertama = Number(daftarPenempatanValid[0].posisiAtasDokumen) - posisiYAwal;
        const batasBacaMinY = Number(bawahSticky) + 24;
        const batasBacaMaksY = Number(bawahSticky) + Math.min(120, Math.max(48, tinggiTerlihat * 0.28));
        anchorBacaY = batasiNilai(posisiYChordPertama, batasBacaMinY, batasBacaMaksY);
    }

    // Untuk lagu ber-chord, akhiri target gulir di posisi chord beat terakhir (ter-clamp ke posisiAkhirLembarY)
    // agar lagu yang hanya sebagian barisnya diberi beat tidak melompat melewati lirik tanpa beat di bawahnya.
    let posisiYAkhir = posisiAkhirLembarY;
    if (cuplikanJam?.adaChord && daftarPenempatanValid.length > 0) {
        const posisiAtasChordTerakhir = Number(daftarPenempatanValid[daftarPenempatanValid.length - 1].posisiAtasDokumen);
        const targetYChordTerakhir = batasiNilai(posisiAtasChordTerakhir - anchorBacaY, posisiYAwal, posisiAkhirLembarY);
        posisiYAkhir = targetYChordTerakhir;
    }

    const jarakTotalGulir = Math.max(0, posisiYAkhir - posisiYAwal);

    if (jarakTotalGulir <= 0) {
        return {
            bisaDigulir: false,
            perluPenyelarasanAwal: posisiYAwal > 0 && Number(bawahLembar) > Number(tinggiViewport),
            posisiYAwal,
            posisiYAkhir,
            jarakTotalGulir: 0,
            anchorBacaY,
            totalBeatGulir: 0,
            waktuTargetAkhir: waktuBeatSatu,
            daftarAnchor: [{ nilaiBeat: 1, posisiY: posisiYAwal }],
        };
    }

    let totalBeatGulir = 0;
    let waktuTargetAkhir = waktuBeatSatu;

    if (cuplikanJam?.adaChord) {
        const akhirUcapan = Number(cuplikanJam.waktuAkhirUcapanChordTerakhir);
        const akhirLagu = Number(cuplikanJam.waktuSelesaiLagu);

        if (Number.isFinite(akhirUcapan) && akhirUcapan > waktuBeatSatu) {
            waktuTargetAkhir = akhirUcapan;
        } else if (Number.isFinite(akhirLagu) && akhirLagu > waktuBeatSatu) {
            waktuTargetAkhir = akhirLagu;
        } else {
            const beatCadangan = Math.max(1, Number(cuplikanJam.beatAkhir || 1));
            waktuTargetAkhir = waktuBeatSatu + beatCadangan * detikPerBeat;
        }

        totalBeatGulir = Math.max(0.01, (waktuTargetAkhir - waktuBeatSatu) * (nilaiBpm / 60.0));
    } else if (!cuplikanJam?.apakahMetronomKontinyu) {
        totalBeatGulir = Math.max(1, Number(cuplikanJam?.beatAkhir || 1));
        waktuTargetAkhir = waktuBeatSatu + totalBeatGulir * detikPerBeat;
    } else {
        const pikselPerBeat = Math.max(1, Number(pikselPerBeatBawaan || PIKSEL_PER_BEAT_BAWAAN));
        totalBeatGulir = jarakTotalGulir / pikselPerBeat;
        waktuTargetAkhir = waktuBeatSatu + totalBeatGulir * detikPerBeat;
    }

    const beatAkhirGulir = 1 + totalBeatGulir;
    const daftarAnchor = susunAnchorGulirBeat({
        daftarPosisiPenempatan: cuplikanJam?.adaChord ? daftarPenempatanValid : [],
        posisiYAwal,
        posisiYAkhir,
        anchorBacaY,
        beatAkhirGulir,
    });

    return {
        bisaDigulir: daftarAnchor.length >= 2,
        perluPenyelarasanAwal: posisiYAwal > 0 && Number(bawahLembar) > Number(tinggiViewport),
        posisiYAwal,
        posisiYAkhir,
        jarakTotalGulir,
        anchorBacaY,
        totalBeatGulir,
        waktuTargetAkhir,
        daftarAnchor,
    };
}

/**
 * Menghitung posisi gulir Y pada frame saat ini menggunakan interpolasi linear
 * di antara dua anchor `(beat_i, y_i)` dan `(beat_{i+1}, y_{i+1})`.
 * Selama pre-roll (`waktuSaatIni < waktuBeatSatu`), mengembalikan `posisiYAwal` tanpa pergerakan.
 *
 * @param {Object} paramInterpolasi
 * @returns {Object}
 */
export function hitungPosisiYGulirAnchor({
    waktuSaatIni = 0,
    waktuBeatSatu = 0,
    nilaiBpm = 80,
    daftarAnchor = [],
} = {}) {
    if (!Array.isArray(daftarAnchor) || daftarAnchor.length === 0) {
        return { waktuBerlaluDetik: 0, beatBerlalu: 0, beatSaatIni: 1, targetPosisiY: 0, sudahMencapaiAkhir: true };
    }

    const anchorPertama = daftarAnchor[0];
    const anchorTerakhir = daftarAnchor[daftarAnchor.length - 1];
    const waktuBerlaluDetik = Math.max(0, Number(waktuSaatIni) - Number(waktuBeatSatu));
    const bpmAman = Math.max(1, Number(nilaiBpm || 80));
    const beatBerlalu = waktuBerlaluDetik * (bpmAman / 60.0);
    const beatSaatIni = 1 + beatBerlalu;

    if (daftarAnchor.length === 1 || beatSaatIni <= anchorPertama.nilaiBeat) {
        return {
            waktuBerlaluDetik,
            beatBerlalu,
            beatSaatIni,
            targetPosisiY: anchorPertama.posisiY,
            sudahMencapaiAkhir: daftarAnchor.length === 1,
        };
    }

    if (beatSaatIni >= anchorTerakhir.nilaiBeat) {
        return {
            waktuBerlaluDetik,
            beatBerlalu,
            beatSaatIni,
            targetPosisiY: anchorTerakhir.posisiY,
            sudahMencapaiAkhir: true,
        };
    }

    for (let indeks = 0; indeks < daftarAnchor.length - 1; indeks++) {
        const anchorA = daftarAnchor[indeks];
        const anchorB = daftarAnchor[indeks + 1];
        if (beatSaatIni >= anchorA.nilaiBeat && beatSaatIni <= anchorB.nilaiBeat) {
            const rentangBeat = Math.max(1e-6, anchorB.nilaiBeat - anchorA.nilaiBeat);
            const rasioProgres = (beatSaatIni - anchorA.nilaiBeat) / rentangBeat;
            const targetPosisiY = anchorA.posisiY + rasioProgres * (anchorB.posisiY - anchorA.posisiY);
            const sudahMencapaiAkhir = targetPosisiY >= anchorTerakhir.posisiY - 0.001 && indeks === daftarAnchor.length - 2;

            return {
                waktuBerlaluDetik,
                beatBerlalu,
                beatSaatIni,
                targetPosisiY,
                sudahMencapaiAkhir,
            };
        }
    }

    return {
        waktuBerlaluDetik,
        beatBerlalu,
        beatSaatIni,
        targetPosisiY: anchorTerakhir.posisiY,
        sudahMencapaiAkhir: true,
    };
}

/**
 * Pengendali Auto-Scroll berbasis `requestAnimationFrame` yang membaca jam
 * `AudioContext.currentTime` secara pasif dari `MesinAudio.ambilCuplikanJam()`.
 */
export class PengendaliGulirOtomatis {
    constructor({ ambilJam, ambilElemenTapeDeck, ambilElemenLembarChord } = {}) {
        this.ambilJam = ambilJam;
        this.ambilElemenTapeDeck = ambilElemenTapeDeck;
        this.ambilElemenLembarChord = ambilElemenLembarChord;

        this.sedangAktif = false;
        this.sedangMenerapkanGulir = false;
        this.idFrameAnimasi = null;
        this.timerUbahUkuran = null;
        this.metrikGulir = null;
        this.cacheTataLetak = null;
        this.waktuBeatSatuTerakhir = null;
        this.waktuAkhirUcapanTerakhir = null;
        this.posisiYProgramatikTerakhir = 0;

        this.penanganInputManual = this.tanganiInputManual.bind(this);
        this.penanganTombolKeyboard = this.tanganiTombolKeyboard.bind(this);
        this.penanganGulirJendela = this.tanganiGulirJendela.bind(this);
        this.penanganUbahUkuran = this.tanganiUbahUkuran.bind(this);
    }

    /**
     * Mengukur posisi vertikal chord sheet, tinggi sticky Tape Deck, dan posisi DOM
     * setiap `#placement-{id}` sekali saja di luar rAF (bebas layout thrashing).
     * Memakai `document.documentElement.clientHeight` agar `batasGulirMaks` identik dengan batas gulir browser.
     *
     * @param {Object|null} cuplikanJam
     * @returns {Object|null}
     */
    ukurTataLetak(cuplikanJam) {
        if (typeof window === 'undefined' || typeof document === 'undefined') {
            return null;
        }

        const elemenLembarChord = this.ambilElemenLembarChord ? this.ambilElemenLembarChord() : null;
        if (!elemenLembarChord) {
            return null;
        }

        const elemenTapeDeck = this.ambilElemenTapeDeck ? this.ambilElemenTapeDeck() : null;
        let bawahSticky = 0;
        if (elemenTapeDeck) {
            const posisiAtasTerhitung = parseFloat(window.getComputedStyle(elemenTapeDeck).top);
            if (Number.isFinite(posisiAtasTerhitung)) {
                bawahSticky = posisiAtasTerhitung + elemenTapeDeck.offsetHeight;
            } else {
                bawahSticky = Math.max(0, elemenTapeDeck.getBoundingClientRect().bottom);
            }
        }

        const kotakLembar = elemenLembarChord.getBoundingClientRect();
        const posisiGulirY = window.scrollY || window.pageYOffset || 0;
        const tinggiViewport = document.documentElement.clientHeight || window.innerHeight;
        const tinggiDokumen = document.documentElement.scrollHeight;

        const daftarPosisiPenempatan = [];
        const daftarAnchorChord = Array.isArray(cuplikanJam?.daftarAnchorChord) ? cuplikanJam.daftarAnchorChord : [];
        for (const itemAnchor of daftarAnchorChord) {
            const elemenPenempatan = document.getElementById(`placement-${itemAnchor.idPenempatan}`);
            if (elemenPenempatan) {
                const kotakPenempatan = elemenPenempatan.getBoundingClientRect();
                daftarPosisiPenempatan.push({
                    nilaiBeat: itemAnchor.start_beat,
                    posisiAtasDokumen: kotakPenempatan.top + posisiGulirY,
                });
            }
        }

        return {
            atasLembar: kotakLembar.top + posisiGulirY,
            bawahLembar: kotakLembar.bottom + posisiGulirY,
            bawahSticky,
            tinggiViewport,
            tinggiDokumen,
            daftarPosisiPenempatan,
        };
    }

    /**
     * Memulai sesi auto-scroll: pindah ke awal chord sheet saat pre-roll,
     * tahan hingga Beat 1, lalu gulir halus antar-baris chord hingga chord terakhir selesai dibacakan.
     */
    mulai() {
        this.hentikan();

        const cuplikanJam = this.ambilJam ? this.ambilJam() : null;
        if (!cuplikanJam || !cuplikanJam.sedangMemutar) {
            return;
        }

        const tataLetak = this.ukurTataLetak(cuplikanJam);
        if (!tataLetak) {
            return;
        }

        const metrikGulir = hitungMetrikGulirOtomatis({ ...tataLetak, cuplikanJam });
        this.cacheTataLetak = tataLetak;
        this.metrikGulir = metrikGulir;
        this.waktuBeatSatuTerakhir = cuplikanJam.waktuBeatSatu;
        this.waktuAkhirUcapanTerakhir = cuplikanJam.waktuAkhirUcapanChordTerakhir;

        if (!metrikGulir.bisaDigulir) {
            // Untuk lagu pendek-sedang yang terpotong di bawah viewport saat scrollY = 0,
            // tetap sejajarkan ke posisiYAwal saat pre-roll agar seluruh chord sheet tampil penuh.
            if (metrikGulir.perluPenyelarasanAwal) {
                this.gulirProgramatikKe(metrikGulir.posisiYAwal);
            }
            return;
        }

        this.sedangAktif = true;
        this.gulirProgramatikKe(metrikGulir.posisiYAwal);
        this.pasangPendengar();
        this.idFrameAnimasi = window.requestAnimationFrame(() => this.langkahAnimasi());
    }

    /**
     * Menghentikan loop auto-scroll dan melepaskan listener tanpa mengubah posisi scroll.
     */
    hentikan() {
        this.sedangAktif = false;

        if (this.idFrameAnimasi !== null) {
            window.cancelAnimationFrame(this.idFrameAnimasi);
            this.idFrameAnimasi = null;
        }

        if (this.timerUbahUkuran !== null) {
            clearTimeout(this.timerUbahUkuran);
            this.timerUbahUkuran = null;
        }

        this.lepasPendengar();
    }

    hancurkan() {
        this.hentikan();
    }

    /**
     * Memindahkan scroll secara programatik lalu membaca kembali `window.scrollY` aktual
     * agar pembulatan DPI / batas clamp browser tidak pernah salah terdeteksi sebagai gulir manual.
     *
     * @param {number} targetPosisiY
     */
    gulirProgramatikKe(targetPosisiY) {
        this.sedangMenerapkanGulir = true;
        try {
            window.scrollTo({ top: targetPosisiY, behavior: 'instant' });
            this.posisiYProgramatikTerakhir = window.scrollY || window.pageYOffset || 0;
        } finally {
            this.sedangMenerapkanGulir = false;
        }
    }

    langkahAnimasi() {
        if (!this.sedangAktif) {
            return;
        }

        const cuplikanJam = this.ambilJam ? this.ambilJam() : null;
        if (!cuplikanJam || !cuplikanJam.sedangMemutar || !this.metrikGulir) {
            this.hentikan();
            return;
        }

        const posisiGulirSaatIni = window.scrollY || window.pageYOffset || 0;
        if (Math.abs(posisiGulirSaatIni - this.posisiYProgramatikTerakhir) > TOLERANSI_GULIR_MANUAL_PX) {
            this.hentikan();
            return;
        }

        // Kalibrasi ulang metrik ringan bila offset berubah live tanpa reflow DOM
        if (
            this.cacheTataLetak &&
            (cuplikanJam.waktuBeatSatu !== this.waktuBeatSatuTerakhir || cuplikanJam.waktuAkhirUcapanChordTerakhir !== this.waktuAkhirUcapanTerakhir)
        ) {
            this.metrikGulir = hitungMetrikGulirOtomatis({ ...this.cacheTataLetak, cuplikanJam });
            this.waktuBeatSatuTerakhir = cuplikanJam.waktuBeatSatu;
            this.waktuAkhirUcapanTerakhir = cuplikanJam.waktuAkhirUcapanChordTerakhir;
            if (!this.metrikGulir.bisaDigulir) {
                this.hentikan();
                return;
            }
        }

        const { targetPosisiY, sudahMencapaiAkhir } = hitungPosisiYGulirAnchor({
            waktuSaatIni: cuplikanJam.waktuSaatIni,
            waktuBeatSatu: cuplikanJam.waktuBeatSatu,
            nilaiBpm: cuplikanJam.nilaiBpm,
            daftarAnchor: this.metrikGulir.daftarAnchor,
        });

        if (Math.abs(targetPosisiY - posisiGulirSaatIni) >= EPSILON_GULIR_PX) {
            this.gulirProgramatikKe(targetPosisiY);
        }

        if (sudahMencapaiAkhir) {
            this.hentikan();
            return;
        }

        this.idFrameAnimasi = window.requestAnimationFrame(() => this.langkahAnimasi());
    }

    pasangPendengar() {
        window.addEventListener('wheel', this.penanganInputManual, { passive: true });
        window.addEventListener('touchstart', this.penanganInputManual, { passive: true });
        window.addEventListener('keydown', this.penanganTombolKeyboard, { passive: true });
        window.addEventListener('scroll', this.penanganGulirJendela, { passive: true });
        window.addEventListener('resize', this.penanganUbahUkuran, { passive: true });
    }

    lepasPendengar() {
        if (typeof window === 'undefined') {
            return;
        }
        window.removeEventListener('wheel', this.penanganInputManual);
        window.removeEventListener('touchstart', this.penanganInputManual);
        window.removeEventListener('keydown', this.penanganTombolKeyboard);
        window.removeEventListener('scroll', this.penanganGulirJendela);
        window.removeEventListener('resize', this.penanganUbahUkuran);
    }

    tanganiInputManual() {
        if (!this.sedangAktif) {
            return;
        }
        this.hentikan();
    }

    tanganiTombolKeyboard(acaraKeyboard) {
        if (!this.sedangAktif || !TOMBOL_GULIR_MANUAL.has(acaraKeyboard.key)) {
            return;
        }
        const namaTag = acaraKeyboard.target?.tagName;
        if (namaTag === 'INPUT' || namaTag === 'TEXTAREA' || namaTag === 'SELECT') {
            return;
        }
        this.hentikan();
    }

    tanganiGulirJendela() {
        if (!this.sedangAktif || this.sedangMenerapkanGulir) {
            return;
        }
        const posisiGulirSaatIni = window.scrollY || window.pageYOffset || 0;
        const selisihPosisi = Math.abs(posisiGulirSaatIni - this.posisiYProgramatikTerakhir);

        if (selisihPosisi > TOLERANSI_GULIR_MANUAL_PX) {
            this.hentikan();
        }
    }

    tanganiUbahUkuran() {
        if (!this.sedangAktif) {
            return;
        }
        if (this.timerUbahUkuran !== null) {
            clearTimeout(this.timerUbahUkuran);
        }
        this.timerUbahUkuran = setTimeout(() => {
            this.timerUbahUkuran = null;
            if (!this.sedangAktif) {
                return;
            }
            const cuplikanJam = this.ambilJam ? this.ambilJam() : null;
            const tataLetak = this.ukurTataLetak(cuplikanJam);
            if (!cuplikanJam || !cuplikanJam.sedangMemutar || !tataLetak) {
                return;
            }
            this.cacheTataLetak = tataLetak;
            this.metrikGulir = hitungMetrikGulirOtomatis({ ...tataLetak, cuplikanJam });
            this.posisiYProgramatikTerakhir = window.scrollY || window.pageYOffset || 0;
            if (!this.metrikGulir.bisaDigulir) {
                this.hentikan();
            }
        }, JEDA_UBAH_UKURAN_MS);
    }
}
