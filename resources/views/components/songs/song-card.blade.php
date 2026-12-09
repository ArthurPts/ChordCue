@props([
    'lagu' => null,
    'judulLagu' => null,
    'namaArtis' => null,
    'nilaiBpm' => null,
    'kunciDasar' => null,
    'tandaBirama' => null,
    'daftarKategori' => null,
    'urlLagu' => '#',
    'bisaKelola' => false,
    'urlEdit' => '#',
    'urlHapus' => '#',
])

@php
    if ($lagu) {
        $judulLagu = $judulLagu ?? $lagu->title;
        $namaArtis = $namaArtis ?? ($lagu->artist ? $lagu->artist->name : 'Artis Tidak Diketahui');
        $nilaiBpm = $nilaiBpm ?? $lagu->bpm;
        $kunciDasarMentah = $kunciDasar ?? $lagu->default_key;
        $kunciDasar = ($kunciDasarMentah !== null && trim((string) $kunciDasarMentah) !== '')
            ? trim((string) $kunciDasarMentah)
            : '-';
        $tandaBirama = $tandaBirama ?? ($lagu->time_signature_numerator . '/' . $lagu->time_signature_denominator);
        $daftarKategori = $daftarKategori ?? $lagu->categories;
        $urlLagu = $urlLagu !== '#' ? $urlLagu : ($lagu ? route('songs.show', $lagu) : route('chords.index'));
        $urlEdit = $urlEdit !== '#' ? $urlEdit : route('songs.editor.simple', $lagu);
        $urlHapus = $urlHapus !== '#' ? $urlHapus : route('songs.destroy', $lagu);
    } else {
        $judulLagu = $judulLagu ?? 'Judul Lagu Contoh';
        $namaArtis = $namaArtis ?? 'Artis Contoh';
        $nilaiBpm = $nilaiBpm ?? 120;
        $kunciDasarMentah = $kunciDasar;
        $kunciDasar = ($kunciDasarMentah !== null && trim((string) $kunciDasarMentah) !== '')
            ? trim((string) $kunciDasarMentah)
            : '-';
        $tandaBirama = $tandaBirama ?? '4/4';
        $daftarKategori = $daftarKategori ?? [];
    }
@endphp

<div class="bg-surface-1 border border-subtle rounded-lg p-20 flex flex-col justify-between hover:border-accent/40 transition-all hover:bg-surface-2/20 group">
    <div>
        <!-- Title & Artist Header -->
        <div class="space-y-4">
            <h3 class="text-lg sm:text-xl font-bold text-ink tracking-tight truncate group-hover:text-accent transition-colors" title="{{ $judulLagu }}">
                {{ $judulLagu }}
            </h3>
            <p class="text-xs sm:text-sm text-ink-secondary font-medium truncate" title="{{ $namaArtis }}">
                {{ $namaArtis }}
            </p>
        </div>

        <!-- Metric Row: BPM, Default Key & Time Signature -->
        <div class="mt-16 pt-12 border-t border-subtle/50 flex items-center justify-between gap-8 text-xs text-ink-secondary">
            <div class="flex items-center gap-6 shrink-0">
                <x-icon name="metronome" class="w-icon-control h-icon-control text-ink-secondary shrink-0" />
                <span class="font-mono font-medium text-ink">{{ $nilaiBpm }} <span class="text-[11px] text-ink-tertiary">BPM</span></span>
            </div>
            <div class="font-mono min-w-0 truncate" title="Nada Dasar: {{ $kunciDasar }}">
                <span class="text-ink-tertiary">Nada:</span>
                <span class="font-medium text-ink ml-2">{{ $kunciDasar }}</span>
            </div>
            <div class="font-mono shrink-0">
                <span class="text-ink-tertiary">Birama:</span>
                <span class="font-medium text-ink ml-2">{{ $tandaBirama }}</span>
            </div>
        </div>

        <!-- Badges / Chips -->
        <div class="flex flex-wrap gap-6 mt-12">
            @if ($daftarKategori && count($daftarKategori) > 0)
                @foreach ($daftarKategori as $itemKategori)
                    @php
                        $tipeKategori = is_array($itemKategori) ? ($itemKategori['type'] ?? 'genre') : ($itemKategori->type ?? 'genre');
                        $namaKategori = is_array($itemKategori) ? ($itemKategori['name'] ?? 'Umum') : ($itemKategori->name ?? 'Umum');
                    @endphp
                    <span class="rounded-md px-8 py-2.5 text-[11px] font-medium text-ink-secondary border border-subtle/70 bg-surface-2/70 inline-flex items-center gap-4">
                        @if ($tipeKategori === 'mood')
                            <x-icon name="mood-smile" class="w-3 h-3 text-ink-tertiary shrink-0" />
                        @elseif ($tipeKategori === 'location')
                            <x-icon name="map-pin" class="w-3 h-3 text-ink-tertiary shrink-0" />
                        @else
                            <x-icon name="tag" class="w-3 h-3 text-ink-tertiary shrink-0" />
                        @endif
                        <span>{{ $namaKategori }}</span>
                    </span>
                @endforeach
            @else
                <span class="rounded-md px-8 py-2.5 text-[11px] font-medium text-ink-secondary border border-subtle/70 bg-surface-2/70 inline-flex items-center gap-4">
                    <x-icon name="tag" class="w-3 h-3 text-ink-tertiary shrink-0" />
                    <span>Lagu</span>
                </span>
            @endif
        </div>
    </div>

    <!-- Card Action Buttons -->
    <div class="mt-20 pt-16 border-t border-subtle">
        @if ($bisaKelola)
            <div class="flex items-center justify-between gap-8">
                <!-- Putar -->
                <a href="{{ $urlLagu }}" class="h-[38px] px-14 rounded-lg bg-accent hover:bg-accent-hover text-accent-on font-bold text-xs inline-flex items-center gap-6 transition-all shadow-sm cursor-pointer">
                    <x-icon name="play" class="w-3.5 h-3.5 shrink-0" />
                    <span>Putar</span>
                </a>

                <div class="flex items-center gap-6">
                    <!-- Edit -->
                    <a href="{{ $urlEdit }}" class="h-[38px] px-12 rounded-lg bg-surface-2 hover:bg-surface-3 border border-subtle text-ink inline-flex items-center justify-center font-medium text-xs transition-colors cursor-pointer">
                        <span>Edit</span>
                    </a>

                    <!-- Hapus -->
                    @if ($lagu)
                        <form method="POST" action="{{ $urlHapus }}" onsubmit="return confirm('Apakah kamu yakin ingin menghapus lagu ini?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="h-[38px] px-10 rounded-lg bg-error-tint/60 hover:bg-error-tint border border-error/30 text-error font-medium text-xs inline-flex items-center justify-center transition-colors cursor-pointer" title="Hapus Lagu">
                                <span>Hapus</span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @else
            <!-- Action Button (Default Putar) -->
            <a href="{{ $urlLagu }}" class="w-full h-[38px] px-16 rounded-lg bg-accent hover:bg-accent-hover text-accent-on font-bold text-xs inline-flex items-center justify-center gap-6 transition-all shadow-sm cursor-pointer">
                <x-icon name="play" class="w-3.5 h-3.5 shrink-0" />
                <span>Mulai Latihan</span>
            </a>
        @endif
    </div>
</div>
