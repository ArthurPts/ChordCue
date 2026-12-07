import test from 'node:test';
import assert from 'node:assert/strict';
import {
    MesinAudio,
    sesuaikanAnchorPersiapanAwal,
    hitungAnchorWaktu,
    hitungWaktuJadwalChord,
    ukurAkhirUcapan,
} from '../../resources/js/audio/audio-engine.js';

function pastikanMendekati(nilaiAktual, nilaiHarapan, toleransi = 1e-6, pesan = '') {
    assert.ok(
        Math.abs(nilaiAktual - nilaiHarapan) <= toleransi,
        `${pesan} expected ${nilaiHarapan} ± ${toleransi}, got ${nilaiAktual}`
    );
}

function buatBufferSintetis(lajuSampel, daftarSegmen) {
    const totalSampel = Math.round(
        daftarSegmen.reduce((akumulator, segmen) => akumulator + segmen.durasiDetik, 0) * lajuSampel
    );
    const dataSampel = new Float32Array(totalSampel);
    let posisiKursor = 0;
    for (const segmen of daftarSegmen) {
        const jumlahSampel = Math.round(segmen.durasiDetik * lajuSampel);
        for (let indeksSampel = 0; indeksSampel < jumlahSampel && posisiKursor + indeksSampel < totalSampel; indeksSampel++) {
            dataSampel[posisiKursor + indeksSampel] = segmen.amplitudo
                ? segmen.amplitudo * Math.sin((2 * Math.PI * 440 * indeksSampel) / lajuSampel)
                : 0;
        }
        posisiKursor += jumlahSampel;
    }
    return {
        sampleRate: lajuSampel,
        duration: totalSampel / lajuSampel,
        getChannelData: () => dataSampel,
    };
}

test('Case 1: offset > 1 bar (5s vs 4s) memicu metronom saat sisa offset 4s dan selesai bersamaan', () => {
    for (const adaFileBacking of [true, false]) {
        const hasilAnchor = hitungAnchorWaktu({
            waktuDasar: 10,
            nilaiBpm: 60,
            beatPerBar: 4,
            nilaiOffset: 5,
            adaFileBacking,
        });
        pastikanMendekati(hasilAnchor.durasiBar, 4);
        pastikanMendekati(hasilAnchor.waktuLead, 5);
        pastikanMendekati(hasilAnchor.waktuMulaiOffset, 10, 1e-6, 'offset mulai di t0');
        pastikanMendekati(hasilAnchor.mulaiCountIn, 11, 1e-6, 'metronom mulai di t0+1 (sisa 4s)');
        pastikanMendekati(hasilAnchor.mulaiLagu, 15, 1e-6, 'keduanya selesai bersamaan di t0+5');
        if (adaFileBacking) {
            pastikanMendekati(hasilAnchor.waktuAudioMulaiBacking, 10);
        }
    }
});

test('Case 2: offset < 1 bar (2s vs 4s) memulai bar dulu lalu offset saat sisa 2s dan selesai bersamaan', () => {
    for (const adaFileBacking of [true, false]) {
        const hasilAnchor = hitungAnchorWaktu({
            waktuDasar: 10,
            nilaiBpm: 60,
            beatPerBar: 4,
            nilaiOffset: 2,
            adaFileBacking,
        });
        pastikanMendekati(hasilAnchor.durasiBar, 4);
        pastikanMendekati(hasilAnchor.waktuLead, 4);
        pastikanMendekati(hasilAnchor.mulaiCountIn, 10, 1e-6, 'metronom mulai dulu di t0');
        pastikanMendekati(hasilAnchor.waktuMulaiOffset, 12, 1e-6, 'offset mulai di t0+2 (sisa bar 2s)');
        pastikanMendekati(hasilAnchor.mulaiLagu, 14, 1e-6, 'keduanya selesai bersamaan di t0+4');
        if (adaFileBacking) {
            pastikanMendekati(hasilAnchor.waktuAudioMulaiBacking, 12);
        }
    }
});

