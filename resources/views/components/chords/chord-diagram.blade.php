@props([
    'itemChord',
])

@php
    $urlDiagram = $itemChord->diagram_url ?? \Illuminate\Support\Facades\Storage::disk('public')->url(\App\Models\ChordDiagram::DEFAULT_PLACEHOLDER_PATH);
@endphp

<img
    src="{{ $urlDiagram }}"
    alt="{{ $itemChord->name }}"
    class="max-h-full max-w-full object-contain rounded-sm opacity-85 group-hover:opacity-100 transition-opacity"
>
