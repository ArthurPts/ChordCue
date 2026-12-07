@props(['paginatorData' => null])

@if (($paginatorData instanceof \Illuminate\Pagination\LengthAwarePaginator && $paginatorData->hasPages()) || !$paginatorData)
    <div class="fixed bottom-0 inset-x-0 z-sticky py-10 px-16 bg-base/90 backdrop-blur-md border-t border-subtle flex items-center justify-center">
        @if ($paginatorData instanceof \Illuminate\Pagination\LengthAwarePaginator && $paginatorData->hasPages())
            <nav role="navigation" aria-label="Navigasi Halaman" class="flex items-center justify-center gap-6">
                {{-- Tombol Previous --}}
                @if ($paginatorData->onFirstPage())
                    <span class="w-[36px] h-[36px] rounded-sm bg-surface-2 border border-subtle/80 text-ink-disabled flex items-center justify-center opacity-60 cursor-default" aria-disabled="true">
                        <x-icon name="chevron-left" class="w-icon-control h-icon-control" />
                    </span>
                @else
                    <a href="{{ $paginatorData->previousPageUrl() }}" rel="prev" class="w-[36px] h-[36px] rounded-sm bg-accent hover:bg-accent-hover text-accent-on font-medium flex items-center justify-center transition-colors" aria-label="Halaman Sebelumnya">
                        <x-icon name="chevron-left" class="w-icon-control h-icon-control" />
                    </a>
                @endif

                {{-- Nomor Halaman (Tampilkan rentang halaman) --}}
                @php
                    $halamanSaatIni = $paginatorData->currentPage();
                    $halamanTerakhir = $paginatorData->lastPage();
                    $halamanMulai = max(1, $halamanSaatIni - 2);
                    $halamanAkhir = min($halamanTerakhir, $halamanMulai + 4);
                    if ($halamanAkhir - $halamanMulai < 4) {
                        $halamanMulai = max(1, $halamanAkhir - 4);
                    }
                @endphp

                @for ($nomorHalaman = $halamanMulai; $nomorHalaman <= $halamanAkhir; $nomorHalaman++)
                    @if ($nomorHalaman == $halamanSaatIni)
                        <span class="w-[36px] h-[36px] rounded-sm bg-accent text-accent-on font-medium font-mono text-caption flex items-center justify-center" aria-current="page">
                            {{ $nomorHalaman }}
                        </span>
                    @else
                        <a href="{{ $paginatorData->url($nomorHalaman) }}" class="w-[36px] h-[36px] rounded-sm bg-surface-2 hover:bg-surface-3 border border-subtle text-ink font-medium font-mono text-caption flex items-center justify-center transition-colors" aria-label="Ke halaman {{ $nomorHalaman }}">
                            {{ $nomorHalaman }}
                        </a>
                    @endif
                @endfor

                {{-- Tombol Next --}}
                @if ($paginatorData->hasMorePages())
                    <a href="{{ $paginatorData->nextPageUrl() }}" rel="next" class="w-[36px] h-[36px] rounded-sm bg-accent hover:bg-accent-hover text-accent-on font-medium flex items-center justify-center transition-colors" aria-label="Halaman Berikutnya">
                        <x-icon name="chevron-right" class="w-icon-control h-icon-control" />
                    </a>
                @else
                    <span class="w-[36px] h-[36px] rounded-sm bg-surface-2 border border-subtle/80 text-ink-disabled flex items-center justify-center opacity-60 cursor-default" aria-disabled="true">
                        <x-icon name="chevron-right" class="w-icon-control h-icon-control" />
                    </span>
                @endif
            </nav>
        @else
            {{-- Tampilan Preview / Fallback Statis Sesuai Mockup UI --}}
            <nav role="navigation" aria-label="Navigasi Halaman" class="flex items-center justify-center gap-6">
                <button type="button" class="w-[36px] h-[36px] rounded-sm bg-surface-2 border border-subtle/80 text-ink-disabled flex items-center justify-center opacity-60 cursor-default" aria-disabled="true">
                    <x-icon name="chevron-left" class="w-icon-control h-icon-control" />
                </button>

                <span class="w-[36px] h-[36px] rounded-sm bg-accent text-accent-on font-medium font-mono text-caption flex items-center justify-center" aria-current="page">
                    1
                </span>
                <button type="button" class="w-[36px] h-[36px] rounded-sm bg-surface-2 hover:bg-surface-3 border border-subtle text-ink font-medium font-mono text-caption flex items-center justify-center transition-colors cursor-pointer">
                    2
                </button>
                <button type="button" class="w-[36px] h-[36px] rounded-sm bg-surface-2 hover:bg-surface-3 border border-subtle text-ink font-medium font-mono text-caption flex items-center justify-center transition-colors cursor-pointer">
                    3
                </button>

                <button type="button" class="w-[36px] h-[36px] rounded-sm bg-accent hover:bg-accent-hover text-accent-on font-medium flex items-center justify-center transition-colors cursor-pointer" aria-label="Halaman Berikutnya">
                    <x-icon name="chevron-right" class="w-icon-control h-icon-control" />
                </button>
            </nav>
        @endif
    </div>
@endif