test('Lagu 1 (80 BPM, 4/4, offset 10s, tanpa file backing track): 7s intro lalu 3s count-in selesai di 10s', () => {
    const hasilAnchor = hitungAnchorWaktu({
        waktuDasar: 1.0,
        nilaiBpm: 80,
        beatPerBar: 4,
        nilaiOffset: 10.0,
        adaFileBacking: false,
    });
    pastikanMendekati(hasilAnchor.detikPerBeat, 0.75);
    pastikanMendekati(hasilAnchor.durasiBar, 3.0);
    pastikanMendekati(hasilAnchor.waktuLead, 10.0);
    pastikanMendekati(hasilAnchor.waktuMulaiOffset, 1.0);
    pastikanMendekati(hasilAnchor.mulaiCountIn, 8.0);
    pastikanMendekati(hasilAnchor.mulaiLagu, 11.0);
    assert.equal(hasilAnchor.adaBacking, false);
});

test('Edge cases: offset 0, offset negatif, beragam birama (3/4, 6/8), BPM berbeda', () => {
    const anchorNol = hitungAnchorWaktu({ waktuDasar: 0, nilaiBpm: 120, beatPerBar: 4, nilaiOffset: 0, adaFileBacking: true });
    pastikanMendekati(anchorNol.durasiBar, 2.0);
    pastikanMendekati(anchorNol.mulaiCountIn, 0);
    pastikanMendekati(anchorNol.mulaiLagu, 2.0);
    pastikanMendekati(anchorNol.waktuAudioMulaiBacking, 2.0);

    const anchorNegatif = hitungAnchorWaktu({ waktuDasar: 0, nilaiBpm: 60, beatPerBar: 4, nilaiOffset: -1.5, adaFileBacking: true });
    pastikanMendekati(anchorNegatif.mulaiCountIn, 0);
    pastikanMendekati(anchorNegatif.mulaiLagu, 4.0);
    pastikanMendekati(anchorNegatif.waktuAudioMulaiBacking, 4.0);
    pastikanMendekati(anchorNegatif.offsetBufferBacking, 1.5);

    const anchorTigaPerEmpat = hitungAnchorWaktu({ waktuDasar: 0, nilaiBpm: 90, beatPerBar: 3, nilaiOffset: 5.0 });
    pastikanMendekati(anchorTigaPerEmpat.durasiBar, 2.0);
    pastikanMendekati(anchorTigaPerEmpat.mulaiCountIn, 3.0);
    pastikanMendekati(anchorTigaPerEmpat.mulaiLagu, 5.0);

    const anchorBpmCepat = hitungAnchorWaktu({ waktuDasar: 0, nilaiBpm: 200, beatPerBar: 6, nilaiOffset: 1.0, bpmLagu: 80, adaFileBacking: true });
    pastikanMendekati(anchorBpmCepat.durasiBar, 1.8);
    assert.equal(anchorBpmCepat.adaBacking, false, 'backing track auto-mute jika BPM berubah');
    pastikanMendekati(anchorBpmCepat.mulaiCountIn, 0);
    pastikanMendekati(anchorBpmCepat.waktuMulaiOffset, 0.8);
    pastikanMendekati(anchorBpmCepat.mulaiLagu, 1.8);
});

test('ukurAkhirUcapan mengabaikan trailing silence MP3 dan mendeteksi akhir ucapan aktif secara akurat', () => {
    const lajuSampel = 24000;
    // 0.05s encoder delay + 0.40s ucapan (amp 0.5) + 0.20s suara lantai sangat pelan (-46 dBFS < -40 dBFS) + 1.20s nol
    const bufferUji = buatBufferSintetis(lajuSampel, [
        { durasiDetik: 0.05, amplitudo: 0 },
        { durasiDetik: 0.40, amplitudo: 0.5 },
        { durasiDetik: 0.20, amplitudo: 0.005 },
        { durasiDetik: 1.20, amplitudo: 0 },
    ]);

    const hasilTerdeteksi = ukurAkhirUcapan(bufferUji, -40.0);
    pastikanMendekati(hasilTerdeteksi, 0.45, 0.015, 'akhir ucapan aktif harus sekitar 0.45s, bukan 1.85s');

    // Dengan ambang lebih sensitif (-50 dBFS), lantai 0.005 (~-49 dBFS RMS) ikut terhitung hingga 0.65s
    const hasilSensitif = ukurAkhirUcapan(bufferUji, -50.0);
    pastikanMendekati(hasilSensitif, 0.65, 0.015);
});

