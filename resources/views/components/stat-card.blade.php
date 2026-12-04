@props(['titulo', 'valor'])

{{-- `valor` es una expresión de Alpine. --}}
<div {{ $attributes->class('rounded-xl border border-slate-200 bg-white p-4 shadow-sm') }}>
    <p class="text-sm text-slate-600">{{ $titulo }}</p>
    <p class="mt-1 text-2xl font-bold" x-text="{{ $valor }}"></p>
</div>
