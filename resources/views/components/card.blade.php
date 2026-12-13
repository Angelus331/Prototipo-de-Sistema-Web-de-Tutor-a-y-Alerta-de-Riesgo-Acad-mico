@props(['titulo' => null, 'subtitulo' => null])

<section {{ $attributes->class('rounded-xl border border-slate-200 bg-white p-5 shadow-2xs') }}>
    @if ($titulo)
        <div class="mb-4 border-b border-slate-100 pb-3">
            <h2 class="text-base font-bold text-[#0F2A4A]">{{ $titulo }}</h2>
            @if ($subtitulo)
                <p class="mt-0.5 text-xs text-slate-500">{{ $subtitulo }}</p>
            @endif
        </div>
    @endif
    {{ $slot }}
</section>
