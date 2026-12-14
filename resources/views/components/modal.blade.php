@props(['abierto', 'titulo'])

{{-- El elemento <dialog> atrapa el foco y se cierra con Escape. `abierto` es una variable de Alpine. --}}
<dialog x-effect="{{ $abierto }} ? ($el.open || $el.showModal()) : ($el.open && $el.close())"
        @close="{{ $abierto }} = false"
        aria-label="{{ $titulo }}"
        class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-6 text-slate-900 shadow-2xl backdrop:bg-slate-950/60 backdrop:backdrop-blur-sm">
    <h2 class="mb-3 font-serif text-xl font-bold tracking-tight text-slate-950">{{ $titulo }}</h2>
    {{ $slot }}
</dialog>
