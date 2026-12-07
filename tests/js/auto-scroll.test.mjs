import test from 'node:test';
import assert from 'node:assert/strict';

import {
    PengendaliGulirOtomatis,
    susunAnchorGulirBeat,
    hitungPosisiYGulirAnchor,
    hitungMetrikGulirOtomatis,
    tentukanGulirOtomatisAwal,
} from '../../resources/js/player/auto-scroll.js';

test('tentukanGulirOtomatisAwal: default ON, otomatis OFF saat prefers-reduced-motion, dan menghormati localStorage', () => {
    assert.equal(tentukanGulirOtomatisAwal({ nilaiTersimpan: null, preferensiKurangiGerak: false }), true);
    assert.equal(tentukanGulirOtomatisAwal({ nilaiTersimpan: null, preferensiKurangiGerak: true }), false);
    assert.equal(tentukanGulirOtomatisAwal({ nilaiTersimpan: 'true', preferensiKurangiGerak: true }), true);
    assert.equal(tentukanGulirOtomatisAwal({ nilaiTersimpan: 'false', preferensiKurangiGerak: false }), false);
});

test('Opsi C: menyusun jangkar monotonik per baris visual (menggabungkan chord pada baris sama agar tidak stop-and-go)', () => {
    const daftarAnchor = susunAnchorGulirBeat({
        posisiYAwal: 100,
        posisiYAkhir: 1000,
        anchorBacaY: 300,
        beatAkhirGulir: 33,
        daftarPosisiPenempatan: [
            { nilaiBeat: 1, posisiAtasDokumen: 380 },
            { nilaiBeat: 5, posisiAtasDokumen: 380 },
            { nilaiBeat: 9, posisiAtasDokumen: 500 },
            { nilaiBeat: 13, posisiAtasDokumen: 502 },
            { nilaiBeat: 17, posisiAtasDokumen: 760 },
            { nilaiBeat: 21, posisiAtasDokumen: 760 },
            { nilaiBeat: 25, posisiAtasDokumen: 950 },
        ],
    });

    assert.deepEqual(daftarAnchor, [
        { nilaiBeat: 1, posisiY: 100 },
        { nilaiBeat: 9, posisiY: 200 },
        { nilaiBeat: 17, posisiY: 460 },
        { nilaiBeat: 25, posisiY: 650 },
        { nilaiBeat: 33, posisiY: 1000 },
    ]);
});

test('Opsi C: satu placement dengan beat tidak berurutan (out-of-order) tidak merusak jangkar sisa lagu', () => {
    const daftarAnchor = susunAnchorGulirBeat({
        posisiYAwal: 100,
        posisiYAkhir: 1000,
        anchorBacaY: 300,
        beatAkhirGulir: 33,
        daftarPosisiPenempatan: [
            { nilaiBeat: 1, posisiAtasDokumen: 380 },
            // Outlier: beat 5 keliru berada jauh di bawah (posisiAtasDokumen 1500)
            { nilaiBeat: 5, posisiAtasDokumen: 1500 },
            // Baris normal berikutnya tetap terurut rapi
            { nilaiBeat: 9, posisiAtasDokumen: 500 },
            { nilaiBeat: 17, posisiAtasDokumen: 760 },
            { nilaiBeat: 25, posisiAtasDokumen: 950 },
        ],
    });

    assert.deepEqual(daftarAnchor, [
        { nilaiBeat: 1, posisiY: 100 },
        { nilaiBeat: 5, posisiY: 200 },
        { nilaiBeat: 17, posisiY: 460 },
        { nilaiBeat: 25, posisiY: 650 },
        { nilaiBeat: 33, posisiY: 1000 },
    ]);
});

test('Opsi C: lagu dengan chord parsial (ada banyak lirik tanpa beat di bawah chord terakhir) berhenti tepat di chord terakhir, tidak melonjak ke dasar sheet', () => {
    const metrikGulir = hitungMetrikGulirOtomatis({
        atasLembar: 312,
        bawahLembar: 3200,
        bawahSticky: 200,
        tinggiViewport: 800,
        tinggiDokumen: 3300,
        daftarPosisiPenempatan: [
            { nilaiBeat: 1, posisiAtasDokumen: 360 },
            { nilaiBeat: 9, posisiAtasDokumen: 560 },
            { nilaiBeat: 17, posisiAtasDokumen: 860 },
            // Chord beat terakhir hanya sampai posisiAtasDokumen 1100 (jauh di atas bawahLembar 3200)
            { nilaiBeat: 25, posisiAtasDokumen: 1100 },
        ],
        cuplikanJam: {
            nilaiBpm: 120,
            waktuBeatSatu: 5.0,
            beatAkhir: 28,
            waktuSelesaiLagu: 19.0,
            adaChord: true,
            waktuAkhirUcapanChordTerakhir: 16.0,
            apakahMetronomKontinyu: false,
        },
    });

    assert.equal(metrikGulir.bisaDigulir, true);
    // posisiYAkhir berhenti pada posisi chord terakhir (1100 - anchorBacaY), bukan bawahLembar - 800 + 24 = 2424
    assert.ok(metrikGulir.posisiYAkhir < 1000);
    assert.equal(metrikGulir.posisiYAkhir, 1100 - metrikGulir.anchorBacaY);
});

