@props([
    'name',
    'show' => false,
    'maxWidth' => 'md'
])

@php
$kelasLebarMaks = match ($maxWidth) {
    'sm' => 'sm:max-w-dialog',
    'md' => 'sm:max-w-dialog',
    default => 'sm:max-w-dialog',
};
@endphp

<div
    x-data="{
        tampilModal: @js($show),
        daftarElemenFokus() {
            let selektorFokus = 'a, button, input:not([type=\'hidden\']), textarea, select, details, [tabindex]:not([tabindex=\'-1\'])'
            return [...$el.querySelectorAll(selektorFokus)]
                .filter(elemen => ! elemen.hasAttribute('disabled'))
        },
        elemenFokusPertama() { return this.daftarElemenFokus()[0] },
        elemenFokusTerakhir() { return this.daftarElemenFokus().slice(-1)[0] },
        elemenFokusBerikutnya() { return this.daftarElemenFokus()[this.indeksFokusBerikutnya()] || this.elemenFokusPertama() },
        elemenFokusSebelumnya() { return this.daftarElemenFokus()[this.indeksFokusSebelumnya()] || this.elemenFokusTerakhir() },
        indeksFokusBerikutnya() { return (this.daftarElemenFokus().indexOf(document.activeElement) + 1) % (this.daftarElemenFokus().length + 1) },
        indeksFokusSebelumnya() { return Math.max(0, this.daftarElemenFokus().indexOf(document.activeElement)) -1 },
    }"
    x-init="$watch('tampilModal', nilaiTampil => {
        if (nilaiTampil) {
            document.body.classList.add('overflow-y-hidden');
            {{ $attributes->has('focusable') ? 'setTimeout(() => elemenFokusPertama().focus(), 100)' : '' }}
        } else {
            document.body.classList.remove('overflow-y-hidden');
        }
    })"
    x-on:open-modal.window="$event.detail == '{{ $name }}' ? tampilModal = true : null"
    x-on:close-modal.window="$event.detail == '{{ $name }}' ? tampilModal = false : null"
    x-on:close.stop="tampilModal = false"
    x-on:keydown.escape.window="tampilModal = false"
    x-on:keydown.tab.prevent="$event.shiftKey || elemenFokusBerikutnya().focus()"
    x-on:keydown.shift.tab.prevent="elemenFokusSebelumnya().focus()"
    x-show="tampilModal"
    role="dialog"
    aria-modal="true"
    class="fixed inset-0 overflow-y-auto px-16 py-24 sm:px-0 z-modal"
    style="display: {{ $show ? 'block' : 'none' }};"
>
    <div
        x-show="tampilModal"
        class="fixed inset-0 transform transition-opacity"
        x-on:click="tampilModal = false"
        x-transition:enter="ease-out duration-base"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-standard duration-fast"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
    >
        <div class="absolute inset-0 bg-overlay"></div>
    </div>

    <div
        x-show="tampilModal"
        class="relative mb-24 bg-surface-2 border border-subtle rounded-lg p-24 overflow-hidden transform transition-all w-full {{ $kelasLebarMaks }} mx-auto"
        x-transition:enter="ease-out duration-base"
        x-transition:enter-start="opacity-0 translate-y-8"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="ease-standard duration-fast"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-8"
    >
        {{ $slot }}
    </div>
</div>
