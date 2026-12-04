@props(['titulo'])

<div {{ $attributes->class('rounded-lg border border-dashed border-slate-300 px-4 py-8 text-center') }}>
    <p class="font-semibold">{{ $titulo }}</p>
    <div class="mt-1 text-sm text-slate-600">{{ $slot }}</div>
</div>
