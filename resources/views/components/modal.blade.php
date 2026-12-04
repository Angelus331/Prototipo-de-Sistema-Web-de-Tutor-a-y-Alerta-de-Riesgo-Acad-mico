@props(['abierto', 'titulo'])

{{-- El elemento <dialog> atrapa el foco y se cierra con Escape. `abierto` es una variable de Alpine. --}}
<dialog x-effect="{{ $abierto }} ? ($el.open || $el.showModal()) : ($el.open && $el.close())"
        @close="{{ $abierto }} = false"
        aria-label="{{ $titulo }}"
        class="m-auto w-[calc(100%-2rem)] max-w-md rounded-xl p-6 shadow-xl backdrop:bg-slate-900/50">
    <h2 class="mb-3 text-lg font-semibold">{{ $titulo }}</h2>
    {{ $slot }}
</dialog>
