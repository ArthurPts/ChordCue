import { buatStateEditorBersama, gabungMixinEditor } from './editor-shared.js';

/**
 * Menghitung nomor bar global (1-indexed) yang memuat suatu nomor beat global (§7.2).
 *
 * @param {number} nilaiBeat
 * @param {number} beatPerBar
 * @returns {number}
 */
export function barDariBeat(nilaiBeat, beatPerBar) {
    const beatPerBarAman = Math.max(1, Number(beatPerBar || 4));
    return Math.ceil(Number(nilaiBeat) / beatPerBarAman);
}

/**
 * Membangun peta grid birama berlapis per baris lirik sesuai spesifikasi §7.2.
 * Penomoran beat tetap global (1-indexed) dan tidak dipengaruhi oleh offset backing track.
 *
 * @param {Array} daftarSection
 * @param {number} beatPerBar
 * @returns {Object<number, {barAwal: number, barAkhirTerpakai: number, daftarBar: Array}>}
 */
export function bangunGridBeat(daftarSection, beatPerBar) {
    const beatPerBarAman = Math.max(1, Number(beatPerBar || 4));
    let barTertinggiTerpakai = 0;
    const petaGridPerBaris = {};

    for (const itemSection of daftarSection || []) {
        for (const itemBaris of itemSection.lines || []) {
            const petaPenempatanPerBeat = new Map();

            for (const itemPenempatan of itemBaris.placements || []) {
                if (itemPenempatan.start_beat !== null && itemPenempatan.start_beat !== undefined) {
                    petaPenempatanPerBeat.set(Number(itemPenempatan.start_beat), itemPenempatan);
                }
            }

            let barAwal;
            let barAkhirTerpakai;

            if (petaPenempatanPerBeat.size > 0) {
                const daftarBeat = Array.from(petaPenempatanPerBeat.keys());
                const beatMinimum = Math.min(...daftarBeat);
                const beatMaksimum = Math.max(...daftarBeat);
                barAwal = barDariBeat(beatMinimum, beatPerBarAman);
                barAkhirTerpakai = barDariBeat(beatMaksimum, beatPerBarAman);
            } else {
                barAwal = barTertinggiTerpakai + 1;
                barAkhirTerpakai = barAwal - 1;
            }

            const barTerakhirDirender = barAkhirTerpakai + 1;
            const daftarBar = [];

            for (let barGlobal = barAwal; barGlobal <= barTerakhirDirender; barGlobal++) {
                const barLokal = barGlobal - barAwal + 1;
                const daftarSel = [];

                for (let beatDalamBar = 1; beatDalamBar <= beatPerBarAman; beatDalamBar++) {
                    const beatGlobal = (barGlobal - 1) * beatPerBarAman + beatDalamBar;
                    daftarSel.push({
                        beatGlobal,
                        beatDalamBar,
                        apakahDownbeat: beatDalamBar === 1,
                        penempatan: petaPenempatanPerBeat.get(beatGlobal) || null,
                    });
                }

                daftarBar.push({
                    barGlobal,
                    barLokal,
                    apakahBarKosongAkhir: barGlobal === barTerakhirDirender,
                    daftarBeat: daftarSel,
                });
            }

            if (barAkhirTerpakai > barTertinggiTerpakai) {
                barTertinggiTerpakai = barAkhirTerpakai;
            }

            petaGridPerBaris[itemBaris.id] = {
                barAwal,
                barAkhirTerpakai,
                daftarBar,
            };
        }
    }

    return petaGridPerBaris;
}

/**
 * Komponen Alpine.js untuk halaman Beat Editor (/songs/{lagu}/editor/beat).
 */