test('hitungWaktuJadwalChord memberi lead time 1 detik sebelum ketukan & menangani celah rapat', () => {
    // 1. Chord pertama Lagu 1 (offset 10s, t0=0.1 -> Beat 1 di 10.1, speech 0.5s, margin 1.0s)
    const jadwalPertama = hitungWaktuJadwalChord({
        waktuBeat: 10.1,
        durasiUcapan: 0.5,
        marginAbaAbaDetik: 1.0,
        batasMulaiMinimal: 0.1,
    });
    pastikanMendekati(jadwalPertama.waktuMulai, 8.6);
    pastikanMendekati(jadwalPertama.waktuAkhirUcapan, 9.1);
    pastikanMendekati(jadwalPertama.marginAktualDetik, 1.0, 1e-6, 'ucapan selesai 1.0 dtk sebelum Beat 1');

    // 2. Celah standar 4 beat (3.0s @ 80 BPM): selesai tepat 1.0 dtk sebelum beat berikutnya
    const celahStandar = hitungWaktuJadwalChord({
        waktuBeat: 13.1,
        durasiUcapan: 0.5,
        marginAbaAbaDetik: 1.0,
        batasMulaiMinimal: 10.1,
    });
    pastikanMendekati(celahStandar.waktuMulai, 11.6);
    pastikanMendekati(celahStandar.waktuAkhirUcapan, 12.1);
    pastikanMendekati(celahStandar.marginAktualDetik, 1.0);

    // 3. Celah rapat 2 beat (1.5s @ 80 BPM) dengan ucapan agak panjang (0.7s): ter-clamp di prevBeatTime (10.1)
    const celahDuaBeatRapat = hitungWaktuJadwalChord({
        waktuBeat: 11.6,
        durasiUcapan: 0.7,
        marginAbaAbaDetik: 1.0,
        batasMulaiMinimal: 10.1,
    });
    pastikanMendekati(celahDuaBeatRapat.waktuMulai, 10.1, 1e-6, 'tidak mendahului ketukan chord sebelumnya');
    pastikanMendekati(celahDuaBeatRapat.waktuAkhirUcapan, 10.8);
    pastikanMendekati(celahDuaBeatRapat.marginAktualDetik, 0.8);

    // 4. Kasus ekstrem waktuAkhirUcapan > waktuBeat (120 BPM celah 1 beat = 0.5s, speech 0.7s)
    const celahSangatRapat = hitungWaktuJadwalChord({
        waktuBeat: 2.5,
        durasiUcapan: 0.7,
        marginAbaAbaDetik: 1.0,
        batasMulaiMinimal: 2.0,
    });
    pastikanMendekati(celahSangatRapat.waktuMulai, 2.0, 1e-6, 'ter-clamp rapi pada prevBeatTime');
    pastikanMendekati(celahSangatRapat.waktuAkhirUcapan, 2.7);
    assert.ok(celahSangatRapat.waktuAkhirUcapan > 2.5, 'waktuAkhirUcapan > waktuBeat tertangani tanpa error');
    pastikanMendekati(celahSangatRapat.marginAktualDetik, -0.2);
});

test('MesinAudio.kalibrasiUlangJadwal memakai hitungWaktuJadwalChord secara konsisten', () => {
    const mesinAudio = new MesinAudio({ cueMarginMs: 1000 });
    mesinAudio.dataTimeline = { song: { bpm: 80, time_signature: { numerator: 4 } } };
    mesinAudio.nilaiBpm = 80;
    mesinAudio.pembilangBar = 4;
    mesinAudio.waktuDasar = 1.0;
    mesinAudio.mulaiLagu = 11.0; // offset 10s
    mesinAudio.beatAkhir = 8;
    mesinAudio.daftarChordTerjadwal = [
        { start_beat: 1, durasiUcapan: 0.5, waktuMulai: 0, waktuBeat: 0, waktuSelesaiAktif: 0 },
        { start_beat: 3, durasiUcapan: 0.7, waktuMulai: 0, waktuBeat: 0, waktuSelesaiAktif: 0 },
    ];
    mesinAudio.daftarBeatTerjadwal = [{ nomorBeat: 1, waktuDetak: 0 }];

    mesinAudio.kalibrasiUlangJadwal();

    // Beat 1 = 11.0 -> speech 0.5s, margin 1.0s -> start = 9.5
    pastikanMendekati(mesinAudio.daftarChordTerjadwal[0].waktuBeat, 11.0);
    pastikanMendekati(mesinAudio.daftarChordTerjadwal[0].waktuMulai, 9.5);
    pastikanMendekati(mesinAudio.daftarChordTerjadwal[0].waktuSelesaiAktif, 12.5);

    // Beat 3 = 12.5 (1.5s sesudah Beat 1) -> ideal = 10.8 < prevBeatTime (11.0) -> ter-clamp ke 11.0
    pastikanMendekati(mesinAudio.daftarChordTerjadwal[1].waktuBeat, 12.5);
    pastikanMendekati(mesinAudio.daftarChordTerjadwal[1].waktuMulai, 11.0);
    pastikanMendekati(mesinAudio.daftarBeatTerjadwal[0].waktuDetak, 11.0);
});

