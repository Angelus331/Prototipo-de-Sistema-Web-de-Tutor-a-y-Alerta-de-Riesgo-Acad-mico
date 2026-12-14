@props(['titulo' => '', 'valor', 'tituloDinamico' => null, 'acento' => 'navy'])

@php
    $bordes = [
        'navy' => 'border-t-[#0F2A4A]',
        'royal' => 'border-t-[#1D4ED8]',
        'gold' => 'border-t-[#D97706]',
        'rose' => 'border-t-rose-600',
        'emerald' => 'border-t-emerald-600',
    ];
    $borde = $bordes[$acento] ?? $bordes['navy'];
@endphp

<div {{ $attributes->class("rounded-xl border border-slate-200 border-t-4 {$borde} bg-white p-4 shadow-2xs") }}>
    <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase" @if ($tituloDinamico) x-text="{{ $tituloDinamico }}" @endif>{{ $titulo }}</p>
    <p class="mt-1.5 text-2xl font-bold text-[#0F2A4A]" x-text="{{ $valor }}"></p>
</div>
