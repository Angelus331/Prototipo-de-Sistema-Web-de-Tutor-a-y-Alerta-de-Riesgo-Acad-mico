@extends('layouts.base')

@section('cuerpo')
    <div class="flex min-h-screen flex-col">
        <header class="border-b border-slate-200 bg-white/95 backdrop-blur">
            <nav class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-4" aria-label="Principal">
                <a href="{{ route('landing') }}" class="flex items-center gap-3">
                    <span class="grid size-10 place-items-center rounded-xl bg-sky-950 font-serif text-lg font-bold text-white" aria-hidden="true">U</span>
                    <span>
                        <span class="block text-lg font-bold leading-tight text-sky-950">Tutoría UNAP</span>
                        <span class="block text-[11px] font-medium uppercase tracking-[0.16em] text-slate-500">Bienestar universitario</span>
                    </span>
                </a>
                <div class="flex flex-wrap items-center justify-end gap-x-5 gap-y-2 text-sm">
                    @unless (request()->routeIs('landing'))
                        <a href="{{ route('landing') }}" class="font-medium text-slate-700 hover:text-sky-900">← Volver al inicio</a>
                    @endunless
                    <a href="{{ route('simulador.publico') }}" class="font-medium text-slate-700 hover:text-sky-900">Simulador</a>
                    <a href="{{ route('login') }}" class="boton-primario">Iniciar sesión</a>
                </div>
            </nav>
        </header>

        <main class="mx-auto w-full max-w-6xl flex-1 bg-[radial-gradient(circle_at_top,_var(--color-sky-50),_transparent_38%)] px-4 py-8 sm:py-10">
            @yield('contenido')
        </main>

        <footer class="border-t border-slate-200 bg-white/80 px-4 py-5 text-center text-xs text-slate-500">
            Prototipo académico con datos ficticios. No ingreses información real.
        </footer>
    </div>
@endsection