test('Opsi C: diam di posisiYAwal saat pre-roll, selaras dengan baris 1..akhir, dan selesai di akhir ucapan chord terakhir', () => {
    const metrikGulir = hitungMetrikGulirOtomatis({
        atasLembar: 312,
        bawahLembar: 2300,
        bawahSticky: 200,
        tinggiViewport: 800,
        tinggiDokumen: 2400,
        daftarPosisiPenempatan: [
            { nilaiBeat: 1, posisiAtasDokumen: 360 },   // viewportY saat posisiYAwal=100 adalah 260 (bawahSticky+60) -> anchorBacaY = 260
            { nilaiBeat: 9, posisiAtasDokumen: 560 },   // posisiYMentah = 560 - 260 = 300
            { nilaiBeat: 17, posisiAtasDokumen: 960 },  // posisiYMentah = 960 - 260 = 700
            { nilaiBeat: 25, posisiAtasDokumen: 1360 }, // posisiYMentah = 1360 - 260 = 1100
            { nilaiBeat: 33, posisiAtasDokumen: 2200 }, // posisiYMentah = 1940 -> clamp akhirYLembar = 1524
        ],
        cuplikanJam: {
            nilaiBpm: 120,
            waktuBeatSatu: 5.0,
            beatAkhir: 36,
            waktuSelesaiLagu: 23.0,
            adaChord: true,
            waktuAkhirUcapanChordTerakhir: 21.0,
            apakahMetronomKontinyu: false,
        },
    });

    assert.equal(metrikGulir.bisaDigulir, true);
    assert.equal(metrikGulir.posisiYAwal, 100);
    assert.equal(metrikGulir.posisiYAkhir, 1524);
    assert.equal(metrikGulir.anchorBacaY, 260);

    // Pre-roll (t = 3.5s < 5.0s, saat TTS aba-aba pertama berbunyi) => tetap diam di posisiYAwal
    const hasilPraPutar = hitungPosisiYGulirAnchor({
        waktuSaatIni: 3.5,
        waktuBeatSatu: 5.0,
        nilaiBpm: 120,
        daftarAnchor: metrikGulir.daftarAnchor,
    });
    assert.equal(hasilPraPutar.beatBerlalu, 0);
    assert.equal(hasilPraPutar.targetPosisiY, 100);
    assert.equal(hasilPraPutar.sudahMencapaiAkhir, false);

    // Tepat di Beat 9 (t = 9.0s) => tepat di y = 300
    const hasilBeat9 = hitungPosisiYGulirAnchor({
        waktuSaatIni: 9.0,
        waktuBeatSatu: 5.0,
        nilaiBpm: 120,
        daftarAnchor: metrikGulir.daftarAnchor,
    });
    assert.ok(Math.abs(hasilBeat9.targetPosisiY - 300) < 1e-6);

    // Tepat di pertengahan Beat 9..17 (Beat 13, t = 11.0s) => tepat di 500
    const hasilBeat13 = hitungPosisiYGulirAnchor({
        waktuSaatIni: 11.0,
        waktuBeatSatu: 5.0,
        nilaiBpm: 120,
        daftarAnchor: metrikGulir.daftarAnchor,
    });
    assert.ok(Math.abs(hasilBeat13.targetPosisiY - 500) < 1e-6);

    // Tepat saat chord terakhir selesai dibacakan (t = 21.0s) => tiba di posisiYAkhir & berhenti
    const hasilAkhir = hitungPosisiYGulirAnchor({
        waktuSaatIni: 21.0,
        waktuBeatSatu: 5.0,
        nilaiBpm: 120,
        daftarAnchor: metrikGulir.daftarAnchor,
    });
    assert.equal(hasilAkhir.targetPosisiY, metrikGulir.posisiYAkhir);
    assert.equal(hasilAkhir.sudahMencapaiAkhir, true);
});

