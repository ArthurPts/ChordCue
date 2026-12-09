/**
 * State dan helper bersama untuk Simple Editor dan Beat Editor ChordCue:
 * mengelola metadata lagu, kategori, upload/hapus/pratinjau backing track MP3,
 * bilah nudge offset (>= 0.000), pencarian Pustaka Chord, dan daftar chord belum digunakan.
 */

/**
 * Menggabungkan objek dasar dan objek ekstensi sambil mempertahankan getter (`get ...()`).
 *
 * @param {Object} objekDasar
 * @param {Object} objekEkstensi
 * @returns {Object}
 */
export function gabungMixinEditor(objekDasar, objekEkstensi) {
    const hasilGabung = {};
    Object.defineProperties(hasilGabung, Object.getOwnPropertyDescriptors(objekDasar));
    Object.defineProperties(hasilGabung, Object.getOwnPropertyDescriptors(objekEkstensi));
    return hasilGabung;
}

/**
 * Membangun state serta method bersama panel atas dan Pustaka Chord editor lagu.
 *
 * @param {Object} configAwal
 * @returns {Object}
 */
export function buatStateEditorBersama(configAwal) {
    const offsetAwal = Number(configAwal.song?.backing_track_offset ?? 0);

    return {
        idLagu: configAwal.song.id,
        daftarChord: configAwal.chords || [],
        daftarKategori: configAwal.categories || [],
        daftarSection: configAwal.sections || [],

        // State form metadata lagu
        formMetadata: {
            title: configAwal.song.title || '',
            artist: configAwal.song.artist || '',
            default_key: configAwal.song.default_key || '',
            bpm: Number(configAwal.song.bpm ?? 80),
            time_signature: configAwal.song.time_signature || '4/4',
            visibility: configAwal.song.visibility || 'private',
            category_ids: (configAwal.song.category_ids || []).map((idItem) => Number(idItem)),
        },
        tampilkanKategori: false,
        sedangSimpanMeta: false,
        pesanMeta: '',
        galatMeta: '',

        // State backing track
        urlBackingTrack: configAwal.song.backing_track_url || null,
        namaAudioTerpilih: '',
        sedangUnggahAudio: false,
        pesanAudio: '',
        galatAudio: '',
        audioSedangPutar: false,
        audioSedangBisu: false,
        waktuAudioSaatIni: 0,
        durasiAudio: 0,

        // State offset
        offsetAwalTersimpan: Number.isFinite(offsetAwal) ? Math.max(0, offsetAwal) : 0,
        inputOffset: (Number.isFinite(offsetAwal) ? Math.max(0, offsetAwal) : 0).toFixed(3),
        statusOffset: '',
        galatOffset: '',
        timerDebounceOffset: null,

        // Pencarian pustaka chord
        pencarianChord: '',

        // Umpan balik umum editor
        pesanEditor: '',
        galatEditor: '',

        get tokenCsrf() {
            const elemenMeta = document.querySelector('meta[name="csrf-token"]');
            return elemenMeta ? elemenMeta.getAttribute('content') : '';
        },

        get daftarChordTersaring() {
            const kataKunci = this.pencarianChord.trim().toLowerCase();
            if (!kataKunci) {
                return this.daftarChord;
            }
            const hasilSaring = [];
            for (const itemChord of this.daftarChord) {
                if (itemChord.name.toLowerCase().includes(kataKunci)) {
                    hasilSaring.push(itemChord);
                }
            }
            return hasilSaring;
        },

        /**
         * Daftar chord yang belum memiliki koordinat lengkap
         * (`position` atau `start_beat` masih kosong).
         */
        get daftarPenempatanBelumDipakai() {
            const daftarItem = [];
            for (const itemSection of this.daftarSection) {
                for (const itemBaris of itemSection.lines) {
                    for (const itemPenempatan of itemBaris.placements) {
                        const punyaPosisi = itemPenempatan.position !== null && itemPenempatan.position !== undefined;
                        const punyaBeat = itemPenempatan.start_beat !== null && itemPenempatan.start_beat !== undefined;
                        if (!punyaPosisi || !punyaBeat) {
                            daftarItem.push(itemPenempatan);
                        }
                    }
                }
            }
            return daftarItem;
        },

        bersihkanUmpanBalik() {
            this.pesanEditor = '';
            this.galatEditor = '';
        },

        tampilkanSukses(pesan) {
            this.galatEditor = '';
            this.pesanEditor = pesan;
        },

        tampilkanGalat(pesan) {
            this.pesanEditor = '';
            this.galatEditor = pesan;
        },

        cariBarisDenganId(idBaris) {
            for (const itemSection of this.daftarSection) {
                for (const itemBaris of itemSection.lines) {
                    if (Number(itemBaris.id) === Number(idBaris)) {
                        return itemBaris;
                    }
                }
            }
            return null;
        },

        async kirimPermintaanJson(urlTujuan, metodeHttp, isiPermintaan = null, apakahFormData = false) {
            const daftarHeader = {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': this.tokenCsrf,
            };

            const opsiPermintaan = {
                method: metodeHttp,
                headers: daftarHeader,
                credentials: 'same-origin',
            };

            if (isiPermintaan !== null) {
                if (apakahFormData) {
                    opsiPermintaan.body = isiPermintaan;
                } else {
                    daftarHeader['Content-Type'] = 'application/json';
                    opsiPermintaan.body = JSON.stringify(isiPermintaan);
                }
            }

            const responsHttp = await fetch(urlTujuan, opsiPermintaan);
            let dataRespons = {};
            try {
                dataRespons = await responsHttp.json();
            } catch (galat) {
                dataRespons = {};
            }

            return { status: responsHttp.status, ok: responsHttp.ok, data: dataRespons };
        },

        galatValidasiPertama(dataRespons, pesanCadangan) {
            if (dataRespons && dataRespons.errors) {
                const daftarKunci = Object.keys(dataRespons.errors);
                if (daftarKunci.length > 0 && Array.isArray(dataRespons.errors[daftarKunci[0]]) && dataRespons.errors[daftarKunci[0]].length > 0) {
                    return dataRespons.errors[daftarKunci[0]][0];
                }
            }
            return (dataRespons && dataRespons.message) ? dataRespons.message : pesanCadangan;
        },

        punyaKategori(idKategori) {
            return this.formMetadata.category_ids.includes(Number(idKategori));
        },

        ubahKategori(idKategori) {
            const idNumerik = Number(idKategori);
            if (this.formMetadata.category_ids.includes(idNumerik)) {
                this.formMetadata.category_ids = this.formMetadata.category_ids.filter((idItem) => idItem !== idNumerik);
            } else {
                this.formMetadata.category_ids = [...this.formMetadata.category_ids, idNumerik];
            }
        },

        daftarKategoriTerpilih() {
            return this.daftarKategori.filter((itemKategori) => this.formMetadata.category_ids.includes(Number(itemKategori.id)));
        },

        saatBackingTrackDipilih(inputBerkas) {
            this.galatAudio = '';
            this.pesanAudio = '';
            if (inputBerkas && inputBerkas.files && inputBerkas.files.length > 0) {
                this.namaAudioTerpilih = inputBerkas.files[0].name;
            } else {
                this.namaAudioTerpilih = '';
            }
        },

        // --- Metadata Lagu + Kategori + Upload Audio MP3 Gabungan ---
        async simpanMetadata() {
            this.sedangSimpanMeta = true;
            this.pesanMeta = '';
            this.galatMeta = '';
            this.pesanAudio = '';
            this.galatAudio = '';

            try {
                const dataFormulir = new FormData();
                dataFormulir.append('_method', 'PATCH');
                dataFormulir.append('title', this.formMetadata.title);
                dataFormulir.append('artist', this.formMetadata.artist || '');
                dataFormulir.append('default_key', this.formMetadata.default_key || '');
                dataFormulir.append('bpm', String(Number(this.formMetadata.bpm)));
                dataFormulir.append('time_signature', this.formMetadata.time_signature);
                dataFormulir.append('visibility', this.formMetadata.visibility);
                dataFormulir.append('sync_categories', '1');

                for (const idKategori of this.formMetadata.category_ids) {
                    dataFormulir.append('category_ids[]', String(idKategori));
                }

                const inputBerkas = this.$refs.inputBackingTrack;
                if (inputBerkas && inputBerkas.files && inputBerkas.files.length > 0) {
                    dataFormulir.append('backing_track', inputBerkas.files[0]);
                }

                const { ok, data: dataRespons } = await this.kirimPermintaanJson(
                    `/songs/${this.idLagu}`,
                    'POST',
                    dataFormulir,
                    true
                );

                if (!ok) {
                    this.galatMeta = this.galatValidasiPertama(dataRespons, 'Gagal menyimpan perubahan lagu.');
                    return;
                }

                if (dataRespons.song) {
                    this.formMetadata.title = dataRespons.song.title;
                    this.formMetadata.artist = dataRespons.song.artist || '';
                    this.formMetadata.default_key = dataRespons.song.default_key || '';
                    this.formMetadata.bpm = Number(dataRespons.song.bpm);
                    this.formMetadata.time_signature = dataRespons.song.time_signature;
                    this.formMetadata.visibility = dataRespons.song.visibility;
                    if (Array.isArray(dataRespons.song.category_ids)) {
                        this.formMetadata.category_ids = dataRespons.song.category_ids.map((idItem) => Number(idItem));
                    }
                    this.urlBackingTrack = dataRespons.song.backing_track_url || null;
                    if (inputBerkas && inputBerkas.files && inputBerkas.files.length > 0) {
                        this.resetPratinjauAudio();
                    }
                    if (dataRespons.song.backing_track_offset !== undefined && dataRespons.song.backing_track_offset !== null) {
                        this.inputOffset = Math.max(0, Number(dataRespons.song.backing_track_offset)).toFixed(3);
                        this.offsetAwalTersimpan = Math.max(0, Number(dataRespons.song.backing_track_offset));
                    }
                }

                if (inputBerkas) {
                    inputBerkas.value = '';
                }
                this.namaAudioTerpilih = '';
                this.pesanMeta = dataRespons.message || 'Perubahan lagu berhasil disimpan.';
            } catch (galat) {
                this.galatMeta = 'Terjadi gangguan jaringan saat menyimpan perubahan.';
            } finally {
                this.sedangSimpanMeta = false;
            }
        },

        // --- Pemutar Pratinjau Audio Backing Track (Tema Gelap Kustom) ---
        resetPratinjauAudio() {
            const elemenAudio = this.$refs.elemenAudioBacking;
            if (elemenAudio) {
                elemenAudio.pause();
                elemenAudio.currentTime = 0;
            }
            this.audioSedangPutar = false;
            this.waktuAudioSaatIni = 0;
            this.durasiAudio = 0;
        },

        async ubahPratinjauAudio() {
            const elemenAudio = this.$refs.elemenAudioBacking;
            if (!elemenAudio || !this.urlBackingTrack) return;
            if (elemenAudio.paused) {
                try {
                    await elemenAudio.play();
                    this.audioSedangPutar = true;
                } catch (galat) {
                    this.audioSedangPutar = false;
                    this.galatAudio = 'Pratinjau audio tidak dapat diputar. Periksa format atau izin browser.';
                }
            } else {
                elemenAudio.pause();
                this.audioSedangPutar = false;
            }
        },

        ubahBisuPratinjauAudio() {
            const elemenAudio = this.$refs.elemenAudioBacking;
            this.audioSedangBisu = !this.audioSedangBisu;
            if (elemenAudio) {
                elemenAudio.muted = this.audioSedangBisu;
            }
        },

        geserPratinjauAudio(nilaiPosisi) {
            const elemenAudio = this.$refs.elemenAudioBacking;
            const posisiTarget = Math.max(0, Number(nilaiPosisi) || 0);
            this.waktuAudioSaatIni = posisiTarget;
            if (elemenAudio) {
                elemenAudio.currentTime = posisiTarget;
            }
        },

        saatMetadataAudioDimuat(eventAudio) {
            const elemenAudio = eventAudio.target;
            this.durasiAudio = Number.isFinite(elemenAudio?.duration) ? elemenAudio.duration : 0;
            this.waktuAudioSaatIni = 0;
            elemenAudio.muted = this.audioSedangBisu;
        },

        saatWaktuAudioBerubah(eventAudio) {
            const elemenAudio = eventAudio.target;
            this.waktuAudioSaatIni = Number.isFinite(elemenAudio?.currentTime) ? elemenAudio.currentTime : 0;
            if (Number.isFinite(elemenAudio?.duration) && elemenAudio.duration > 0) {
                this.durasiAudio = elemenAudio.duration;
            }
        },

        saatAudioSelesai() {
            this.audioSedangPutar = false;
            this.waktuAudioSaatIni = 0;
        },

        formatWaktuAudio(jumlahDetik) {
            const detikAman = Math.max(0, Math.floor(Number(jumlahDetik) || 0));
            const jumlahMenit = Math.floor(detikAman / 60);
            const sisaDetik = detikAman % 60;
            return `${jumlahMenit}:${String(sisaDetik).padStart(2, '0')}`;
        },

        // --- Backing Track Hapus ---
        async hapusBackingTrack() {
            this.sedangUnggahAudio = true;
            this.pesanAudio = '';
            this.galatAudio = '';

            try {
                const { ok, data: dataRespons } = await this.kirimPermintaanJson(
                    `/songs/${this.idLagu}/backing-track`,
                    'DELETE'
                );

                if (!ok) {
                    this.galatAudio = this.galatValidasiPertama(dataRespons, 'Gagal menghapus backing track.');
                    return;
                }

                this.resetPratinjauAudio();
                this.urlBackingTrack = null;
                this.inputOffset = '0.000';
                this.offsetAwalTersimpan = 0;
                this.pesanAudio = dataRespons.message || 'Backing track berhasil dihapus.';
            } catch (galat) {
                this.galatAudio = 'Terjadi gangguan saat menghapus backing track.';
            } finally {
                this.sedangUnggahAudio = false;
            }
        },

        // --- Offset Nudge Controls (Clamp >= 0) ---
        geserOffset(selisihDetik) {
            const nilaiSaatIni = Math.max(0, parseFloat(this.inputOffset) || 0);
            const nilaiBerikutnya = Math.max(0, Math.round((nilaiSaatIni + selisihDetik) * 1000) / 1000);
            this.inputOffset = nilaiBerikutnya.toFixed(3);
            this.simpanOffset(nilaiBerikutnya);
        },

        resetOffset() {
            const nilaiDasar = Math.max(0, this.offsetAwalTersimpan);
            this.inputOffset = nilaiDasar.toFixed(3);
            this.simpanOffset(nilaiDasar);
        },

        saatInputOffsetDiketik() {
            this.statusOffset = '';
            this.galatOffset = '';

            if (this.timerDebounceOffset) {
                clearTimeout(this.timerDebounceOffset);
            }

            const teksMentah = String(this.inputOffset).trim();
            if (/^\d+(\.\d{1,3})?$/.test(teksMentah)) {
                const nilaiNumerik = Math.max(0, parseFloat(teksMentah));
                this.timerDebounceOffset = setTimeout(() => {
                    this.simpanOffset(nilaiNumerik);
                }, 400);
            }
        },

        terapkanInputOffset() {
            if (this.timerDebounceOffset) {
                clearTimeout(this.timerDebounceOffset);
                this.timerDebounceOffset = null;
            }

            const hasilParse = parseFloat(this.inputOffset);
            const nilaiTerbatas = Number.isFinite(hasilParse) ? Math.min(999.999, Math.max(0, Math.round(hasilParse * 1000) / 1000)) : 0;
            this.inputOffset = nilaiTerbatas.toFixed(3);
            this.simpanOffset(nilaiTerbatas);
        },

        async simpanOffset(detikNumerik) {
            this.statusOffset = 'Menyimpan...';
            this.galatOffset = '';

            try {
                const nilaiPayloadOffset = Math.min(999.999, Math.max(0, Math.round(Number(detikNumerik) * 1000) / 1000));
                const { ok, data: dataRespons } = await this.kirimPermintaanJson(
                    `/songs/${this.idLagu}/backing-track/offset`,
                    'PATCH',
                    { offset: nilaiPayloadOffset }
                );

                if (!ok) {
                    this.statusOffset = '';
                    this.galatOffset = this.galatValidasiPertama(dataRespons, 'Gagal menyimpan offset.');
                    return;
                }

                const nilaiTersimpan = Math.max(0, Number(dataRespons.backing_track_offset ?? nilaiPayloadOffset));
                this.inputOffset = nilaiTersimpan.toFixed(3);
                this.offsetAwalTersimpan = nilaiTersimpan;
                this.statusOffset = 'Tersimpan';
            } catch (galat) {
                this.statusOffset = '';
                this.galatOffset = 'Gagal menyimpan offset ke server.';
            }
        },
    };
}
