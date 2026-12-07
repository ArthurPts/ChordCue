@props(['align' => 'right', 'width' => '48', 'contentClasses' => 'p-4 bg-surface-2'])

@php
$kelasPerataan = match ($align) {
    'left' => 'ltr:origin-top-left rtl:origin-top-right start-0',
    'top' => 'origin-top',
    default => 'ltr:origin-top-right rtl:origin-top-left end-0',
};

$kelasLebar = match ($width) {
    '48' => 'w-48',
    default => $width,
};
@endphp

<div class="relative" x-data="{ open: false }" @click.outside="open = false" @close.stop="open = false">
    <div @click="open = ! open">
        {{ $trigger }}
    </div>

    <div x-show="open"
            x-transition:enter="transition ease-out duration-fast"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-standard duration-fast"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="absolute z-dropdown mt-4 {{ $kelasLebar }} rounded-sm border border-subtle bg-surface-2 {{ $kelasPerataan }}"
            style="display: none;"
            @click="open = false">
        <div class="rounded-sm {{ $contentClasses }}">
            {{ $content }}
        </div>
    </div>
</div>