test('Kecepatan gulir proporsional tepat 2x lebih cepat pada 120 BPM dibanding 60 BPM pada segmen yang sama', () => {
    const daftarAnchor = [
        { nilaiBeat: 1, posisiY: 100 },
        { nilaiBeat: 17, posisiY: 500 },
    ];
    const posisiPada60 = hitungPosisiYGulirAnchor({ waktuSaatIni: 8.0, waktuBeatSatu: 4.0, nilaiBpm: 60, daftarAnchor });
    const posisiPada120 = hitungPosisiYGulirAnchor({ waktuSaatIni: 8.0, waktuBeatSatu: 4.0, nilaiBpm: 120, daftarAnchor });

    assert.equal(posisiPada60.targetPosisiY - 100, 100);
    assert.equal(posisiPada120.targetPosisiY - 100, 200);
});

test('Pengaman kasus tepi: 1 chord di Beat 1 saja (TTS selesai sebelum Beat 1) fallback ke waktuSelesaiLagu tanpa pembagian nol', () => {
    const metrikGulir = hitungMetrikGulirOtomatis({
        atasLembar: 250,
        bawahLembar: 1800,
        bawahSticky: 180,
        tinggiViewport: 800,
        tinggiDokumen: 1900,
        daftarPosisiPenempatan: [{ nilaiBeat: 1, posisiAtasDokumen: 300 }, { nilaiBeat: 4, posisiAtasDokumen: 1500 }],
        cuplikanJam: {
            nilaiBpm: 80,
            waktuBeatSatu: 3.0,
            beatAkhir: 4,
            waktuSelesaiLagu: 6.0,
            adaChord: true,
            waktuAkhirUcapanChordTerakhir: 2.0,
            apakahMetronomKontinyu: false,
        },
    });

    assert.equal(metrikGulir.bisaDigulir, true);
    assert.equal(metrikGulir.waktuTargetAkhir, 6.0);
});

test('Edge case lagu sedang (mis. Song #25, 4 baris): walau seluruh sheet muat setelah sejajar di posisiYAwal, perluPenyelarasanAwal = true agar tidak terpotong di bawah viewport', () => {
    const metrikGulir = hitungMetrikGulirOtomatis({
        atasLembar: 532,
        bawahLembar: 1028,
        bawahSticky: 252,
        tinggiViewport: 800,
        tinggiDokumen: 1116,
        daftarPosisiPenempatan: [
            { nilaiBeat: 1, posisiAtasDokumen: 580 },
            { nilaiBeat: 9, posisiAtasDokumen: 660 },
            { nilaiBeat: 17, posisiAtasDokumen: 780 },
            { nilaiBeat: 25, posisiAtasDokumen: 860 },
        ],
        cuplikanJam: {
            nilaiBpm: 120,
            waktuBeatSatu: 2.1,
            beatAkhir: 32,
            waktuSelesaiLagu: 18.1,
            adaChord: true,
            waktuAkhirUcapanChordTerakhir: 15.1,
            apakahMetronomKontinyu: false,
        },
    });

    assert.equal(metrikGulir.bisaDigulir, false);
    assert.equal(metrikGulir.posisiYAwal, 268);
    assert.equal(metrikGulir.perluPenyelarasanAwal, true);
});

test('Edge case: konten benar-benar pendek di dalam viewport mengembalikan bisaDigulir = false & perluPenyelarasanAwal = false', () => {
    const metrikGulir = hitungMetrikGulirOtomatis({
        atasLembar: 250,
        bawahLembar: 600,
        bawahSticky: 180,
        tinggiViewport: 900,
        tinggiDokumen: 900,
        daftarPosisiPenempatan: [{ nilaiBeat: 1, posisiAtasDokumen: 300 }, { nilaiBeat: 5, posisiAtasDokumen: 400 }],
        cuplikanJam: {
            nilaiBpm: 100,
            waktuBeatSatu: 2.0,
            beatAkhir: 16,
            waktuSelesaiLagu: 11.6,
            adaChord: true,
            waktuAkhirUcapanChordTerakhir: 10.0,
            apakahMetronomKontinyu: false,
        },
    });

    assert.equal(metrikGulir.bisaDigulir, false);
    assert.equal(metrikGulir.perluPenyelarasanAwal, false);
    assert.equal(metrikGulir.jarakTotalGulir, 0);
});

