@props(['titulo' => null])

<section {{ $attributes->class('rounded-xl border border-slate-200 bg-white p-5 shadow-sm') }}>
    @if ($titulo)
        <h2 class="mb-4 text-lg font-semibold">{{ $titulo }}</h2>
    @endif
    {{ $slot }}
</section>
