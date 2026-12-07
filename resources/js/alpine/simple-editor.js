import { buatStateEditorBersama, gabungMixinEditor } from './editor-shared.js';

/**
 * Komponen Alpine.js untuk halaman Simple Editor (/songs/{lagu}/editor/simple).
 * Menggunakan state panel atas bersama dan menangani CRUD section & baris lirik
 * serta drag-and-drop chord per karakter.
 */
export function editorSimple(configAwal) {
    const stateBersama = buatStateEditorBersama(configAwal);

    return gabungMixinEditor(stateBersama, {
        // Editor inline section & baris
        namaSectionBaru: '',
        tampilFormSectionBaru: false,
        idSectionDiedit: null,
        namaSectionDiedit: '',

        idSectionTambahBaris: null,
        isiBarisBaru: '',
        idBarisDiedit: null,
        isiBarisDiedit: '',

        // State drag and drop
        payloadSeret: null,
        targetJatuhAktif: null,

        // State modal konflik 409
        modalKonflik: {
            terbuka: false,
            modeAksi: 'create',
            idBaris: null,
            idChord: null,
            idPenempatan: null,
            posisiHuruf: null,
            namaChordMasuk: '',
            namaChordAda: '',
        },

        // --- CRUD Section ---
        async tambahSection() {
            const namaSection = this.namaSectionBaru.trim();
            if (!namaSection) {
                this.tampilkanGalat('Nama section tidak boleh kosong.');
                return;
            }

            this.bersihkanUmpanBalik();
            const { ok, data: dataRespons } = await this.kirimPermintaanJson(
                `/songs/${this.idLagu}/sections`,
                'POST',
                { name: namaSection }
            );

            if (!ok) {
                this.tampilkanGalat(this.galatValidasiPertama(dataRespons, 'Gagal menambah section.'));
                return;
            }

            this.daftarSection.push(dataRespons.section);
            this.namaSectionBaru = '';
            this.tampilFormSectionBaru = false;
            this.tampilkanSukses('Section berhasil ditambahkan.');
        },

        mulaiEditSection(itemSection) {
            this.idSectionDiedit = itemSection.id;
            this.namaSectionDiedit = itemSection.name;
        },

        batalEditSection() {
            this.idSectionDiedit = null;
            this.namaSectionDiedit = '';
        },

        async simpanNamaSection(itemSection) {
            const namaSection = this.namaSectionDiedit.trim();
            if (!namaSection) {
                this.tampilkanGalat('Nama section tidak boleh kosong.');
                return;
            }

            this.bersihkanUmpanBalik();
            const { ok, data: dataRespons } = await this.kirimPermintaanJson(
                `/sections/${itemSection.id}`,
                'PATCH',
                { name: namaSection }
            );

            if (!ok) {
                this.tampilkanGalat(this.galatValidasiPertama(dataRespons, 'Gagal memperbarui nama section.'));
                return;
            }

            itemSection.name = dataRespons.section.name;
            this.batalEditSection();
            this.tampilkanSukses('Nama section diperbarui.');
        },

        async hapusSection(itemSection) {
            this.bersihkanUmpanBalik();
            const { ok, data: dataRespons } = await this.kirimPermintaanJson(
                `/sections/${itemSection.id}`,
                'DELETE'
            );

            if (!ok) {
                this.tampilkanGalat(this.galatValidasiPertama(dataRespons, 'Gagal menghapus section.'));
                return;
            }

            this.daftarSection = this.daftarSection.filter((itemCek) => itemCek.id !== itemSection.id);
            this.tampilkanSukses('Section berhasil dihapus.');
        },

        // --- CRUD Baris Lirik ---
        bukaTambahBaris(idSection) {
            this.idSectionTambahBaris = idSection;
            this.isiBarisBaru = '';
        },

        batalTambahBaris() {
            this.idSectionTambahBaris = null;
            this.isiBarisBaru = '';
        },

        async tambahBaris(itemSection) {
            const isiBaris = this.isiBarisBaru;
            if (!isiBaris.trim()) {
                this.tampilkanGalat('Teks baris lirik tidak boleh kosong.');
                return;
            }

            this.bersihkanUmpanBalik();
            const { ok, data: dataRespons } = await this.kirimPermintaanJson(
                `/sections/${itemSection.id}/lines`,
                'POST',
                { content: isiBaris }
            );

            if (!ok) {
                this.tampilkanGalat(this.galatValidasiPertama(dataRespons, 'Gagal menambah baris lirik.'));
                return;
            }

            itemSection.lines.push(dataRespons.line);
            this.batalTambahBaris();
            this.tampilkanSukses('Baris lirik berhasil ditambahkan.');
        },

        mulaiEditBaris(itemBaris) {
            this.idBarisDiedit = itemBaris.id;
            this.isiBarisDiedit = itemBaris.content;
        },

        batalEditBaris() {
            this.idBarisDiedit = null;
            this.isiBarisDiedit = '';
        },

        async simpanIsiBaris(itemBaris) {
            const isiBaris = this.isiBarisDiedit;
            if (!isiBaris.trim()) {
                this.tampilkanGalat('Teks baris lirik tidak boleh kosong.');
                return;
            }

            this.bersihkanUmpanBalik();
            const { ok, data: dataRespons } = await this.kirimPermintaanJson(
                `/lines/${itemBaris.id}`,
                'PATCH',
                { content: isiBaris }
            );

            if (!ok) {
                this.tampilkanGalat(this.galatValidasiPertama(dataRespons, 'Gagal memperbarui baris lirik.'));
                return;
            }

            itemBaris.content = dataRespons.line.content;
            itemBaris.placements = dataRespons.line.placements || [];
            this.batalEditBaris();
            this.tampilkanSukses('Baris lirik berhasil diperbarui.');
        },

        async hapusBaris(itemSection, itemBaris) {
            this.bersihkanUmpanBalik();
            const { ok, data: dataRespons } = await this.kirimPermintaanJson(
                `/lines/${itemBaris.id}`,
                'DELETE'
            );

            if (!ok) {
                this.tampilkanGalat(this.galatValidasiPertama(dataRespons, 'Gagal menghapus baris lirik.'));
                return;
            }

            itemSection.lines = itemSection.lines.filter((itemCek) => itemCek.id !== itemBaris.id);
            this.tampilkanSukses('Baris lirik berhasil dihapus.');
        },

        // --- Helper Karakter & Drag-and-Drop Penempatan ---
        ambilDaftarKarakter(itemBaris) {
            return Array.from(itemBaris.content || '');
        },

        ambilPenempatanDiPosisi(itemBaris, indeksKarakter) {
            if (!itemBaris || !Array.isArray(itemBaris.placements)) {
                return null;
            }
            for (const itemPenempatan of itemBaris.placements) {
                if (itemPenempatan.position === indeksKarakter) {
                    return itemPenempatan;
                }
            }
            return null;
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

        mulaiSeretChordTerpasang(eventSeret, itemPenempatan) {
            this.payloadSeret = {
                tipeSumber: 'placement',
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

        selesaiSeret() {
            this.payloadSeret = null;
            this.targetJatuhAktif = null;
        },

        bisaJatuhDiBaris(idBaris) {
            if (!this.payloadSeret) {
                return false;
            }
            if (this.payloadSeret.tipeSumber === 'library') {
                return true;
            }
            return Number(this.payloadSeret.idBaris) === Number(idBaris);
        },

        saatSeretDiAtasSlot(eventSeret, idBaris, indeksKarakter) {
            if (!this.bisaJatuhDiBaris(idBaris)) {
                return;
            }
            eventSeret.preventDefault();
            this.targetJatuhAktif = `${idBaris}:${indeksKarakter}`;
        },

        saatSeretKeluarSlot(idBaris, indeksKarakter) {
            if (this.targetJatuhAktif === `${idBaris}:${indeksKarakter}`) {
                this.targetJatuhAktif = null;
            }
        },

        apakahSlotDisorot(idBaris, indeksKarakter) {
            return this.targetJatuhAktif === `${idBaris}:${indeksKarakter}`;
        },

        async saatJatuhDiSlot(eventSeret, itemBaris, indeksKarakter) {
            eventSeret.preventDefault();
            this.targetJatuhAktif = null;

            if (!this.payloadSeret || !this.bisaJatuhDiBaris(itemBaris.id)) {
                this.payloadSeret = null;
                return;
            }

            const salinanPayload = { ...this.payloadSeret };
            const posisiAman = Math.max(0, Number(indeksKarakter));
            this.payloadSeret = null;
            this.bersihkanUmpanBalik();

            if (salinanPayload.tipeSumber === 'library') {
                await this.kirimBuatPenempatan(itemBaris, salinanPayload.idChord, salinanPayload.namaChord, posisiAman, false);
            } else if (salinanPayload.tipeSumber === 'placement') {
                await this.kirimPindahPenempatan(itemBaris, salinanPayload.idPenempatan, salinanPayload.namaChord, posisiAman, false);
            }
        },

        async kirimBuatPenempatan(itemBaris, idChord, namaChord, posisiHuruf, paksaTimpa = false) {
            const { status, ok, data: dataRespons } = await this.kirimPermintaanJson(
                `/lines/${itemBaris.id}/placements`,
                'POST',
                { chord_id: idChord, position: posisiHuruf, force: paksaTimpa }
            );

            if (status === 409) {
                this.modalKonflik = {
                    terbuka: true,
                    modeAksi: 'create',
                    idBaris: itemBaris.id,
                    idChord,
                    idPenempatan: null,
                    posisiHuruf,
                    namaChordMasuk: namaChord,
                    namaChordAda: dataRespons.conflict?.chord_name || 'chord lain',
                };
                return;
            }

            if (!ok) {
                this.tampilkanGalat(this.galatValidasiPertama(dataRespons, 'Gagal menempatkan chord.'));
                return;
            }

            if (paksaTimpa) {
                itemBaris.placements = itemBaris.placements.filter((itemCek) => itemCek.position !== posisiHuruf);
            }
            itemBaris.placements.push(dataRespons.placement);
            this.tampilkanSukses(`Chord ${dataRespons.placement.chord_name} ditempatkan.`);
        },

        async kirimPindahPenempatan(itemBaris, idPenempatan, namaChord, posisiHuruf, paksaTimpa = false) {
            const penempatanAda = itemBaris.placements.find((itemCek) => Number(itemCek.id) === Number(idPenempatan));
            if (penempatanAda && penempatanAda.position === posisiHuruf) {
                return;
            }

            const { status, ok, data: dataRespons } = await this.kirimPermintaanJson(
                `/placements/${idPenempatan}`,
                'PATCH',
                { position: posisiHuruf, force: paksaTimpa }
            );

            if (status === 409) {
                this.modalKonflik = {
                    terbuka: true,
                    modeAksi: 'move',
                    idBaris: itemBaris.id,
                    idChord: penempatanAda ? penempatanAda.chord_id : null,
                    idPenempatan,
                    posisiHuruf,
                    namaChordMasuk: namaChord,
                    namaChordAda: dataRespons.conflict?.chord_name || 'chord lain',
                };
                return;
            }

            if (!ok) {
                this.tampilkanGalat(this.galatValidasiPertama(dataRespons, 'Gagal memindahkan chord.'));
                return;
            }

            if (paksaTimpa) {
                itemBaris.placements = itemBaris.placements.filter(
                    (itemCek) => Number(itemCek.id) !== Number(idPenempatan) && itemCek.position !== posisiHuruf
                );
                itemBaris.placements.push(dataRespons.placement);
            } else if (penempatanAda) {
                penempatanAda.position = dataRespons.placement.position;
            }

            this.tampilkanSukses(`Posisi chord ${dataRespons.placement.chord_name} dipindahkan.`);
        },

        async konfirmasiTimpaKonflik() {
            const dataModal = { ...this.modalKonflik };
            this.modalKonflik.terbuka = false;

            const itemBaris = this.cariBarisDenganId(dataModal.idBaris);
            if (!itemBaris) {
                return;
            }

            if (dataModal.modeAksi === 'create') {
                await this.kirimBuatPenempatan(itemBaris, dataModal.idChord, dataModal.namaChordMasuk, dataModal.posisiHuruf, true);
            } else {
                await this.kirimPindahPenempatan(itemBaris, dataModal.idPenempatan, dataModal.namaChordMasuk, dataModal.posisiHuruf, true);
            }
        },

        batalModalKonflik() {
            this.modalKonflik.terbuka = false;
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
            this.tampilkanSukses('Chord dihapus dari baris lirik.');
        },
    });
}
