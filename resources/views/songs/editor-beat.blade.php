<x-app-layout>
    <div
        x-data="editorBeat(@js($dataEditor))"
        class="max-w-content mx-auto w-full px-16 py-12 pb-[64px] space-y-12"
    >
        @include('songs.partials.editor-top-panel', [
            'modeEditor'     => 'beat',
            'lagu'           => $lagu,
            'daftarArtis'    => $daftarArtis,
            'daftarKategori' => $daftarKategori,
        ])

        <!-- Tata Letak Utama Beat Editor: Kiri = Section + Baris + Grid Birama Berlapis (§7.2), Kanan = Pustaka Chord + Belum Digunakan -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-20 items-start">
            <!-- KOLOM KIRI (8 cols): Daftar Section & Grid Birama Per Baris -->
            <div class="lg:col-span-8 space-y-16">
                <template x-if="daftarSection.length === 0">
                    <div class="bg-surface-1 border border-subtle rounded-lg p-32 text-center space-y-12">
                        <x-icon name="music" class="w-icon-nav h-icon-nav text-ink-tertiary mx-auto" />
                        <h3 class="text-title font-medium text-ink">Belum Ada Section atau Lirik</h3>
                        <p class="text-caption text-ink-secondary max-w-[420px] mx-auto">
                            Tambahkan section dan baris lirik di Simple Editor terlebih dahulu sebelum mengatur ketukan beat.
                        </p>
                        <div class="pt-4">
                            <a
                                href="{{ route('songs.editor.simple', $lagu) }}"
                                class="h-[36px] px-16 rounded-sm bg-accent hover:bg-accent-hover text-accent-on text-caption font-medium inline-flex items-center gap-6 transition-colors"
                            >
                                <x-icon name="pencil" class="w-icon-chip h-icon-chip" />
                                <span>Buka Simple Editor</span>
                            </a>
                        </div>
                    </div>
                </template>

                <template x-for="itemSection in daftarSection" :key="itemSection.id">
                    <div class="bg-surface-1 border border-subtle rounded-lg p-16 sm:p-20 space-y-14">
                        <!-- Header Section -->
                        <div class="flex items-center justify-between gap-8 pb-10 border-b border-subtle">
                            <span
                                class="font-mono text-caption uppercase tracking-wider px-10 py-4 rounded-sm bg-surface-2 border border-subtle text-accent font-medium"
                                x-text="itemSection.name"
                            ></span>

                            <span
                                class="font-mono text-caption text-ink-tertiary"
                                x-text="(itemSection.lines ? itemSection.lines.length : 0) + ' baris'"
                            ></span>
                        </div>

                        <!-- Daftar Baris Lirik + Grid Birama Berlapis -->
                        <div class="space-y-14">
                            <template x-if="!itemSection.lines || itemSection.lines.length === 0">
                                <p class="text-caption text-ink-tertiary italic py-6">
                                    Belum ada baris lirik pada section ini. Tambahkan baris di Simple Editor.
                                </p>
                            </template>

                            <template x-for="itemBaris in itemSection.lines" :key="itemBaris.id">
                                <div class="p-12 rounded-md bg-surface-2/40 border border-subtle space-y-10">
                                    <!-- Baris Lirik -->
                                    <p class="font-mono text-body text-ink leading-base" x-text="itemBaris.content"></p>

                                    <!-- Grid Birama (§7.2): Bar 1..N + Trailing Bar Kosong -->
                                    <div class="flex flex-wrap gap-8 items-stretch">
                                        <template
                                            x-for="itemBar in ambilGridBaris(itemBaris.id).daftarBar"
                                            :key="itemBaris.id + '-bar-' + itemBar.barGlobal"
                                        >
                                            <div
                                                class="rounded-md border p-8 space-y-6 transition-colors"
                                                :class="itemBar.apakahBarKosongAkhir ? 'bg-surface-2/30 border-subtle/60 border-dashed' : 'bg-surface-2/80 border-subtle'"
                                            >
                                                <!-- Header BAR -->
                                                <div class="flex items-center justify-between gap-8 px-4">
                                                    <span
                                                        class="font-mono text-caption font-medium text-ink-secondary"
                                                        x-text="'BAR ' + itemBar.barLokal"
                                                        :title="'Bar global ' + itemBar.barGlobal"
                                                    ></span>
                                                    <template x-if="itemBar.apakahBarKosongAkhir">
                                                        <span class="font-mono text-caption text-ink-tertiary">
                                                            Bar Kosong
                                                        </span>
                                                    </template>
                                                </div>

                                                <!-- Sel Beat di dalam Bar (B kolom sesuai pembilang Time Signature) -->
                                                <div class="grid gap-6" :class="ambilKelasKolomGridBeat()">
                                                    <template
                                                        x-for="selBeat in itemBar.daftarBeat"
                                                        :key="itemBaris.id + '-beat-' + selBeat.beatGlobal"
                                                    >
                                                        <div
                                                            @dragover="saatSeretDiAtasBeat($event, itemBaris.id, selBeat.beatGlobal)"
                                                            @dragleave="saatSeretKeluarBeat(itemBaris.id, selBeat.beatGlobal)"
                                                            @drop="saatJatuhDiBeat($event, itemBaris, selBeat.beatGlobal)"
                                                            :data-beat="selBeat.beatGlobal"
                                                            class="min-w-[46px] min-h-[58px] rounded-sm border p-4 flex flex-col items-center justify-between gap-4 transition-colors"
                                                            :class="[
                                                                selBeat.apakahDownbeat ? 'border-l-accent' : '',
                                                                apakahBeatDisorot(itemBaris.id, selBeat.beatGlobal) ? 'border-accent bg-accent-soft-bg' : 'border-subtle bg-surface-1'
                                                            ]"
                                                            :title="'Beat global #' + selBeat.beatGlobal"
                                                        >
                                                            <!-- Angka Beat dalam Bar -->
                                                            <span
                                                                class="font-mono text-caption leading-none select-none"
                                                                :class="selBeat.apakahDownbeat ? 'text-accent font-medium' : 'text-ink-tertiary'"
                                                                x-text="selBeat.beatDalamBar"
                                                            ></span>

                                                            <!-- Slot Terisi Chord -->
                                                            <template x-if="selBeat.penempatan !== null">
                                                                <div class="w-full flex flex-col items-center gap-4">
                                                                    <button
                                                                        type="button"
                                                                        draggable="true"
                                                                        @dragstart="mulaiSeretBeatTerpasang($event, selBeat.penempatan)"
                                                                        @dragend="selesaiSeret()"
                                                                        class="w-full px-6 py-4 rounded-sm bg-surface-3 hover:bg-surface-2 border border-accent/50 text-accent font-mono text-caption font-medium text-center leading-none cursor-grab select-none truncate"
                                                                        x-text="selBeat.penempatan.chord_name"
                                                                    ></button>

                                                                    <div class="flex items-center justify-center gap-4">
                                                                        <button
                                                                            type="button"
                                                                            @click="lepasBeat(itemBaris, selBeat.penempatan)"
                                                                            class="px-4 py-0 h-[20px] rounded-sm bg-surface-2 hover:bg-surface-3 border border-subtle text-ink-secondary hover:text-ink text-caption leading-none cursor-pointer transition-colors"
                                                                            title="Lepas beat tanpa mengubah posisi huruf di Simple Editor"
                                                                        >
                                                                            Lepas
                                                                        </button>
                                                                        <button
                                                                            type="button"
                                                                            @click="hapusPenempatan(itemBaris, selBeat.penempatan)"
                                                                            class="h-[20px] w-[20px] rounded-sm bg-error-tint border border-error/30 text-error inline-flex items-center justify-center cursor-pointer transition-colors"
                                                                            title="Hapus chord seutuhnya dari kedua editor"
                                                                            aria-label="Hapus chord"
                                                                        >
                                                                            <x-icon name="trash" class="w-icon-chip h-icon-chip" />
                                                                        </button>
                                                                    </div>
                                                                </div>
                                                            </template>

                                                            <!-- Slot Beat Kosong -->
                                                            <template x-if="selBeat.penempatan === null">
                                                                <span class="font-mono text-caption text-ink-disabled select-none py-4">+</span>
                                                            </template>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            @include('songs.partials.editor-chord-sidebar', [
                'modeEditor'     => 'beat',
                'petunjukEditor' => 'Seret chord ke kotak beat',
            ])
        </div>

        <!-- Modal Konfirmasi Timpa Beat Global (409 Conflict) -->
        <div
            x-show="modalKonflik.terbuka"
            x-cloak
            class="fixed inset-0 z-modal overflow-y-auto flex items-center justify-center p-16"
            role="dialog"
            aria-modal="true"
        >
            <div class="fixed inset-0 bg-overlay backdrop-blur-sm" @click="batalModalKonflik()"></div>

            <div class="relative w-full max-w-dialog bg-surface-1 border border-subtle rounded-lg p-24 space-y-16">
                <h3 class="text-heading font-medium text-ink">Beat Sudah Terisi</h3>
                <p class="text-body text-ink-secondary leading-base">
                    Beat global
                    <strong class="font-mono text-ink" x-text="'#' + modalKonflik.beatMulai"></strong>
                    sudah digunakan oleh chord
                    <strong class="font-mono text-accent" x-text="modalKonflik.namaChordAda"></strong>.
                    Apakah Anda ingin menimpanya dengan chord
                    <strong class="font-mono text-accent" x-text="modalKonflik.namaChordMasuk"></strong>?
                </p>

                <div class="flex justify-end gap-10 pt-8">
                    <button
                        type="button"
                        @click="batalModalKonflik()"
                        class="h-[40px] px-20 rounded-sm bg-surface-2 hover:bg-surface-3 border border-subtle text-ink font-medium text-body cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="konfirmasiTimpaKonflik()"
                        class="h-[40px] px-20 rounded-sm bg-accent hover:bg-accent-hover text-accent-on font-medium text-body cursor-pointer"
                    >
                        Timpa Chord
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