test('Fallback 0 chord: backing track memakai beatAkhir, metronom kontinyu memakai pikselPerBeatBawaan', () => {
    const metrikDenganBacking = hitungMetrikGulirOtomatis({
        atasLembar: 212,
        bawahLembar: 1800,
        bawahSticky: 200,
        tinggiViewport: 800,
        tinggiDokumen: 1900,
        cuplikanJam: {
            nilaiBpm: 100,
            waktuBeatSatu: 4.0,
            beatAkhir: 32,
            waktuSelesaiLagu: 23.2,
            adaChord: false,
            waktuAkhirUcapanChordTerakhir: null,
            apakahMetronomKontinyu: false,
        },
    });
    assert.equal(metrikDenganBacking.bisaDigulir, true);
    assert.equal(metrikDenganBacking.totalBeatGulir, 32);
    assert.equal(metrikDenganBacking.daftarAnchor.length, 2);

    const metrikKontinyu = hitungMetrikGulirOtomatis({
        atasLembar: 212,
        bawahLembar: 1800,
        bawahSticky: 200,
        tinggiViewport: 800,
        tinggiDokumen: 1900,
        cuplikanJam: {
            nilaiBpm: 100,
            waktuBeatSatu: 4.0,
            beatAkhir: 8,
            waktuSelesaiLagu: Infinity,
            adaChord: false,
            waktuAkhirUcapanChordTerakhir: null,
            apakahMetronomKontinyu: true,
        },
    });
    assert.equal(metrikKontinyu.bisaDigulir, true);
    assert.ok(Math.abs(metrikKontinyu.totalBeatGulir - (metrikKontinyu.jarakTotalGulir / 12)) < 1e-6);
});

test('PengendaliGulirOtomatis: pembulatan/clamp window.scrollTo oleh browser tidak salah menghentikan auto-scroll pada frame pertama', () => {
    const windowAsli = globalThis.window;
    const dokumenAsli = globalThis.document;
    let posisiYSaatIni = 0;
    let callbackFrame = null;
    const petaPendengar = new Map();

    // Simulasikan browser yang men-clamp scroll maksimal sedikit lebih rendah (mis. 250 vs posisiYAwal 268)
    globalThis.window = {
        get scrollY() { return posisiYSaatIni; },
        get pageYOffset() { return posisiYSaatIni; },
        innerHeight: 800,
        getComputedStyle: () => ({ top: '72px' }),
        scrollTo: ({ top }) => {
            posisiYSaatIni = Math.min(250, Math.max(0, top));
        },
        addEventListener: (namaEvent, fungsiPendengar) => petaPendengar.set(namaEvent, fungsiPendengar),
        removeEventListener: (namaEvent) => petaPendengar.delete(namaEvent),
        requestAnimationFrame: (fungsiFrame) => { callbackFrame = fungsiFrame; return 1; },
        cancelAnimationFrame: () => { callbackFrame = null; },
    };
    globalThis.document = {
        documentElement: { clientHeight: 800, scrollHeight: 2000 },
        getElementById: () => null,
    };

    try {
        const cuplikanJam = {
            sedangMemutar: true,
            waktuSaatIni: 2.0,
            waktuBeatSatu: 4.0,
            nilaiBpm: 100,
            beatAkhir: 32,
            waktuSelesaiLagu: 23.2,
            apakahMetronomKontinyu: false,
            adaChord: false,
            waktuAkhirUcapanChordTerakhir: null,
            daftarAnchorChord: [],
        };

        const pengendali = new PengendaliGulirOtomatis({
            ambilJam: () => cuplikanJam,
            ambilElemenTapeDeck: () => ({ offsetHeight: 180, getBoundingClientRect: () => ({ bottom: 252 }) }),
            ambilElemenLembarChord: () => ({ getBoundingClientRect: () => ({ top: 532, bottom: 1900 }) }),
        });

        pengendali.mulai();
        assert.equal(pengendali.sedangAktif, true);
        assert.equal(pengendali.posisiYProgramatikTerakhir, 250);

        // Jalankan 1 tick selama pre-roll: tidak boleh mati karena selisih clamp browser
        callbackFrame();
        assert.equal(pengendali.sedangAktif, true);

        // Simulasikan gulir manual pengguna (wheel) => langsung berhenti untuk sesi ini
        petaPendengar.get('wheel')();
        assert.equal(pengendali.sedangAktif, false);
    } finally {
        globalThis.window = windowAsli;
        globalThis.document = dokumenAsli;
    }
});
