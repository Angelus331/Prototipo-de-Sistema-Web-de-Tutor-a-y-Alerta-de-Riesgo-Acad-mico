@props(['titulo' => '', 'valor', 'tituloDinamico' => null, 'acento' => 'navy'])

{{-- `valor` y `tituloDinamico` son expresiones de Alpine. --}}
<div {{ $attributes->class('relative overflow-hidden rounded-2xl border border-slate-200/80 bg-gradient-to-br from-white to-slate-50 p-5 shadow-sm') }}>
    <span class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-sky-900 via-sky-500 to-amber-400" aria-hidden="true"></span>
    <p class="text-[11px] font-semibold tracking-[0.14em] text-slate-500 uppercase" @if ($tituloDinamico) x-text="{{ $tituloDinamico }}" @endif>{{ $titulo }}</p>
    <p class="mt-2 font-serif text-3xl font-bold tracking-tight text-slate-950" x-text="{{ $valor }}"></p>
</div>
