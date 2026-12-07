<x-app-layout>
    @php
        $offsetAwalDetik = $lagu->backing_track_offset !== null ? (float) $lagu->backing_track_offset : 0.0;
        $offsetAwalMs = (int) round($offsetAwalDetik * 1000);
        if ($offsetAwalMs === 0) {
            $teksOffsetAwal = '0 ms (0.000s)';
        } else {
            $tandaOffset = $offsetAwalMs > 0 ? '+' : '-';
            $teksOffsetAwal = $tandaOffset . abs($offsetAwalMs) . ' ms (' . $tandaOffset . number_format(abs($offsetAwalDetik), 3, '.', '') . 's)';
        }
        $marginAbaAbaMs = (int) config('chordcue.cue_margin_ms', 1000);
        $ambangSunyiSuaraDb = (float) config('chordcue.speech_silence_threshold_db', -40.0);
        $potongAbaAbaChordMs = (int) config('chordcue.chord_cue_trim_ms', 0);
        $intervalPollingDetik = max(1, (int) config('chordcue.player_poll_interval_seconds', 3));
        $batasPollingDetik = max(1, (int) config('chordcue.player_poll_timeout_seconds', 60));
        $tampilanArtis = ($lagu->artist && trim((string) $lagu->artist->name) !== '')
            ? $lagu->artist->name
            : '-';
        $tampilanKunciDasar = ($lagu->default_key !== null && trim((string) $lagu->default_key) !== '')
            ? $lagu->default_key
            : '-';
    @endphp

    <div
        x-data="playerChordSheet({
            songId: {{ $lagu->id }},
            songBpm: {{ $lagu->bpm ?? 80 }},
            cueMarginMs: {{ $marginAbaAbaMs }},
            speechSilenceThresholdDb: {{ $ambangSunyiSuaraDb }},
            chordCueTrimMs: {{ $potongAbaAbaChordMs }},
            pollIntervalSeconds: {{ $intervalPollingDetik }},
            pollTimeoutSeconds: {{ $batasPollingDetik }},
            initialKey: @js($tampilanKunciDasar),
            hasInitialBackingTrack: {{ $lagu->backing_track_path ? 'true' : 'false' }},
            initialBackingOffset: {{ $offsetAwalDetik }},
            initialTimeSigNum: {{ $lagu->time_signature_numerator ?? 4 }},
            initialTimeSigDen: {{ $lagu->time_signature_denominator ?? 4 }},
            hasInitialLyrics: {{ $lagu->sections->filter(fn($sectionCek) => $sectionCek->lines->isNotEmpty())->isNotEmpty() ? 'true' : 'false' }}
        })"
        @backing-track-offset-updated.window="aturOffset($event.detail.offset)"
        class="max-w-content mx-auto w-full px-16 sm:px-24 py-24 sm:py-32 pb-[88px]"
    >
        <!-- Navigasi Kembali & Header Metadata Lagu (Rack-Mount Panel) -->
        <div class="mb-20">
            <div class="flex items-center justify-between mb-12">
                <a
                    href="{{ route('home') }}"
                    class="inline-flex items-center gap-6 text-caption text-ink-secondary hover:text-accent font-medium transition-colors"
                >
                    <x-icon name="arrow-left" class="w-icon-control h-icon-control" />
                    <span>Kembali ke Katalog Lagu</span>
                </a>

                @can('update', $lagu)
                    <div class="flex items-center gap-8">
                        <a
                            href="{{ route('songs.editor.simple', $lagu) }}"
                            class="h-[32px] px-14 rounded-sm bg-surface-2 hover:bg-surface-3 border border-subtle text-ink text-caption font-medium inline-flex items-center gap-6 transition-colors"
                        >
                            <x-icon name="pencil" class="w-icon-chip h-icon-chip text-ink-secondary" />
                            <span>Edit Lagu</span>
                        </a>
                    </div>
                @endcan
            </div>
        </div>

        <!-- Bilah Kontrol Tape Deck Sticky (Transport, LCD Counter + LED Beat Strip, Tempo, Transpose, Mute, Gulir Otomatis) -->
        <div x-ref="dekTape" class="sticky top-[72px] z-sticky bg-surface-1 border border-subtle rounded-lg p-16 sm:p-20 mb-24 space-y-16 shadow-lg">
            <!-- Baris 1: Tombol Putar/Berhenti & Layar LCD Counter -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-12 w-full min-w-0">
                <!-- Transport Buttons -->
                <div class="flex items-center gap-10 shrink-0">
                    <!-- Tombol Putar -->
                    <button
                        type="button"
                        disabled
                        @click="if (!tombolPutarNonaktif) putar()"
                        :disabled="tombolPutarNonaktif"
                        class="h-[40px] px-24 rounded-sm bg-accent hover:bg-accent-hover text-accent-on font-medium text-nav-title inline-flex items-center gap-8 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                        :class="tombolPutarNonaktif ? 'cursor-not-allowed' : 'cursor-pointer'"
                        :title="!punyaPenempatanLengkap ? 'Putar metronom dan lirik (tanpa aba-aba chord)' : 'Putar sesi latihan'"
                    >
                        <x-icon name="play" class="w-icon-control h-icon-control fill-current shrink-0" />
                        <span>Putar</span>
                    </button>

                    <!-- Tombol Berhenti -->
                    <button
                        type="button"
                        disabled
                        @click="hentikan()"
                        :disabled="!sedangMemutar"
                        class="h-[40px] px-20 rounded-sm bg-surface-2 hover:bg-surface-3 border border-subtle text-ink font-medium text-nav-title inline-flex items-center gap-8 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                        :class="!sedangMemutar ? 'cursor-not-allowed' : 'cursor-pointer'"
                    >
                        <x-icon name="player-stop" class="w-icon-control h-icon-control fill-current shrink-0" />
                        <span>Berhenti</span>
                    </button>
                </div>

                <!-- Tampilan Layar LCD Tape Counter (Pesan Status Utama + Meter Birama/Beat + LED) -->
                <div class="flex-1 min-w-0 min-h-[40px] bg-surface-2 border border-subtle rounded-sm px-16 py-8 flex items-center justify-between gap-12 font-mono text-body">
                    <div class="flex items-center gap-8 min-w-0">
                        <span
                            class="w-[8px] h-[8px] rounded-full shrink-0"
                            :class="sedangMemutar ? 'bg-success animate-pulse' : (siapDiputar ? (!punyaPenempatanLengkap ? 'bg-warning' : 'bg-success') : 'bg-ink-tertiary')"
                        ></span>
                        <span class="text-ink font-medium truncate" :title="pesanStatus" x-text="pesanStatus">Memuat data lagu...</span>
                    </div>

                    <!-- Indikator Bar/Beat & Strip LED Ketukan Birama -->
                    <div class="flex items-center gap-10 shrink-0">
                        <div class="hidden sm:flex items-center gap-6 text-caption text-ink-secondary border-r border-subtle pr-10">
                            <span>Birama <strong class="text-ink font-medium" x-text="sedangMemutar ? (sedangCountIn ? '00' : String(barSaatIni).padStart(2, '0')) : '--'">--</strong></span>
                            <span>Beat <strong class="text-accent font-medium" x-text="sedangMemutar ? beatSaatIni : '-'">-</strong></span>
                        </div>

                        <div class="flex items-center gap-4">
                            <template x-for="nomorBeat in pembilangBar" :key="nomorBeat">
                                <span
                                    class="w-[20px] h-[24px] rounded-sm border text-caption font-mono font-medium inline-flex items-center justify-center transition-colors"
                                    :class="sedangMemutar && beatSaatIni === nomorBeat ? (nomorBeat === 1 ? 'bg-accent border-accent text-accent-on' : 'bg-accent-soft-bg border-accent text-accent-soft-text') : 'bg-surface-3 border-subtle text-ink-tertiary'"
                                    x-text="nomorBeat"
                                ></span>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="bg-surface-1 border border-subtle rounded-lg p-16 sm:p-20 mb-24 space-y-16">
            <!-- Baris 2: Pengaturan Tempo Sesi, Transpose Sesi, dan Tombol Mute -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-16">
                <!-- Kontrol Tempo Sesi (BPM 40 - 240) -->
                <div class="lg:col-span-6 space-y-6">
                    <div class="flex items-center justify-between text-caption">
                        <label for="player-session-bpm-range" class="font-medium text-ink-secondary">Tempo Sesi (BPM)</label>
                        <span class="font-mono text-ink-tertiary">40 - 240 · Bawaan: {{ $lagu->bpm ?? 80 }} BPM</span>
                    </div>

                    <div class="flex items-center gap-8">
                        <!-- Nudge BPM Buttons -->
                        <div class="flex items-center gap-4 shrink-0">
                            <button
                                type="button"
                                @click="geserBpm(-5)"
                                :disabled="sedangMemutar || bpmSesi <= 40"
                                class="h-[32px] px-8 rounded-sm bg-surface-2 hover:bg-surface-3 border border-subtle text-ink font-mono text-caption font-medium transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                                title="-5 BPM"
                            >
                                -5
                            </button>
                            <button
                                type="button"
                                @click="geserBpm(-1)"
                                :disabled="sedangMemutar || bpmSesi <= 40"
                                class="h-[32px] px-8 rounded-sm bg-surface-2 hover:bg-surface-3 border border-subtle text-ink font-mono text-caption font-medium transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                                title="-1 BPM"
                            >
                                -1
                            </button>
                        </div>

                        <!-- Slider BPM (DESIGN_SYSTEM 6.17: <progress> memakai rentang 0..200 agar sejajar presisi dengan range 40..240) -->
                        <div class="ui-slider flex-1 min-w-0">
                            <progress
                                class="ui-progress"
                                max="200"
                                value="{{ max(0, ($lagu->bpm ?? 80) - 40) }}"
                                :value="Math.max(0, bpmSesi - 40)"
                            ></progress>
                            <input
                                id="player-session-bpm-range"
                                name="session_bpm_range"
                                type="range"
                                min="40"
                                max="240"
                                value="{{ $lagu->bpm ?? 80 }}"
                                x-model.number="bpmSesi"
                                @input="aturBpm($event.target.value)"
                                :disabled="sedangMemutar"
                                aria-label="Tempo Sesi BPM"
                                class="disabled:opacity-40 disabled:cursor-not-allowed"
                            >
                        </div>

                        <!-- Nilai BPM & Nudge Up -->
                        <div class="flex items-center gap-4 shrink-0">
                            <button
                                type="button"
                                @click="geserBpm(1)"
                                :disabled="sedangMemutar || bpmSesi >= 240"
                                class="h-[32px] px-8 rounded-sm bg-surface-2 hover:bg-surface-3 border border-subtle text-ink font-mono text-caption font-medium transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                                title="+1 BPM"
                            >
                                +1
                            </button>
                            <button
                                type="button"
                                @click="geserBpm(5)"
                                :disabled="sedangMemutar || bpmSesi >= 240"
                                class="h-[32px] px-8 rounded-sm bg-surface-2 hover:bg-surface-3 border border-subtle text-ink font-mono text-caption font-medium transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                                title="+5 BPM"
                            >
                                +5
                            </button>

                            <input
                                id="player-session-bpm-input"
                                name="session_bpm"
                                type="number"
                                min="40"
                                max="240"
                                x-model.number="bpmSesi"
                                @change="aturBpm($event.target.value)"
                                :disabled="sedangMemutar"
                                aria-label="Input Numerik Tempo Sesi BPM"
                                class="w-[58px] h-[32px] px-6 rounded-sm bg-surface-2 border border-subtle text-ink font-mono text-caption text-center focus:border-accent focus:outline-none disabled:opacity-40 disabled:cursor-not-allowed"
                            >

                            <!-- Reset BPM -->
                            <button
                                type="button"
                                @click="resetBpm()"
                                :disabled="sedangMemutar || bpmSesi === bpmLagu"
                                class="h-[32px] px-8 rounded-sm bg-surface-2 hover:bg-surface-3 border border-subtle text-ink-secondary hover:text-ink text-caption font-medium transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                                title="Kembali ke BPM lagu asli"
                            >
                                <x-icon name="refresh" class="w-icon-chip h-icon-chip" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Kontrol Transpose Sesi (-11 s/d +11) -->
                <div class="lg:col-span-3 space-y-6">
                    <div class="flex items-center justify-between text-caption">
                        <span class="font-medium text-ink-secondary">Transpose Sesi</span>
                        <span class="font-mono text-ink-tertiary">-11 s/d +11</span>
                    </div>

                    <div class="flex items-center gap-6">
                        <button
                            type="button"
                            @click="geserTranspose(-1)"
                            :disabled="sedangMemutar || transposeSaatIni <= -11"
                            class="h-[32px] px-10 rounded-sm bg-surface-2 hover:bg-surface-3 border border-subtle text-ink font-mono text-caption font-medium transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                            title="Turunkan 1 semitone"
                        >
                            -1
                        </button>

                        <div class="flex-1 h-[32px] bg-surface-2 border border-subtle rounded-sm px-10 flex items-center justify-center font-mono text-caption font-medium text-accent">
                            <span x-text="(transposeSaatIni > 0 ? '+' : '') + transposeSaatIni + ' semitone'">0 semitone</span>
                        </div>

                        <button
                            type="button"
                            @click="geserTranspose(1)"
                            :disabled="sedangMemutar || transposeSaatIni >= 11"
                            class="h-[32px] px-10 rounded-sm bg-surface-2 hover:bg-surface-3 border border-subtle text-ink font-mono text-caption font-medium transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                            title="Naikkan 1 semitone"
                        >
                            +1
                        </button>

                        <button
                            type="button"
                            @click="resetTranspose()"
                            :disabled="sedangMemutar || transposeSaatIni === 0"
                            class="h-[32px] px-8 rounded-sm bg-surface-2 hover:bg-surface-3 border border-subtle text-ink-secondary hover:text-ink text-caption font-medium transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                            title="Reset Transpose (0)"
                        >
                            <x-icon name="refresh" class="w-icon-chip h-icon-chip" />
                        </button>
                    </div>
                </div>

            </div>
            
            <!-- Baris 3: Kontrol Mute Toggles & Gulir Otomatis -->
            <div class="lg:col-span-3 space-y-6 pt-16 border-t border-subtle">
                <span class="block text-caption font-medium text-ink-secondary">Jalur Audio &amp; Gulir</span>

                <div class="flex items-center gap-8 flex-wrap">
                    <!-- Mute Metronom -->
                    <button
                        type="button"
                        @click="ubahBisuMetronom()"
                        class="h-[32px] px-12 rounded-sm border text-caption font-medium inline-flex items-center gap-6 transition-colors cursor-pointer"
                        :class="apakahMetronomBisu ? 'bg-surface-2/60 border-subtle text-ink-tertiary line-through' : 'bg-surface-2 hover:bg-surface-3 border-accent/40 text-accent'"
                    >
                        <x-icon name="metronome" class="w-icon-chip h-icon-chip shrink-0" />
                        <span>Metronom</span>
                    </button>

                    <!-- Mute Suara Chord (TTS) - Hanya aktif jika lagu memiliki chord dan audio tersedia -->
                    <button
                        type="button"
                        @click="ubahBisuSuaraChord()"
                        :disabled="!punyaPenempatanLengkap || apakahAudioChordTakTersedia"
                        class="h-[32px] px-12 rounded-sm border text-caption font-medium inline-flex items-center gap-6 transition-colors"
                        :class="(!punyaPenempatanLengkap || apakahAudioChordTakTersedia) ? 'bg-surface-2/60 border-subtle text-ink-tertiary opacity-40 cursor-not-allowed line-through' : (apakahSuaraChordBisu ? 'bg-surface-2/60 border-subtle text-ink-tertiary line-through cursor-pointer' : 'bg-surface-2 hover:bg-surface-3 border-accent/40 text-accent cursor-pointer')"
                        :title="!punyaPenempatanLengkap ? 'Lagu tidak memiliki chord' : (apakahAudioChordTakTersedia ? 'Audio chord tidak tersedia; metronom dan gulir otomatis tetap aktif' : (apakahSuaraChordBisu ? 'Nyalakan Suara Chord' : 'Mute Suara Chord'))"
                    >
                        <x-icon name="volume" class="w-icon-chip h-icon-chip shrink-0" />
                        <span>Suara Chord</span>
                    </button>

                    <!-- Mute Backing Track -->
                    <button
                        type="button"
                        @click="ubahBisuBackingTrack()"
                        :disabled="!punyaBackingTrack || apakahBackingTrackGagal || bpmSesi !== bpmLagu"
                        class="h-[32px] px-12 rounded-sm border text-caption font-medium inline-flex items-center gap-6 transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                        :class="(!punyaBackingTrack || apakahBackingTrackGagal || bpmSesi !== bpmLagu || apakahBackingTrackBisu) ? 'bg-surface-2/60 border-subtle text-ink-tertiary line-through' : 'bg-surface-2 hover:bg-surface-3 border-accent/40 text-accent cursor-pointer'"
                        :title="apakahBackingTrackGagal ? 'Musik pengiring gagal dimuat; metronom dan gulir otomatis tetap aktif' : (bpmSesi !== bpmLagu ? 'Backing track dinonaktifkan otomatis karena BPM sesi berbeda dari BPM lagu' : (!punyaBackingTrack ? 'Lagu tidak memiliki backing track' : 'Mute/Unmute Musik Pengiring'))"
                    >
                        <x-icon name="disc" class="w-icon-chip h-icon-chip shrink-0" />
                        <span>Musik Pengiring</span>
                    </button>

                    <!-- Toggle Gulir Otomatis (Diatur sebelum Putar, terkunci saat diputar) -->
                    <button
                        type="button"
                        @click="ubahGulirOtomatis()"
                        :disabled="sedangMemutar"
                        :aria-pressed="gulirOtomatisAktif ? 'true' : 'false'"
                        class="h-[32px] px-12 rounded-sm border text-caption font-medium inline-flex items-center gap-6 transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                        :class="gulirOtomatisAktif ? 'bg-surface-2 hover:bg-surface-3 border-accent/40 text-accent cursor-pointer' : 'bg-surface-2/60 border-subtle text-ink-tertiary cursor-pointer'"
                        :title="sedangMemutar ? 'Hentikan pemutaran terlebih dahulu untuk mengubah gulir otomatis' : (gulirOtomatisAktif ? 'Matikan gulir otomatis' : 'Aktifkan gulir otomatis')"
                    >
                        <x-icon name="chevron-down" class="w-icon-chip h-icon-chip shrink-0" />
                        <span>Gulir Otomatis</span>
                    </button>
                </div>

                <template x-if="bpmSesi !== bpmLagu && punyaBackingTrack">
                    <p class="text-caption text-ink-tertiary">
                        Musik pengiring dinonaktifkan otomatis karena tempo sesi (<span class="font-mono text-ink" x-text="bpmSesi"></span> BPM) berbeda dari BPM asli lagu.
                    </p>
                </template>
            </div>
        </div>


        <div class="bg-surface-1 border border-subtle rounded-lg p-20 sm:p-24 space-y-16 mb-24">
            <!-- Judul & Artis -->
            <div>
                <div class="flex items-center gap-8 flex-wrap">
                    <h1 class="text-display font-medium text-ink">
                        {{ $lagu->title }}
                    </h1>
                    <span class="rounded-full px-10 py-4 text-caption font-medium border {{ $lagu->visibility === 'public' ? 'border-accent/40 bg-accent-soft-bg text-accent-soft-text' : 'border-subtle bg-surface-2 text-ink-tertiary' }}">
                        {{ $lagu->visibility === 'public' ? 'Publik' : 'Privat' }}
                    </span>
                </div>
                <p class="text-body text-ink-secondary font-medium mt-4">
                    {{ $tampilanArtis }}
                </p>
            </div>

            <!-- Indikator Metrik Musik & Offset Aktif (Hardware Display Rack) -->
            <div class="pt-12 border-t border-subtle flex flex-wrap items-center gap-8">
                <!-- Nada Dasar -->
                <div class="bg-surface-2 border border-subtle rounded-sm px-12 py-6 text-caption flex items-center gap-6">
                    <span class="text-ink-tertiary font-medium">Nada:</span>
                    <span class="font-mono font-medium text-ink text-body" x-text="tampilanKunciDasar">{{ $tampilanKunciDasar }}</span>
                </div>

                <!-- BPM Lagu Asli -->
                <div class="bg-surface-2 border border-subtle rounded-sm px-12 py-6 text-caption flex items-center gap-6">
                    <x-icon name="metronome" class="w-icon-chip h-icon-chip text-ink-secondary shrink-0" />
                    <span class="font-mono font-medium text-ink">{{ $lagu->bpm ?? 80 }} <span class="text-ink-tertiary">BPM</span></span>
                </div>

                <!-- Birama -->
                <div class="bg-surface-2 border border-subtle rounded-sm px-12 py-6 text-caption flex items-center gap-6">
                    <span class="text-ink-tertiary font-medium">Birama:</span>
                    <span class="font-mono font-medium text-ink">{{ $lagu->time_signature_numerator ?? 4 }}/{{ $lagu->time_signature_denominator ?? 4 }}</span>
                </div>

                <!-- Informasi Offset Backing Track (Selalu Tampil dalam ms & dtk) -->
                <div class="bg-surface-2 border border-subtle rounded-sm px-12 py-6 text-caption flex items-center gap-6">
                    <x-icon name="disc" class="w-icon-chip h-icon-chip text-accent shrink-0" />
                    <span class="text-ink-secondary">Offset Backing Track:</span>
                    <span class="font-mono font-medium text-ink" x-text="tampilanOffsetBacking">{{ $teksOffsetAwal }}</span>
                    @if (!$lagu->backing_track_path)
                        <span class="text-ink-tertiary">(Tanpa Audio)</span>
                    @endif
                </div>

                <!-- Informasi Offset Aba-aba (Cue Margin Config) -->
                <div class="bg-surface-2 border border-subtle rounded-sm px-12 py-6 text-caption flex items-center gap-6">
                    <span class="text-ink-secondary">Offset Aba-aba:</span>
                    <span class="font-mono font-medium text-ink" x-text="marginAbaAbaMs + ' ms'">{{ $marginAbaAbaMs }} ms</span>
                </div>

                <!-- Status Kesiapan Audio (Hanya ditampilkan jika lagu memiliki penempatan chord) -->
                <template x-if="punyaPenempatanLengkap">
                    <div>
                        <template x-if="audioSiap && sudahPramuat && !apakahAudioChordTakTersedia && !pramuatGagal">
                            <div class="bg-surface-2 border border-subtle rounded-sm px-12 py-6 text-caption text-success font-medium inline-flex items-center gap-6">
                                <x-icon name="check" class="w-icon-chip h-icon-chip text-success shrink-0" />
                                <span>Audio Siap</span>
                            </div>
                        </template>

                        <template x-if="sedangPramuat">
                            <div class="bg-surface-2 border border-subtle rounded-sm px-12 py-6 text-caption text-accent font-medium inline-flex items-center gap-6">
                                <span class="w-[8px] h-[8px] rounded-full bg-accent animate-ping shrink-0"></span>
                                <span>Mengunduh Audio (<span x-text="progresPramuat.persen"></span>%)...</span>
                            </div>
                        </template>

                        <template x-if="!audioSiap && !batasPollingTercapai">
                            <div class="bg-surface-2 border border-subtle rounded-sm px-12 py-6 text-caption text-ink-secondary font-medium inline-flex items-center gap-6">
                                <span class="w-[8px] h-[8px] rounded-full bg-accent animate-ping shrink-0"></span>
                                <span>Menyiapkan Audio... (<span x-text="jumlahChordMenunggu"></span>)</span>
                            </div>
                        </template>

                        <template x-if="batasPollingTercapai || apakahAudioChordTakTersedia">
                            <div class="bg-warning-tint border border-warning/30 rounded-sm px-12 py-6 text-caption text-warning font-medium inline-flex items-center gap-6">
                                <x-icon name="alert-circle" class="w-icon-chip h-icon-chip text-warning shrink-0" />
                                <span>Audio Chord Nonaktif</span>
                            </div>
                        </template>
                    </div>
                </template>

                <!-- Status Musik Pengiring Gagal Dimuat -->
                <template x-if="apakahBackingTrackGagal">
                    <div class="bg-warning-tint border border-warning/30 rounded-sm px-12 py-6 text-caption text-warning font-medium inline-flex items-center gap-6">
                        <x-icon name="alert-circle" class="w-icon-chip h-icon-chip text-warning shrink-0" />
                        <span>Musik Pengiring Nonaktif</span>
                    </div>
                </template>
            </div>
        </div>

        <!-- Area Chord Sheet Interaktif & Lirik Lagu -->
        <div x-ref="lembarChord" class="bg-surface-1 border border-subtle rounded-lg p-24 sm:p-32">
            @php
                $punyaSectionBerlirik = $lagu->sections->filter(fn($sectionCek) => $sectionCek->lines->isNotEmpty())->isNotEmpty();
            @endphp

            @if ($punyaSectionBerlirik)
                <!-- Render Seluruh Section & Baris Lirik (TETAP TAMPIL UTUH MESKI TANPA CHORD) -->
                <div class="space-y-32">
                    @foreach ($lagu->sections as $itemSection)
                        @if ($itemSection->lines->isNotEmpty())
                            <div class="space-y-16">
                                <!-- Label Section dengan Garis Pemisah -->
                                <div class="flex items-center gap-12">
                                    <span class="text-caption font-mono font-medium tracking-wider text-accent-soft-text bg-accent-soft-bg border border-accent/20 px-10 py-4 rounded-sm uppercase shrink-0">
                                        {{ $itemSection->name }}
                                    </span>
                                    <div class="flex-1 h-[1px] bg-subtle"></div>
                                </div>

                                <!-- Baris-baris Lirik & Chord (Setiap chord terikat vertikal langsung di atas huruf lirik target) -->
                                <div class="space-y-20">
                                    @foreach ($itemSection->lines as $itemBaris)
                                        <div>
                                            <!-- Baris Dengan Penempatan Chord -->
                                            <template x-if="ambilPenempatanBaris({{ $itemBaris->id }}).length > 0">
                                                <div class="flex flex-wrap items-end gap-y-16">
                                                    <template x-for="unitLirik in susunUnitBarisUntukId({{ $itemBaris->id }})" :key="unitLirik.kunci">
                                                        <div class="inline-flex flex-col items-start max-w-full">
                                                            <template x-if="unitLirik.penempatan !== null">
                                                                <span
                                                                    :id="'placement-' + unitLirik.penempatan.id"
                                                                    :class="ambilKelasChord(unitLirik.penempatan.id)"
                                                                    x-text="unitLirik.penempatan.chord.name"
                                                                ></span>
                                                            </template>
                                                            <template x-if="unitLirik.penempatan === null">
                                                                <span
                                                                    class="font-mono text-body font-medium px-6 py-4 border border-transparent rounded-sm leading-none mb-4 select-none opacity-0"
                                                                    aria-hidden="true"
                                                                >&nbsp;</span>
                                                            </template>
                                                            <span
                                                                class="font-mono text-title text-white whitespace-pre-wrap select-text leading-base transition-colors"
                                                                :class="unitLirik.penempatan ? ambilKelasPotonganLirik(unitLirik.penempatan.id) : 'text-white'"
                                                                x-text="unitLirik.teks"
                                                            ></span>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>

                                            <!-- Baris Lirik Polos Tanpa Chord (Tetap tampil utuh & terang) -->
                                            <template x-if="ambilPenempatanBaris({{ $itemBaris->id }}).length === 0">
                                                <div class="font-mono text-title text-white whitespace-pre-wrap select-text leading-base">{{ $itemBaris->content }}</div>
                                            </template>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            @else
                <!-- Empty State HANYA jika lagu belum memiliki lirik sama sekali -->
                <div class="text-center py-32 px-16 max-w-[460px] mx-auto">
                    <x-icon name="music-off" class="w-icon-nav h-icon-nav text-ink-tertiary mx-auto mb-12" />
                    <h3 class="text-heading font-medium text-ink">Belum Ada Lirik</h3>
                    <p class="text-body text-ink-secondary mt-4 leading-base">
                        Lagu ini belum memiliki section atau baris lirik. Silakan tambahkan lirik pada editor lagu.
                    </p>

                    @can('update', $lagu)
                        <div class="mt-20">
                            <a
                                href="{{ route('songs.editor.simple', $lagu) }}"
                                class="h-[40px] px-20 rounded-sm bg-accent hover:bg-accent-hover text-accent-on text-nav-title font-medium inline-flex items-center gap-6 transition-colors"
                            >
                                <x-icon name="pencil" class="w-icon-control h-icon-control" />
                                <span>Buka Editor Lagu</span>
                            </a>
                        </div>
                    @endcan
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
