import { MesinAudio } from '../audio/audio-engine';
import {
    PengendaliGulirOtomatis,
    bacaGulirOtomatisTersimpan,
    simpanGulirOtomatis,
} from '../player/auto-scroll';

/**
 * Komponen Alpine.js untuk Halaman Player Latihan ChordCue.
 * Mengikuti arsitektur "Stage & Tape Deck" dan SPESIFIKASI_SISTEM_ChordCue.md §5.6, §7.4, & §9.3.
 *
 * @param {Object} configPlayer
 * @returns {Object}
 */
export function playerChordSheet(configPlayer = {}) {
    return {
        idLagu: configPlayer.songId,
        bpmLagu: Number(configPlayer.songBpm || 80),
        marginAbaAbaMs: Number(configPlayer.cueMarginMs ?? 1000),
        ambangSunyiSuaraDb: Number(configPlayer.speechSilenceThresholdDb ?? -40.0),
        potongAbaAbaChordMs: Number(configPlayer.chordCueTrimMs ?? 0),
        punyaLirikAwal: Boolean(configPlayer.hasInitialLyrics || false),

        // Parameter Sesi Latihan
        bpmSesi: Number(configPlayer.songBpm || 80),
        transposeSaatIni: 0,
        tampilanKunciDasar: (configPlayer.initialKey && String(configPlayer.initialKey).trim() !== '') ? configPlayer.initialKey : '-',
        punyaBackingTrack: Boolean(configPlayer.hasInitialBackingTrack || false),
        offsetBackingTrack: Number(configPlayer.initialBackingOffset ?? 0.0),

        // Status Playback
        sedangMemutar: false,
        sedangMemulai: false,
        pesanStatus: 'Memuat data lagu...',
        beatSaatIni: 0,
        barSaatIni: 0,
        sedangCountIn: false,
        pembilangBar: Number(configPlayer.initialTimeSigNum || 4),
        penyebutBar: Number(configPlayer.initialTimeSigDen || 4),

        // Status Mute Jalur Audio & Gulir Otomatis
        apakahMetronomBisu: false,
        apakahSuaraChordBisu: false,
        apakahBackingTrackBisu: false,
        backingTrackBisuSebelumUbahTempo: false,
        gulirOtomatisAktif: bacaGulirOtomatisTersimpan(),

        // Data Timeline & Kesiapan Audio
        dataTimeline: null,
        sedangMemuat: true,
        sedangPramuat: false,
        sudahPramuat: false,
        pramuatGagal: false,
        apakahAudioChordTakTersedia: false,
        apakahBackingTrackGagal: false,
        audioSiap: false,
        jumlahChordMenunggu: 0,
        progresPramuat: { termuat: 0, total: 0, persen: 0 },

        // Polling Kesiapan Audio (Interval & batas waktu tunggu dari konfigurasi .env / config/chordcue.php)
        intervalPollingDetik: Math.max(1, Number(configPlayer.pollIntervalSeconds ?? 3)),
        batasPollingDetik: Math.max(1, Number(configPlayer.pollTimeoutSeconds ?? 60)),
        timerPolling: null,
        detikPolling: 0,
        batasPollingTercapai: false,
        pollingSedangBerjalan: false,
        pengendaliFetchTimeline: null,
        urutanPermintaanTimeline: 0,

        // Status Visual Penempatan Chord { [idPenempatan]: 'normal' | 'active' | 'played' }
        petaStatusChord: {},

        // Instance Mesin Audio & Auto-Scroll
        mesinAudio: null,
        pengendaliGulir: null,

        /**
         * Inisialisasi komponen Alpine, MesinAudio, dan PengendaliGulirOtomatis.
         */
        init() {
            this.pengendaliGulir = new PengendaliGulirOtomatis({
                ambilJam: () => (this.mesinAudio ? this.mesinAudio.ambilCuplikanJam() : null),
                ambilElemenTapeDeck: () => this.$refs.dekTape || null,
                ambilElemenLembarChord: () => this.$refs.lembarChord || null,
            });

            this.mesinAudio = new MesinAudio({
                cueMarginMs: this.marginAbaAbaMs,
                speechSilenceThresholdDb: this.ambangSunyiSuaraDb,
                chordCueTrimMs: this.potongAbaAbaChordMs,
                saatStatusChordBerubah: (idPenempatan, statusBaru) => {
                    this.petaStatusChord[idPenempatan] = statusBaru;
                },
                saatDetakIntro: (sisaKeCountIn, sisaKeLagu, adaOffset = false) => {
                    this.sedangCountIn = false;
                    this.beatSaatIni = 0;
                    this.barSaatIni = 0;
                    if (adaOffset || this.offsetBackingTrack > 0) {
                        this.pesanStatus = `Offset: ${sisaKeLagu.toFixed(1)} dtk · metronom dalam ${sisaKeCountIn.toFixed(1)} dtk`;
                    } else {
                        this.pesanStatus = `Persiapan aba-aba: metronom dalam ${sisaKeCountIn.toFixed(1)} dtk`;
                    }
                },
                saatStatusAsetBerubah: ({ apakahBackingTrackGagal, apakahAudioChordTakTersedia }) => {
                    if (typeof apakahBackingTrackGagal === 'boolean') {
                        this.apakahBackingTrackGagal = apakahBackingTrackGagal;
                    }
                    if (typeof apakahAudioChordTakTersedia === 'boolean') {
                        this.apakahAudioChordTakTersedia = apakahAudioChordTakTersedia;
                    }
                    if (!this.sedangMemutar) {
                        this.perbaruiPesanStatus();
                    }
                },
                saatDetakCountIn: (hitunganCountIn, totalBeat, sisaOffset, offsetSudahMulai, waktuMenujuMulaiOffset) => {
                    if (offsetSudahMulai) {
                        this.pesanStatus = `Hitungan Mundur: ${hitunganCountIn} / ${totalBeat} · Offset ${sisaOffset.toFixed(1)} dtk`;
                    } else {
                        this.pesanStatus = `Hitungan Mundur: ${hitunganCountIn} / ${totalBeat} · Offset dalam ${waktuMenujuMulaiOffset.toFixed(1)} dtk`;
                    }
                },
                saatDetakBeat: (nomorBeat, nomorBar, apakahAksen) => {
                    const beatPerBar = this.pembilangBar;
                    if (nomorBeat <= 0) {
                        this.sedangCountIn = true;
                        const hitunganCountIn = nomorBeat + beatPerBar;
                        this.beatSaatIni = hitunganCountIn;
                        this.barSaatIni = 0;
                        this.pesanStatus = `Hitungan Mundur: ${hitunganCountIn} / ${beatPerBar}`;
                    } else {
                        this.sedangCountIn = false;
                        this.beatSaatIni = ((nomorBeat - 1) % beatPerBar) + 1;
                        this.barSaatIni = nomorBar;
                        this.pesanStatus = `Bar ${nomorBar} • Beat ${this.beatSaatIni}`;
                    }
                },
                saatStatusPutarBerubah: (statusPutar) => {
                    this.sedangMemutar = (statusPutar === 'playing');
                    if (statusPutar === 'playing' && this.gulirOtomatisAktif && this.pengendaliGulir) {
                        this.pengendaliGulir.mulai();
                    }
                    if (statusPutar === 'stopped') {
                        if (this.pengendaliGulir) {
                            this.pengendaliGulir.hentikan();
                        }
                        this.sedangCountIn = false;
                        this.beatSaatIni = 0;
                        this.barSaatIni = 0;
                        this.perbaruiPesanStatus();
                    }
                },
                saatLaguSelesai: () => {
                    if (this.pengendaliGulir) {
                        this.pengendaliGulir.hentikan();
                    }
                    this.pesanStatus = 'Lagu selesai';
                    this.sedangMemutar = false;
                    this.sedangCountIn = false;
                },
            });

            this.ambilTimeline();
        },

        /**
         * Membersihkan timer, listener auto-scroll, dan audio saat komponen dilepas.
         */
        destroy() {
            this.hentikanPolling();
            if (this.pengendaliGulir) {
                this.pengendaliGulir.hancurkan();
            }
            if (this.mesinAudio) {
                this.mesinAudio.hentikan();
            }
        },

        /**
         * Memeriksa apakah lagu memiliki setidaknya satu section dan baris lirik.
         */
        get punyaLirik() {
            if (this.dataTimeline && this.dataTimeline.sections) {
                for (const itemSection of this.dataTimeline.sections) {
                    if (itemSection.lines && itemSection.lines.length > 0) {
                        return true;
                    }
                }
                return false;
            }
            return this.punyaLirikAwal;
        },

        /**
         * Memeriksa apakah lagu memiliki setidaknya satu placement lengkap (position & start_beat)
         * yang membutuhkan pemuatan dan penjadwalan audio aba-aba chord.
         */
        get punyaPenempatanLengkap() {
            if (!this.dataTimeline || !this.dataTimeline.sections) return false;
            for (const itemSection of this.dataTimeline.sections) {
                if (itemSection.lines) {
                    for (const itemBaris of itemSection.lines) {
                        if (itemBaris.placements) {
                            for (const itemPenempatan of itemBaris.placements) {
                                if (itemPenempatan.position !== null && itemPenempatan.start_beat !== null) {
                                    return true;
                                }
                            }
                        }
                    }
                }
            }
            return false;
        },

        /**
         * Menentukan apakah player siap diputar:
         * - Selama masih memuat timeline atau menunggu polling aktif sebelum timeout, tombol Putar menunggu.
         * - Apabila audio chord gagal/timeout atau backing track gagal dimuat/didekode, tombol Putar
         *   TETAP aktif; hanya fitur audio chord dan/atau backing track yang dinonaktifkan,
         *   sementara metronom, sorotan chord, dan auto-scroll tetap dapat digunakan.
         */
        get siapDiputar() {
            if (this.sedangMemuat || this.sedangPramuat || this.pramuatGagal || !this.dataTimeline) {
                return false;
            }

            if (this.punyaPenempatanLengkap && !this.audioSiap && !this.batasPollingTercapai) {
                return false;
            }

            return this.sudahPramuat;
        },

        /**
         * Menentukan apakah tombol Play harus dinonaktifkan.
         */
        get tombolPutarNonaktif() {
            return this.sedangMemutar || this.sedangMemulai || !this.siapDiputar;
        },

        /**
         * Format tampilan offset aktif dengan satuan milidetik dan detik secara akurat.
         */
        get tampilanOffsetBacking() {
            const nilaiDetik = Number(this.offsetBackingTrack || 0);
            const nilaiMs = Math.round(nilaiDetik * 1000);
            const tandaOffset = nilaiMs > 0 ? '+' : (nilaiMs < 0 ? '-' : '');
            const nilaiMsAbsolut = Math.abs(nilaiMs);
            const nilaiDetikAbsolut = Math.abs(nilaiDetik).toFixed(3);
            if (nilaiMs === 0) {
                return '0 ms (0.000s)';
            }
            return `${tandaOffset}${nilaiMsAbsolut} ms (${tandaOffset}${nilaiDetikAbsolut}s)`;
        },

        /**
         * Memperbarui nilai offset playback secara reaktif dan menyinkronkannya ke MesinAudio.
         *
         * @param {number|string} offsetBaru
         */
        aturOffset(offsetBaru) {
            const offsetNumerik = Number(offsetBaru);
            if (Number.isNaN(offsetNumerik)) return;
            this.offsetBackingTrack = offsetNumerik;
            if (this.dataTimeline && this.dataTimeline.song) {
                this.dataTimeline.song.backing_track_offset = offsetNumerik;
            }
            if (this.mesinAudio) {
                this.mesinAudio.aturOffsetBackingTrack(offsetNumerik);
            }
        },

        /**
         * Memperbarui teks status LCD counter secara akurat sesuai keadaan aktual sistem.
         */
        perbaruiPesanStatus() {
            if (this.sedangMemutar) return;

            if (this.sedangMemuat) {
                this.pesanStatus = 'Memuat data lagu...';
                return;
            }

            if (!this.punyaLirik) {
                this.pesanStatus = 'Belum ada lirik';
                return;
            }

            if (this.pramuatGagal) {
                this.pesanStatus = 'Gagal menyiapkan data pemutaran lagu.';
                return;
            }

            if (!this.punyaPenempatanLengkap) {
                if (this.apakahBackingTrackGagal) {
                    this.pesanStatus = 'Siap diputar (musik pengiring gagal dimuat; aba-aba chord nonaktif)';
                    return;
                }
                this.pesanStatus = 'Lagu ini belum memiliki penempatan chord yang lengkap. Pemutaran aba-aba chord dinonaktifkan.';
                return;
            }

            if (!this.audioSiap && !this.batasPollingTercapai) {
                this.pesanStatus = `Menyiapkan audio chord (${this.jumlahChordMenunggu})...`;
                return;
            }

            if (this.sedangPramuat) {
                this.pesanStatus = `Mengunduh audio: ${this.progresPramuat.termuat}/${this.progresPramuat.total}`;
                return;
            }

            if (this.siapDiputar) {
                if ((this.batasPollingTercapai || this.apakahAudioChordTakTersedia) && this.apakahBackingTrackGagal) {
                    this.pesanStatus = 'Siap diputar (audio chord & musik pengiring nonaktif; metronom & gulir aktif)';
                    return;
                }
                if (this.batasPollingTercapai || this.apakahAudioChordTakTersedia) {
                    this.pesanStatus = 'Siap diputar (audio chord tidak tersedia; metronom & gulir aktif)';
                    return;
                }
                if (this.apakahBackingTrackGagal) {
                    this.pesanStatus = 'Siap diputar (musik pengiring gagal dimuat; metronom & gulir aktif)';
                    return;
                }
                this.pesanStatus = 'Siap diputar';
                return;
            }

            this.pesanStatus = 'Menunggu kesiapan player...';
        },

        /**
         * Mengambil data timeline lagu dari server via AJAX.
         * Menggunakan AbortController dan nomor urut request agar rapid transpose
         * tidak tertimpa oleh respons jaringan lama.
         */
        async ambilTimeline() {
            const idPermintaan = ++this.urutanPermintaanTimeline;

            if (this.pengendaliFetchTimeline) {
                this.pengendaliFetchTimeline.abort();
            }
            const pengendaliBatal = new AbortController();
            this.pengendaliFetchTimeline = pengendaliBatal;

            this.sedangMemuat = true;
            this.sudahPramuat = false;
            this.pramuatGagal = false;
            this.apakahAudioChordTakTersedia = false;
            this.apakahBackingTrackGagal = false;
            this.hentikanPolling();
            this.perbaruiPesanStatus();

            try {
                const responsHttp = await fetch(`/songs/${this.idLagu}/timeline?transpose=${this.transposeSaatIni}`, {
                    signal: pengendaliBatal.signal,
                });
                if (!responsHttp.ok) {
                    throw new Error(`Gagal memuat timeline (Status: ${responsHttp.status})`);
                }

                const dataRespons = await responsHttp.json();
                if (idPermintaan !== this.urutanPermintaanTimeline) {
                    return;
                }

                this.dataTimeline = dataRespons;
                this.tampilanKunciDasar = (dataRespons.song?.key && String(dataRespons.song.key).trim() !== '') ? dataRespons.song.key : '-';
                this.audioSiap = Boolean(dataRespons.audio_ready);
                this.jumlahChordMenunggu = Number(dataRespons.pending_chords || 0);
                this.pembilangBar = Number(dataRespons.song?.time_signature?.numerator || 4);
                this.penyebutBar = Number(dataRespons.song?.time_signature?.denominator || 4);
                this.punyaBackingTrack = Boolean(dataRespons.song?.backing_track);

                const offsetMentah = dataRespons.song?.backing_track_offset ?? dataRespons.song?.backing_track?.offset;
                this.offsetBackingTrack = offsetMentah !== null && offsetMentah !== undefined ? Number(offsetMentah) : 0.0;

                this.mesinAudio.aturDataSesi(dataRespons, this.bpmSesi);

                // Polling hanya jika lagu memiliki placement lengkap dan audio masih pending
                if (this.punyaPenempatanLengkap && !this.audioSiap) {
                    this.mulaiPollingAudio();
                } else {
                    // Tetap jalankan preload (untuk backing track bila ada, atau langsung siap metronom tanpa chord)
                    await this.pramuatAset();
                }
            } catch (galat) {
                if (galat && galat.name === 'AbortError') {
                    return;
                }
                console.error(galat);
                if (idPermintaan === this.urutanPermintaanTimeline) {
                    this.pesanStatus = 'Gagal memuat data lagu.';
                }
            } finally {
                if (idPermintaan === this.urutanPermintaanTimeline) {
                    this.pengendaliFetchTimeline = null;
                    this.sedangMemuat = false;
                    this.perbaruiPesanStatus();
                }
            }
        },

        /**
         * Memulai polling pemeriksaan kesiapan audio sesuai interval & batas timeout konfigurasi.
         */
        mulaiPollingAudio() {
            if (this.timerPolling) return;

            this.detikPolling = 0;
            this.batasPollingTercapai = false;
            this.pollingSedangBerjalan = false;
            this.perbaruiPesanStatus();

            const intervalDetik = Math.max(1, Number(this.intervalPollingDetik || 3));
            const batasDetik = Math.max(intervalDetik, Number(this.batasPollingDetik || 60));

            this.timerPolling = setInterval(async () => {
                this.detikPolling += intervalDetik;

                if (this.detikPolling >= batasDetik) {
                    this.hentikanPolling();
                    this.batasPollingTercapai = true;
                    this.apakahAudioChordTakTersedia = true;
                    // Tetap jalankan preload agar backing track (jika ada) tetap dimuat dan tombol Putar aktif untuk metronom & auto-scroll
                    await this.pramuatAset();
                    return;
                }

                if (this.pollingSedangBerjalan) {
                    return;
                }

                const transposePolling = this.transposeSaatIni;
                const urutanPolling = this.urutanPermintaanTimeline;
                this.pollingSedangBerjalan = true;

                try {
                    const responsHttp = await fetch(`/songs/${this.idLagu}/timeline?transpose=${transposePolling}`);
                    if (!responsHttp.ok) return;

                    const dataRespons = await responsHttp.json();
                    if (
                        !this.timerPolling
                        || transposePolling !== this.transposeSaatIni
                        || urutanPolling !== this.urutanPermintaanTimeline
                    ) {
                        return;
                    }

                    this.dataTimeline = dataRespons;
                    this.audioSiap = Boolean(dataRespons.audio_ready);
                    this.jumlahChordMenunggu = Number(dataRespons.pending_chords || 0);

                    if (this.audioSiap) {
                        this.hentikanPolling();
                        await this.pramuatAset();
                    } else {
                        this.perbaruiPesanStatus();
                    }
                } catch (galat) {
                    console.error('Error saat polling audio:', galat);
                } finally {
                    this.pollingSedangBerjalan = false;
                }
            }, intervalDetik * 1000);
        },

        /**
         * Menghentikan interval polling kesiapan audio.
         */
        hentikanPolling() {
            if (this.timerPolling) {
                clearInterval(this.timerPolling);
                this.timerPolling = null;
            }
            this.pollingSedangBerjalan = false;
        },

        /**
         * Mengunduh dan mendecode seluruh aset audio sebelum sesi diputar.
         */
        async pramuatAset() {
            if (!this.dataTimeline) {
                this.sudahPramuat = false;
                this.pramuatGagal = false;
                this.perbaruiPesanStatus();
                return;
            }

            this.sedangPramuat = true;
            this.sudahPramuat = false;
            this.pramuatGagal = false;
            this.perbaruiPesanStatus();

            try {
                const hasilPramuat = await this.mesinAudio.pramuatAsetTimeline(this.dataTimeline, (jumlahTermuat, totalAset) => {
                    this.progresPramuat.termuat = jumlahTermuat;
                    this.progresPramuat.total = totalAset;
                    this.progresPramuat.persen = totalAset > 0 ? Math.round((jumlahTermuat / totalAset) * 100) : 100;
                    this.pesanStatus = `Mengunduh audio: ${jumlahTermuat}/${totalAset}`;
                });

                if (hasilPramuat && hasilPramuat.berhasil && this.mesinAudio.bisaDiputar()) {
                    this.sudahPramuat = true;
                    this.pramuatGagal = false;
                    this.apakahBackingTrackGagal = Boolean(hasilPramuat.apakahBackingTrackGagal);
                    this.apakahAudioChordTakTersedia = Boolean(hasilPramuat.apakahAudioChordTakTersedia) || this.batasPollingTercapai;
                } else {
                    this.sudahPramuat = false;
                    this.pramuatGagal = true;
                }
            } catch (galat) {
                console.error('Gagal saat preload:', galat);
                this.sudahPramuat = false;
                this.pramuatGagal = true;
            } finally {
                this.sedangPramuat = false;
                this.perbaruiPesanStatus();
            }
        },

        /**
         * Memulai pemutaran audio sesi latihan.
         * Tombol Putar tetap aktif meski audio chord atau backing track tidak tersedia;
         * jalur audio yang gagal dinonaktifkan sementara metronom dan auto-scroll tetap berjalan.
         */
        async putar() {
            if (
                this.tombolPutarNonaktif ||
                !this.siapDiputar ||
                !this.sudahPramuat ||
                this.pramuatGagal
            ) {
                return;
            }

            if (this.punyaPenempatanLengkap && !this.audioSiap && !this.batasPollingTercapai) {
                return;
            }

            this.sedangMemulai = true;
            try {
                // Bangkitkan AudioContext secara sinkron tepat di dalam click user gesture
                this.mesinAudio.inisialisasiKonteks();
                this.mesinAudio.aturDataSesi(this.dataTimeline, this.bpmSesi);

                this.mesinAudio.aturBisuMetronom(this.apakahMetronomBisu);
                this.mesinAudio.aturBisuSuaraChord(this.apakahSuaraChordBisu || this.apakahAudioChordTakTersedia);

                const bpmBerbeda = (this.bpmSesi !== this.bpmLagu);
                const perluBisukanBacking = this.apakahBackingTrackBisu || this.apakahBackingTrackGagal || bpmBerbeda || !this.punyaBackingTrack;
                this.mesinAudio.aturBisuBackingTrack(perluBisukanBacking);

                this.petaStatusChord = {};
                const berhasilMulai = await this.mesinAudio.putar();
                if (!berhasilMulai) {
                    this.sedangMemutar = false;
                    this.perbaruiPesanStatus();
                }
            } finally {
                this.sedangMemulai = false;
            }
        },

        /**
         * Menghentikan pemutaran audio dan mereset visual chord sheet.
         */
        hentikan() {
            if (this.pengendaliGulir) {
                this.pengendaliGulir.hentikan();
            }
            if (this.mesinAudio) {
                this.mesinAudio.hentikan();
            }
            this.petaStatusChord = {};
            this.sedangMemutar = false;
            this.perbaruiPesanStatus();
        },

        /**
         * Mengubah tempo sesi latihan (BPM 40 - 240).
         * Hanya dapat diubah saat lagu berhenti.
         * Jika tempo sesi ≠ tempo lagu, backing track otomatis di-mute.
         *
         * @param {number|string} bpmBaru
         */
        aturBpm(bpmBaru) {
            if (this.sedangMemutar) return;

            const bpmTerbatas = Math.min(240, Math.max(40, parseInt(bpmBaru, 10) || this.bpmLagu));
            const sebelumnyaBerbeda = (this.bpmSesi !== this.bpmLagu);
            this.bpmSesi = bpmTerbatas;
            const sekarangBerbeda = (this.bpmSesi !== this.bpmLagu);

            if (sekarangBerbeda && !sebelumnyaBerbeda) {
                this.backingTrackBisuSebelumUbahTempo = this.apakahBackingTrackBisu;
                this.apakahBackingTrackBisu = true;
            } else if (!sekarangBerbeda && sebelumnyaBerbeda) {
                this.apakahBackingTrackBisu = this.backingTrackBisuSebelumUbahTempo;
            }

            if (this.mesinAudio && this.dataTimeline) {
                this.mesinAudio.aturDataSesi(this.dataTimeline, this.bpmSesi);
            }
        },

        geserBpm(selisihBpm) {
            this.aturBpm(this.bpmSesi + selisihBpm);
        },

        resetBpm() {
            this.aturBpm(this.bpmLagu);
        },

        /**
         * Mengubah transpose nada sesi latihan (-11 s/d +11 semitone).
         * Hanya dapat diubah saat lagu berhenti.
         *
         * @param {number|string} langkahSemitone
         */
        aturTranspose(langkahSemitone) {
            if (this.sedangMemutar) return;

            const transposeTerbatas = Math.min(11, Math.max(-11, parseInt(langkahSemitone, 10) || 0));
            if (transposeTerbatas === this.transposeSaatIni) return;

            this.transposeSaatIni = transposeTerbatas;
            this.ambilTimeline();
        },

        geserTranspose(selisihSemitone) {
            this.aturTranspose(this.transposeSaatIni + selisihSemitone);
        },

        resetTranspose() {
            this.aturTranspose(0);
        },

        /**
         * Mengatur status mute pada metronom.
         */
        ubahBisuMetronom() {
            this.apakahMetronomBisu = !this.apakahMetronomBisu;
            if (this.mesinAudio) {
                this.mesinAudio.aturBisuMetronom(this.apakahMetronomBisu);
            }
        },

        /**
         * Mengatur status mute pada suara aba-aba chord.
         */
        ubahBisuSuaraChord() {
            if (!this.punyaPenempatanLengkap || this.apakahAudioChordTakTersedia) return;
            this.apakahSuaraChordBisu = !this.apakahSuaraChordBisu;
            if (this.mesinAudio) {
                this.mesinAudio.aturBisuSuaraChord(this.apakahSuaraChordBisu);
            }
        },

        /**
         * Mengatur status mute pada musik pengiring (backing track).
         * Tidak dapat diaktifkan jika tempo sesi ≠ BPM lagu, tanpa backing track, atau gagal dimuat.
         */
        ubahBisuBackingTrack() {
            if (!this.punyaBackingTrack || this.apakahBackingTrackGagal || this.bpmSesi !== this.bpmLagu) return;
            this.apakahBackingTrackBisu = !this.apakahBackingTrackBisu;
            if (this.mesinAudio) {
                this.mesinAudio.aturBisuBackingTrack(this.apakahBackingTrackBisu);
            }
        },

        /**
         * Mengaktifkan/menonaktifkan Gulir Otomatis sebelum pemutaran dimulai.
         * Terkunci selama lagu sedang diputar dan disimpan ke localStorage.
         */
        ubahGulirOtomatis() {
            if (this.sedangMemutar) return;
            this.gulirOtomatisAktif = !this.gulirOtomatisAktif;
            simpanGulirOtomatis(this.gulirOtomatisAktif);
        },

        /**
         * Mengambil data placement lengkap untuk sebuah baris lirik.
         *
         * @param {number} idBaris
         * @returns {Array}
         */
        ambilPenempatanBaris(idBaris) {
            if (!this.dataTimeline || !this.dataTimeline.sections) return [];
            for (const itemSection of this.dataTimeline.sections) {
                if (itemSection.lines) {
                    for (const itemBaris of itemSection.lines) {
                        if (itemBaris.id === idBaris) {
                            return itemBaris.placements || [];
                        }
                    }
                }
            }
            return [];
        },

        /**
         * Membentuk unit berpasangan (chord + potongan lirik di bawahnya) untuk baris lirik tertentu.
         *
         * @param {number} idBaris
         * @returns {Array}
         */
        susunUnitBarisUntukId(idBaris) {
            if (!this.dataTimeline || !this.dataTimeline.sections) return [];
            for (const itemSection of this.dataTimeline.sections) {
                if (itemSection.lines) {
                    for (const itemBaris of itemSection.lines) {
                        if (itemBaris.id === idBaris) {
                            return this.susunUnitBaris(itemBaris);
                        }
                    }
                }
            }
            return [];
        },

        /**
         * Menentukan kelas CSS visual untuk lencana penempatan chord (3 status seragam lebar):
         * - Normal: lencana gelap subtle agar tidak menggeser teks berikutnya
         * - Aktif: sorotan biru aksen solid saat beat berlangsung
         * - Sudah Dimainkan: redup transparan setelah beat lewat
         *
         * @param {number} idPenempatan
         * @returns {string}
         */
        ambilKelasChord(idPenempatan) {
            const statusChord = this.petaStatusChord[idPenempatan] || 'normal';
            if (statusChord === 'active') {
                return 'bg-accent border border-accent text-accent-on font-mono text-body font-medium px-6 py-4 rounded-sm leading-none mb-4 shadow-md transition-colors';
            }
            if (statusChord === 'played') {
                return 'bg-transparent border border-transparent text-ink-tertiary opacity-60 font-mono text-body font-medium px-6 py-4 rounded-sm leading-none mb-4 transition-colors';
            }
            return 'bg-surface-2 border border-subtle text-accent font-mono text-body font-medium px-6 py-4 rounded-sm leading-none mb-4 cursor-default transition-colors';
        },

        /**
         * Menentukan kelas CSS visual untuk potongan lirik tepat di bawah chord.
         * Sesuai ketentuan: warna teks lirik tidak berubah warna saat pergantian chord dan selalu putih terang kontras.
         *
         * @param {number} idPenempatan
         * @returns {string}
         */
        ambilKelasPotonganLirik(idPenempatan) {
            return 'text-white';
        },

        /**
         * Memecah baris lirik menjadi unit kolom vertikal (chord di atas potongan liriknya)
         * berdasarkan indeks karakter `position`, sehingga setiap chord menempel tepat
         * di atas huruf target tanpa pernah terdorong melenceng ke kanan oleh panjang chord/padding.
         *
         * @param {Object} itemBaris
         * @returns {Array}
         */
        susunUnitBaris(itemBaris) {
            const isiLirik = itemBaris?.content ?? '';
            const daftarPenempatan = (itemBaris?.placements ?? []).filter(
                (itemPenempatan) => itemPenempatan && itemPenempatan.position !== null && itemPenempatan.position !== undefined
            );

            if (daftarPenempatan.length === 0) {
                return [];
            }

            const daftarTerurut = [...daftarPenempatan].sort((itemA, itemB) => Number(itemA.position) - Number(itemB.position));
            const daftarUnit = [];
            let posisiKursor = 0;

            for (let indeksUnit = 0; indeksUnit < daftarTerurut.length; indeksUnit++) {
                const itemPenempatan = daftarTerurut[indeksUnit];
                const posisiSaatIni = Math.max(posisiKursor, Number(itemPenempatan.position));
                const posisiBerikutnya = (indeksUnit + 1 < daftarTerurut.length)
                    ? Math.max(posisiSaatIni, Number(daftarTerurut[indeksUnit + 1].position))
                    : isiLirik.length;

                // Teks lirik sebelum placement pertama (tanpa badge chord)
                if (posisiSaatIni > posisiKursor) {
                    const akhirCelah = Math.min(posisiSaatIni, isiLirik.length);
                    let teksAwal = isiLirik.slice(posisiKursor, akhirCelah);
                    if (posisiSaatIni > isiLirik.length) {
                        teksAwal += ' '.repeat(posisiSaatIni - Math.max(posisiKursor, isiLirik.length));
                    }
                    daftarUnit.push({
                        kunci: `lead-${itemBaris.id}-${posisiKursor}`,
                        penempatan: null,
                        teks: teksAwal.length > 0 ? teksAwal : '\u00A0',
                    });
                    posisiKursor = posisiSaatIni;
                }

                // Potongan lirik milik chord ini sampai tepat sebelum chord berikutnya
                const awalPotongan = Math.min(posisiSaatIni, isiLirik.length);
                const akhirPotongan = Math.min(posisiBerikutnya, isiLirik.length);
                let potonganLirik = isiLirik.slice(awalPotongan, akhirPotongan);

                if (posisiBerikutnya > Math.max(posisiSaatIni, isiLirik.length)) {
                    potonganLirik += ' '.repeat(posisiBerikutnya - Math.max(posisiSaatIni, isiLirik.length));
                }

                if (potonganLirik.length === 0) {
                    potonganLirik = '\u00A0';
                }

                daftarUnit.push({
                    kunci: `p-${itemPenempatan.id}`,
                    penempatan: itemPenempatan,
                    teks: potonganLirik,
                });

                posisiKursor = posisiBerikutnya;
            }

            return daftarUnit;
        },
    };
}