test('sesuaikanAnchorPersiapanAwal menambah persiapan awal tanpa mengubah relasi offset backing terhadap Beat 1', () => {
    const anchorDasar = hitungAnchorWaktu({
        waktuDasar: 10,
        nilaiBpm: 60,
        beatPerBar: 4,
        nilaiOffset: 2,
        adaFileBacking: true,
    });

    const selisihSebelum = anchorDasar.mulaiLagu - anchorDasar.waktuAudioMulaiBacking;
    const anchorTersesuai = sesuaikanAnchorPersiapanAwal({
        anchorDasar,
        durasiCountInDetik: anchorDasar.durasiCountInDetik,
        persiapanAbaAbaPertamaDetik: 6, // D1 + M
    });

    pastikanMendekati(anchorTersesuai.geseranPersiapanDetik, 2.0);
    pastikanMendekati(anchorTersesuai.mulaiLagu, anchorDasar.mulaiLagu + 2.0);
    pastikanMendekati(anchorTersesuai.mulaiCountIn, anchorDasar.mulaiCountIn + 2.0);
    pastikanMendekati(anchorTersesuai.waktuMulaiOffset, anchorDasar.waktuMulaiOffset + 2.0);
    pastikanMendekati(anchorTersesuai.waktuAudioMulaiBacking, anchorDasar.waktuAudioMulaiBacking + 2.0);

    const selisihSesudah = anchorTersesuai.mulaiLagu - anchorTersesuai.waktuAudioMulaiBacking;
    pastikanMendekati(selisihSesudah, selisihSebelum, 1e-6, 'relasi backing terhadap Beat 1 harus tetap sama');
});

test('sesuaikanAnchorPersiapanAwal tidak menggeser anchor bila persiapan awal sudah cukup', () => {
    const anchorDasar = hitungAnchorWaktu({
        waktuDasar: 10,
        nilaiBpm: 60,
        beatPerBar: 4,
        nilaiOffset: 8,
        adaFileBacking: true,
    });

    const anchorTersesuai = sesuaikanAnchorPersiapanAwal({
        anchorDasar,
        durasiCountInDetik: anchorDasar.durasiCountInDetik,
        persiapanAbaAbaPertamaDetik: 6,
    });

    pastikanMendekati(anchorTersesuai.geseranPersiapanDetik, 0);
    pastikanMendekati(anchorTersesuai.mulaiLagu, anchorDasar.mulaiLagu);
    pastikanMendekati(anchorTersesuai.mulaiCountIn, anchorDasar.mulaiCountIn);
    pastikanMendekati(anchorTersesuai.waktuAudioMulaiBacking, anchorDasar.waktuAudioMulaiBacking);
});

test('MesinAudio.bisaDiputar tetap true saat audio TTS chord gagal dimuat, selama timeline siap', () => {
    const mesinAudio = new MesinAudio();
    mesinAudio.dataTimeline = {
        audio_ready: true,
        song: {},
        sections: [
            {
                lines: [
                    {
                        placements: [
                            {
                                position: 0,
                                start_beat: 1,
                                chord: { audio_url: 'https://example.test/chord-1.mp3' },
                            },
                            {
                                position: 4,
                                start_beat: 3,
                                chord: { audio_url: 'https://example.test/chord-2.mp3' },
                            },
                        ],
                    },
                ],
            },
        ],
    };

    // Tidak ada chord buffer yang siap: chord audio dianggap opsional dan akan dilewati saat play.
    assert.equal(mesinAudio.bisaDiputar(), true);
});

