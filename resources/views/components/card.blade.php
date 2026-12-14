@props(['titulo' => null, 'subtitulo' => null])

<section {{ $attributes->class('rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm ring-1 ring-slate-900/5 sm:p-6') }}>
    @if ($titulo)
        <div class="mb-5 flex items-start gap-3">
            <span class="mt-1 h-5 w-1 shrink-0 rounded-full bg-sky-800" aria-hidden="true"></span>
            <h2 class="text-lg font-semibold tracking-tight text-slate-950">{{ $titulo }}</h2>
        </div>
    @endif
    {{ $slot }}
</section>