export function editorBeat(configAwal) {
    const stateBersama = buatStateEditorBersama(configAwal);

    return gabungMixinEditor(stateBersama, {
        // State drag and drop untuk sel beat
        payloadSeret: null,
        kunciBeatDisorot: null,

        // Modal konfirmasi tabrakan beat global (409 Conflict)
        modalKonflik: {
            terbuka: false,
            modeAksi: 'create',
            idBaris: null,
            idChord: null,
            idPenempatan: null,
            idPenempatanKonflik: null,
            beatMulai: null,
            namaChordMasuk: '',
            namaChordAda: '',
        },

        get beatPerBar() {
            const pecahanBirama = String(this.formMetadata.time_signature || '4/4').split('/');
            const pembilangTerparse = parseInt(pecahanBirama[0], 10);
            return Number.isFinite(pembilangTerparse) && pembilangTerparse > 0 ? pembilangTerparse : 4;
        },

        get petaGridBeat() {
            return bangunGridBeat(this.daftarSection, this.beatPerBar);
        },

        ambilKelasKolomGridBeat() {
            const jumlahBeat = this.beatPerBar;
            if (jumlahBeat === 2) return 'grid-cols-2';
            if (jumlahBeat === 3) return 'grid-cols-3';
            if (jumlahBeat === 6) return 'grid-cols-3 sm:grid-cols-6';
            return 'grid-cols-4';
        },

        ambilGridBaris(idBaris) {
            return this.petaGridBeat[idBaris] || { barAwal: 1, barAkhirTerpakai: 0, daftarBar: [] };
        },

        mulaiSeretChordPustaka(eventSeret, itemChord) {
            this.payloadSeret = {
                tipeSumber: 'library',
                idChord: itemChord.id,
                namaChord: itemChord.name,
            };
            if (eventSeret.dataTransfer) {
                eventSeret.dataTransfer.effectAllowed = 'copy';
                eventSeret.dataTransfer.setData('text/plain', itemChord.name);
            }
        },

        mulaiSeretPenempatanTanpaBeat(eventSeret, itemPenempatan) {
            this.payloadSeret = {
                tipeSumber: 'unbeated-placement',
                idPenempatan: itemPenempatan.id,
                idBaris: itemPenempatan.lyric_line_id,
                idChord: itemPenempatan.chord_id,
                namaChord: itemPenempatan.chord_name,
            };
            if (eventSeret.dataTransfer) {
                eventSeret.dataTransfer.effectAllowed = 'move';
                eventSeret.dataTransfer.setData('text/plain', itemPenempatan.chord_name);
            }
        },

        mulaiSeretBeatTerpasang(eventSeret, itemPenempatan) {
            this.payloadSeret = {
                tipeSumber: 'beat-placement',
                idPenempatan: itemPenempatan.id,
                idBaris: itemPenempatan.lyric_line_id,
                idChord: itemPenempatan.chord_id,
                namaChord: itemPenempatan.chord_name,
                beatSaatIni: itemPenempatan.start_beat,
            };
            if (eventSeret.dataTransfer) {
                eventSeret.dataTransfer.effectAllowed = 'move';
                eventSeret.dataTransfer.setData('text/plain', itemPenempatan.chord_name);
            }
        },

        selesaiSeret() {
            this.payloadSeret = null;
            this.kunciBeatDisorot = null;
        },

        bisaJatuhDiBarisBeat(idBaris) {
            if (!this.payloadSeret) {
                return false;
            }
            if (this.payloadSeret.tipeSumber === 'library') {
                return true;
            }
            return Number(this.payloadSeret.idBaris) === Number(idBaris);
        },

        saatSeretDiAtasBeat(eventSeret, idBaris, beatGlobal) {
            if (!this.bisaJatuhDiBarisBeat(idBaris)) {
                return;
            }
            eventSeret.preventDefault();
            this.kunciBeatDisorot = `${idBaris}:${beatGlobal}`;
        },

        saatSeretKeluarBeat(idBaris, beatGlobal) {
            if (this.kunciBeatDisorot === `${idBaris}:${beatGlobal}`) {
                this.kunciBeatDisorot = null;
            }
        },

        apakahBeatDisorot(idBaris, beatGlobal) {
            return this.kunciBeatDisorot === `${idBaris}:${beatGlobal}`;
        },

        async saatJatuhDiBeat(eventSeret, itemBaris, beatGlobal) {
            eventSeret.preventDefault();
            this.kunciBeatDisorot = null;

            if (!this.payloadSeret || !this.bisaJatuhDiBarisBeat(itemBaris.id)) {
                this.payloadSeret = null;
                return;
            }

            const salinanPayload = { ...this.payloadSeret };
            this.payloadSeret = null;
            this.bersihkanUmpanBalik();

            if (salinanPayload.tipeSumber === 'library') {
                await this.kirimBuatPenempatanBeat(itemBaris, salinanPayload.idChord, salinanPayload.namaChord, beatGlobal, false);
            } else {
                await this.kirimPindahPenempatanBeat(itemBaris, salinanPayload.idPenempatan, salinanPayload.namaChord, beatGlobal, false);
            }
        },

        hapusPenempatanDariSemuaBaris(idPenempatan) {
            if (!idPenempatan) return;
            for (const itemSection of this.daftarSection) {
                for (const itemBaris of itemSection.lines) {
                    itemBaris.placements = itemBaris.placements.filter((itemCek) => Number(itemCek.id) !== Number(idPenempatan));
                }
            }
        },

        async kirimBuatPenempatanBeat(itemBaris, idChord, namaChord, beatMulai, paksaTimpa = false, idPenempatanKonflik = null) {
            const { status, ok, data: dataRespons } = await this.kirimPermintaanJson(
                `/lines/${itemBaris.id}/placements`,
                'POST',
                { chord_id: idChord, start_beat: beatMulai, force: paksaTimpa }
            );

            if (status === 409) {
                this.modalKonflik = {
                    terbuka: true,
                    modeAksi: 'create',
                    idBaris: itemBaris.id,
                    idChord,
                    idPenempatan: null,
                    idPenempatanKonflik: dataRespons.conflict?.id || null,
                    beatMulai,
                    namaChordMasuk: namaChord,
                    namaChordAda: dataRespons.conflict?.chord_name || 'chord lain',
                };
                return;
            }

            if (!ok) {
                this.tampilkanGalat(this.galatValidasiPertama(dataRespons, 'Gagal menempatkan chord pada beat.'));
                return;
            }

            if (paksaTimpa) {
                this.hapusPenempatanDariSemuaBaris(idPenempatanKonflik);
            }

            itemBaris.placements.push(dataRespons.placement);
            this.tampilkanSukses(`Chord ${dataRespons.placement.chord_name} ditempatkan di beat ${beatMulai}.`);
        },

        async kirimPindahPenempatanBeat(itemBaris, idPenempatan, namaChord, beatMulai, paksaTimpa = false, idPenempatanKonflik = null) {
            const penempatanAda = itemBaris.placements.find((itemCek) => Number(itemCek.id) === Number(idPenempatan));
            if (penempatanAda && Number(penempatanAda.start_beat) === Number(beatMulai)) {
                return;
            }

            const { status, ok, data: dataRespons } = await this.kirimPermintaanJson(
                `/placements/${idPenempatan}`,
                'PATCH',
                { start_beat: beatMulai, force: paksaTimpa }
            );

            if (status === 409) {
                this.modalKonflik = {
                    terbuka: true,
                    modeAksi: 'move',
                    idBaris: itemBaris.id,
                    idChord: penempatanAda ? penempatanAda.chord_id : null,
                    idPenempatan,
                    idPenempatanKonflik: dataRespons.conflict?.id || null,
                    beatMulai,
                    namaChordMasuk: namaChord,
                    namaChordAda: dataRespons.conflict?.chord_name || 'chord lain',
                };
                return;
            }

            if (!ok) {
                this.tampilkanGalat(this.galatValidasiPertama(dataRespons, 'Gagal memperbarui beat chord.'));
                return;
            }

            if (paksaTimpa && idPenempatanKonflik) {
                this.hapusPenempatanDariSemuaBaris(idPenempatanKonflik);
            }

            if (penempatanAda) {
                penempatanAda.start_beat = dataRespons.placement.start_beat;
            } else {
                itemBaris.placements.push(dataRespons.placement);
            }

            this.tampilkanSukses(`Beat chord ${dataRespons.placement.chord_name} diatur ke beat ${beatMulai}.`);
        },

        async konfirmasiTimpaKonflik() {
            const dataModal = { ...this.modalKonflik };
            this.modalKonflik.terbuka = false;

            const itemBaris = this.cariBarisDenganId(dataModal.idBaris);
            if (!itemBaris) {
                return;
            }

            if (dataModal.modeAksi === 'create') {
                await this.kirimBuatPenempatanBeat(
                    itemBaris,
                    dataModal.idChord,
                    dataModal.namaChordMasuk,
                    dataModal.beatMulai,
                    true,
                    dataModal.idPenempatanKonflik
                );
            } else {
                await this.kirimPindahPenempatanBeat(
                    itemBaris,
                    dataModal.idPenempatan,
                    dataModal.namaChordMasuk,
                    dataModal.beatMulai,
                    true,
                    dataModal.idPenempatanKonflik
                );
            }
        },

        batalModalKonflik() {
            this.modalKonflik.terbuka = false;
        },

        async lepasBeat(itemBaris, itemPenempatan) {
            this.bersihkanUmpanBalik();
            const { ok, data: dataRespons } = await this.kirimPermintaanJson(
                `/placements/${itemPenempatan.id}/release`,
                'POST',
                { coordinate: 'start_beat' }
            );

            if (!ok) {
                this.tampilkanGalat(this.galatValidasiPertama(dataRespons, 'Gagal melepas beat chord.'));
                return;
            }

            if (dataRespons.deleted) {
                itemBaris.placements = itemBaris.placements.filter(
                    (itemCek) => Number(itemCek.id) !== Number(itemPenempatan.id)
                );
                this.tampilkanSukses(`Chord ${itemPenempatan.chord_name} dihapus karena tidak memiliki posisi lirik maupun beat.`);
                return;
            }

            itemPenempatan.start_beat = null;
            this.tampilkanSukses(`Beat chord ${itemPenempatan.chord_name} dilepas tanpa mengubah posisi lirik.`);
        },

        async hapusPenempatan(itemBaris, itemPenempatan) {
            this.bersihkanUmpanBalik();
            const { ok, data: dataRespons } = await this.kirimPermintaanJson(
                `/placements/${itemPenempatan.id}`,
                'DELETE'
            );

            if (!ok) {
                this.tampilkanGalat(this.galatValidasiPertama(dataRespons, 'Gagal menghapus chord.'));
                return;
            }

            itemBaris.placements = itemBaris.placements.filter((itemCek) => Number(itemCek.id) !== Number(itemPenempatan.id));
            this.tampilkanSukses('Chord dihapus dari kedua editor.');
        },
    });
}