test('MesinAudio.bisaDiputar tetap true meski timeline chord belum audio_ready (metronom & auto-scroll tetap aktif)', () => {
    const mesinAudio = new MesinAudio();
    mesinAudio.dataTimeline = {
        audio_ready: false,
        song: {},
        sections: [
            {
                lines: [
                    {
                        placements: [
                            {
                                position: 0,
                                start_beat: 1,
                                chord: { audio_url: 'https://example.test/chord-1.mp3' },
                            },
                        ],
                    },
                ],
            },
        ],
    };

    assert.equal(mesinAudio.bisaDiputar(), true);
    mesinAudio.dataTimeline = null;
    assert.equal(mesinAudio.bisaDiputar(), false);
});

test('pramuatAsetTimeline tetap berhasil saat sebagian audio TTS chord gagal dimuat', async () => {
    class MesinAudioStub extends MesinAudio {
        constructor(daftarUrlGagal = []) {
            super();
            this.himpunanUrlGagal = new Set(daftarUrlGagal);
        }

        async ambilBufferAudio(urlAudio) {
            if (this.himpunanUrlGagal.has(urlAudio)) {
                throw new Error(`stub fail: ${urlAudio}`);
            }
            return new Uint8Array([1, 2, 3, 4]).buffer;
        }
    }

    const urlBerhasil = 'https://example.test/chord-ok.mp3';
    const urlGagal = 'https://example.test/chord-fail.mp3';
    const mesinAudio = new MesinAudioStub([urlGagal]);

    const dataTimeline = {
        audio_ready: true,
        song: {},
        sections: [
            {
                lines: [
                    {
                        placements: [
                            { position: 0, start_beat: 1, chord: { audio_url: urlBerhasil } },
                            { position: 3, start_beat: 3, chord: { audio_url: urlGagal } },
                        ],
                    },
                ],
            },
        ],
    };

    const hasilPramuat = await mesinAudio.pramuatAsetTimeline(dataTimeline);
    assert.equal(hasilPramuat.berhasil, true);
    assert.deepEqual(hasilPramuat.daftarUrlChordGagal, [urlGagal]);
    assert.equal(mesinAudio.petaBufferChordMentah.has(urlBerhasil), true);
    assert.equal(mesinAudio.petaBufferChordMentah.has(urlGagal), false);
});

test('pramuatAsetTimeline tetap berhasil saat semua audio TTS chord gagal dimuat', async () => {
    class MesinAudioStub extends MesinAudio {
        constructor(daftarUrlGagal = []) {
            super();
            this.himpunanUrlGagal = new Set(daftarUrlGagal);
        }

        async ambilBufferAudio(urlAudio) {
            if (this.himpunanUrlGagal.has(urlAudio)) {
                throw new Error(`stub fail: ${urlAudio}`);
            }
            return new Uint8Array([1, 2, 3, 4]).buffer;
        }
    }

    const urlGagalA = 'https://example.test/chord-a.mp3';
    const urlGagalB = 'https://example.test/chord-b.mp3';
    const mesinAudio = new MesinAudioStub([urlGagalA, urlGagalB]);

    const dataTimeline = {
        audio_ready: true,
        song: {},
        sections: [
            {
                lines: [
                    {
                        placements: [
                            { position: 0, start_beat: 1, chord: { audio_url: urlGagalA } },
                            { position: 3, start_beat: 3, chord: { audio_url: urlGagalB } },
                        ],
                    },
                ],
            },
        ],
    };

    const hasilPramuat = await mesinAudio.pramuatAsetTimeline(dataTimeline);
    assert.equal(hasilPramuat.berhasil, true);
    assert.deepEqual(hasilPramuat.daftarUrlChordGagal.sort(), [urlGagalA, urlGagalB].sort());
});

