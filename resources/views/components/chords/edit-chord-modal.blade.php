<div
    x-show="tampilModalEdit"
    x-cloak
    class="fixed inset-0 z-modal overflow-y-auto"
    aria-labelledby="edit-chord-title"
    role="dialog"
    aria-modal="true"
    @keydown.escape.window="tampilModalEdit = false"
>
    <!-- Backdrop Overlay -->
    <div
        x-show="tampilModalEdit"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-overlay backdrop-blur-sm transition-opacity"
        @click="tampilModalEdit = false"
    ></div>

    <!-- Modal Centering Wrapper -->
    <div class="flex min-h-full items-center justify-center p-16 sm:p-24 text-center">
        <div
            x-show="tampilModalEdit"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="relative w-full max-w-[520px] transform rounded-lg bg-surface-1 border border-subtle p-24 sm:p-28 text-left shadow-2xl transition-all"
            x-data="{
                namaBerkasEdit: '',
                tanganiBerkasEdit(eventBerkas) {
                    const berkasTerpilih = eventBerkas.target.files[0];
                    this.namaBerkasEdit = berkasTerpilih ? berkasTerpilih.name : '';
                }
            }"
        >
            <!-- Modal Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h2 id="edit-chord-title" class="text-xl sm:text-2xl font-extrabold text-ink tracking-tight">
                        Edit Chord
                    </h2>
                    <p class="text-xs sm:text-sm text-ink-secondary mt-1">
                        Perbarui informasi chord atau perbarui diagram visual.
                    </p>
                </div>
            </div>

            <!-- Form Update -->
            <form
                method="POST"
                :action="'/chords/' + (chordTerpilih ? chordTerpilih.id : '')"
                enctype="multipart/form-data"
                class="mt-20 space-y-16"
            >
                @csrf
                @method('PUT')

                <!-- Chord Name Input -->
                <div class="space-y-4">
                    <label for="edit_chord_name" class="block text-xs font-semibold text-ink-secondary">
                        Chord
                    </label>
                    <input
                        id="edit_chord_name"
                        type="text"
                        name="name"
                        maxlength="120"
                        required
                        :value="chordTerpilih ? chordTerpilih.name : ''"
                        placeholder="nama chord"
                        class="w-full h-[40px] px-14 bg-surface-2 border border-subtle rounded-sm text-ink placeholder:text-ink-secondary focus:outline-none focus:ring-1 focus:ring-accent focus:border-accent text-xs sm:text-sm transition-colors font-mono"
                    >
                </div>

                <!-- Cara Baca Input -->
                <div class="space-y-4">
                    <div class="flex items-center justify-between gap-8">
                        <label for="edit_chord_pronunciation" class="block text-xs font-semibold text-ink-secondary">
                            Cara Baca (contoh: Cis minor)
                        </label>
                        <span class="text-[11px] text-ink-tertiary font-mono">Tanpa simbol</span>
                    </div>
                    <input
                        id="edit_chord_pronunciation"
                        type="text"
                        name="pronunciation"
                        maxlength="120"
                        required
                        pattern="[A-Za-z0-9 ]+"
                        title="Hanya huruf, angka, dan spasi (tanpa simbol)"
                        @input="$event.target.value = $event.target.value.replace(/[^a-zA-Z0-9 ]/g, '')"
                        :value="chordTerpilih ? chordTerpilih.pronunciation : ''"
                        placeholder="cara baca (hanya huruf, angka, spasi)"
                        class="w-full h-[40px] px-14 bg-surface-2 border border-subtle rounded-sm text-ink placeholder:text-ink-secondary focus:outline-none focus:ring-1 focus:ring-accent focus:border-accent text-xs sm:text-sm transition-colors"
                    >
                </div>

                <!-- Upload Diagram Baru (Opsional) -->
                <div class="space-y-4">
                    <label class="block text-xs font-semibold text-ink-secondary">
                        Upload Diagram Baru (Opsional)
                    </label>

                    <div
                        @click="$refs.inputBerkasEdit.click()"
                        class="group relative flex flex-col items-center justify-center border border-dashed border-subtle hover:border-accent bg-surface-2/50 hover:bg-surface-2 rounded-md p-20 text-center cursor-pointer transition-all"
                    >
                        <input
                            x-ref="inputBerkasEdit"
                            type="file"
                            name="diagram"
                            accept=".png,.jpg,.jpeg"
                            class="hidden"
                            @change="tanganiBerkasEdit($event)"
                        >

                        <div class="w-[40px] h-[40px] rounded-sm bg-surface-3 border border-subtle flex items-center justify-center text-accent mb-8 group-hover:scale-105 transition-transform">
                            <x-icon name="upload" class="w-[20px] h-[20px] text-accent" />
                        </div>

                        <template x-if="!namaBerkasEdit">
                            <div>
                                <span class="text-xs sm:text-sm font-semibold text-accent hover:underline">Pilih file baru</span>
                                <p class="text-[11px] text-ink-secondary mt-2">Format didukung: JPG, PNG (kosongkan jika tidak diubah)</p>
                            </div>
                        </template>

                        <template x-if="namaBerkasEdit">
                            <div class="flex items-center gap-8 px-12 py-6 bg-surface-3 border border-subtle rounded-sm text-ink text-xs max-w-full">
                                <span class="truncate max-w-[240px] font-mono text-[11px]" x-text="namaBerkasEdit"></span>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="pt-20 border-t border-subtle mt-24 flex items-center justify-between gap-12">
                    <div>
                        <button
                            type="button"
                            @click="if (confirm('Yakin ingin menghapus chord ini?')) { $refs.formHapusChord.submit(); }"
                            class="h-[40px] px-18 rounded-sm bg-error-tint/70 hover:bg-error-tint border border-error/30 text-error font-semibold text-xs sm:text-sm inline-flex items-center justify-center transition-colors cursor-pointer"
                        >
                            Hapus
                        </button>
                    </div>

                    <div class="flex items-center gap-12">
                        <button
                            type="button"
                            @click="tampilModalEdit = false"
                            class="h-[40px] px-20 rounded-sm bg-surface-2 hover:bg-surface-3 border border-subtle text-ink text-xs sm:text-sm font-semibold transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="h-[40px] px-24 rounded-sm bg-accent hover:bg-accent-hover text-accent-on text-xs sm:text-sm font-bold transition-all cursor-pointer shadow-sm"
                        >
                            Simpan Perubahan
                        </button>
                    </div>
                </div>
            </form>

            <!-- Hidden Delete Form -->
            <form
                x-ref="formHapusChord"
                method="POST"
                :action="'/chords/' + (chordTerpilih ? chordTerpilih.id : '')"
                class="hidden"
            >
                @csrf
                @method('DELETE')
            </form>
        </div>
    </div>
</div>

