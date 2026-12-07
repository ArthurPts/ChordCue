import assert from 'node:assert/strict';
import test from 'node:test';
import { barDariBeat, bangunGridBeat } from '../../resources/js/alpine/beat-editor.js';

test('barDariBeat menghitung nomor bar global 1-indexed dengan benar', () => {
    assert.equal(barDariBeat(1, 4), 1);
    assert.equal(barDariBeat(4, 4), 1);
    assert.equal(barDariBeat(5, 4), 2);
    assert.equal(barDariBeat(9, 4), 3);
    assert.equal(barDariBeat(6, 6), 1);
    assert.equal(barDariBeat(7, 6), 2);
});

test('bangunGridBeat mengikuti contoh §7.2 (4/4) dan memperbarui baris berikutnya saat bar kosong terisi', () => {
    const daftarSection = [
        {
            id: 1,
            name: 'Verse',
            lines: [
                {
                    id: 10,
                    content: 'Baris 1',
                    placements: [
                        { id: 1, chord_name: 'C', position: 0, start_beat: 1 },
                        { id: 2, chord_name: 'G', position: 4, start_beat: 3 },
                        { id: 3, chord_name: 'Am', position: 8, start_beat: 5 },
                    ],
                },
                {
                    id: 20,
                    content: 'Baris 2',
                    placements: [],
                },
            ],
        },
    ];

    const petaGrid = bangunGridBeat(daftarSection, 4);
    assert.equal(petaGrid[10].barAwal, 1);
    assert.equal(petaGrid[10].barAkhirTerpakai, 2);
    assert.equal(petaGrid[10].daftarBar.length, 3);
    assert.equal(petaGrid[10].daftarBar[2].apakahBarKosongAkhir, true);
    assert.equal(petaGrid[10].daftarBar[2].daftarBeat[0].beatGlobal, 9);

    assert.equal(petaGrid[20].barAwal, 3);
    assert.equal(petaGrid[20].daftarBar.length, 1);
    assert.equal(petaGrid[20].daftarBar[0].barLokal, 1);
    assert.equal(petaGrid[20].daftarBar[0].daftarBeat[0].beatGlobal, 9);

    // Tambah chord beat 9 pada Baris 1 -> Baris 2 bergeser mulai bar global 4 (beat 13..16)
    daftarSection[0].lines[0].placements.push({ id: 4, chord_name: 'F', position: null, start_beat: 9 });
    const petaGridTerbaru = bangunGridBeat(daftarSection, 4);
    assert.equal(petaGridTerbaru[10].daftarBar.length, 4);
    assert.equal(petaGridTerbaru[20].barAwal, 4);
    assert.equal(petaGridTerbaru[20].daftarBar[0].daftarBeat[0].beatGlobal, 13);
});

test('bangunGridBeat mendukung birama 6/8 dan 3/4 dengan mempertahankan nilai start_beat global', () => {
    const daftarSection = [
        {
            id: 1,
            name: 'Chorus',
            lines: [
                {
                    id: 100,
                    content: 'Lirik waltz / 6/8',
                    placements: [
                        { id: 1, chord_name: 'D', position: 0, start_beat: 1 },
                        { id: 2, chord_name: 'A', position: 6, start_beat: 7 },
                    ],
                },
            ],
        },
    ];

    const petaGrid68 = bangunGridBeat(daftarSection, 6);
    assert.equal(petaGrid68[100].daftarBar.length, 3);
    assert.equal(petaGrid68[100].daftarBar[0].daftarBeat.length, 6);
    assert.equal(petaGrid68[100].daftarBar[1].daftarBeat[0].beatGlobal, 7);
    assert.equal(petaGrid68[100].daftarBar[1].daftarBeat[0].penempatan.chord_name, 'A');

    const petaGrid34 = bangunGridBeat(daftarSection, 3);
    assert.equal(petaGrid34[100].daftarBar.length, 4);
    assert.equal(petaGrid34[100].daftarBar[0].daftarBeat.length, 3);
    assert.equal(petaGrid34[100].daftarBar[2].daftarBeat[0].beatGlobal, 7);
    assert.equal(petaGrid34[100].daftarBar[2].daftarBeat[0].penempatan.chord_name, 'A');
});
