@props(['titulo'])

<div {{ $attributes->class('rounded-2xl border border-dashed border-slate-300 bg-slate-50/60 px-6 py-10 text-center') }}>
    <span class="mx-auto grid size-10 place-items-center rounded-full bg-white text-slate-400 ring-1 ring-slate-200 ring-inset" aria-hidden="true">—</span>
    <p class="mt-3 font-semibold text-slate-800">{{ $titulo }}</p>
    <div class="mt-1 text-sm text-slate-600">{{ $slot }}</div>
</div>