test('pramuatAsetTimeline menonaktifkan backing track tanpa memblokir tombol Putar bila backing track gagal dimuat', async () => {
    class MesinAudioStub extends MesinAudio {
        constructor(daftarUrlGagal = []) {
            super();
            this.himpunanUrlGagal = new Set(daftarUrlGagal);
        }

        async ambilBufferAudio(urlAudio) {
            if (this.himpunanUrlGagal.has(urlAudio)) {
                throw new Error(`stub fail: ${urlAudio}`);
            }
            return new Uint8Array([1, 2, 3, 4]).buffer;
        }
    }

    const urlChord = 'https://example.test/chord-a.mp3';
    const urlBacking = 'https://example.test/backing.mp3';
    const mesinAudio = new MesinAudioStub([urlBacking]);

    const dataTimeline = {
        audio_ready: true,
        song: {
            backing_track: {
                url: urlBacking,
            },
        },
        sections: [
            {
                lines: [
                    {
                        placements: [
                            { position: 0, start_beat: 1, chord: { audio_url: urlChord } },
                        ],
                    },
                ],
            },
        ],
    };

    const hasilPramuat = await mesinAudio.pramuatAsetTimeline(dataTimeline);
    assert.equal(hasilPramuat.berhasil, true);
    assert.equal(hasilPramuat.apakahBackingTrackGagal, true);
    assert.equal(mesinAudio.apakahBackingTrackGagal, true);
    assert.equal(hasilPramuat.daftarUrlGagal.includes(urlBacking), true);
});

test('hitungAnchorWaktu tetap menjadwalkan backing track saat mute aktif sebelum Putar agar bisa di-unmute saat berjalan', () => {
    const anchorDasar = hitungAnchorWaktu({
        waktuDasar: 0,
        nilaiBpm: 80,
        beatPerBar: 4,
        nilaiOffset: 5,
        adaFileBacking: true,
        apakahBackingTrackBisu: true,
        bpmLagu: 80,
    });
    assert.equal(anchorDasar.adaBacking, true);
    pastikanMendekati(anchorDasar.waktuAudioMulaiBacking, 0);
});

test('pastikanBufferTerdekode melewati backing track korup dan menandai apakahBackingTrackGagal tanpa memblokir pemutaran', async () => {
    const mesinAudio = new MesinAudio();
    mesinAudio.bufferBackingTrackMentah = new Uint8Array([9, 9, 9, 9]).buffer;
    mesinAudio.konteksAudio = {
        state: 'running',
        currentTime: 0,
        async resume() {},
        async decodeAudioData() {
            throw new Error('EncodingError: corrupt backing mp3');
        },
    };

    await mesinAudio.pastikanBufferTerdekode();

    assert.equal(mesinAudio.apakahBackingTrackGagal, true);
    assert.equal(mesinAudio.bufferBackingTrack, null);
});

test('pastikanBufferTerdekode melewati audio TTS chord yang gagal didekode tanpa memblokir aset lain', async () => {
    const mesinAudio = new MesinAudio();
    const urlBerhasil = 'https://example.test/chord-ok.mp3';
    const urlRusak = 'https://example.test/chord-corrupt.mp3';
    const bufferMentahBerhasil = new Uint8Array([1, 2, 3, 4]).buffer;
    const bufferMentahRusak = new Uint8Array([9, 9, 9, 9]).buffer;
    const bufferMentahBacking = new Uint8Array([5, 6, 7, 8]).buffer;

    mesinAudio.petaBufferChordMentah.set(urlRusak, bufferMentahRusak);
    mesinAudio.petaBufferChordMentah.set(urlBerhasil, bufferMentahBerhasil);
    mesinAudio.bufferBackingTrackMentah = bufferMentahBacking;
    mesinAudio.konteksAudio = {
        state: 'running',
        currentTime: 0,
        async resume() {},
        async decodeAudioData(bufferMasuk) {
            const daftarByte = new Uint8Array(bufferMasuk);
            if (daftarByte[0] === 9) {
                throw new Error('EncodingError: corrupt mp3');
            }
            return {
                duration: 0.8,
                sampleRate: 44100,
                getChannelData: () => new Float32Array(4410),
            };
        },
    };

    await mesinAudio.pastikanBufferTerdekode();

    assert.equal(mesinAudio.petaBufferChord.has(urlRusak), false);
    assert.equal(mesinAudio.petaBufferChord.has(urlBerhasil), true);
    assert.ok(mesinAudio.bufferBackingTrack);
});
