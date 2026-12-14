@props(['lineas' => 3])

<div {{ $attributes->class('animate-pulse space-y-3') }} role="status">
    <span class="sr-only">Cargando…</span>
    @for ($i = 0; $i < $lineas; $i++)
        <div class="h-5 rounded-lg bg-gradient-to-r from-slate-200 via-slate-100 to-slate-200"></div>
    @endfor
</div>
