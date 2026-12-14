@extends('layouts.base')

@section('cuerpo')
    <div class="flex min-h-screen flex-col">
        <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur-xs">
            <nav class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3.5 sm:px-6" aria-label="Principal">
                <a href="{{ route('landing') }}" class="flex items-center gap-2.5">
                    <span class="flex size-9 items-center justify-center rounded-lg bg-[#0F2A4A] text-xs font-extrabold tracking-tight text-amber-400 shadow-xs">UNAP</span>
                    <div>
                        <span class="block text-base font-bold leading-tight text-[#0F2A4A]">Tutoría UNAP</span>
                        <span class="block text-[11px] font-medium text-slate-500">Alerta Temprana y Acompañamiento</span>
                    </div>
                </a>
                <div class="flex items-center gap-3 text-sm">
                    <a href="{{ route('simulador.publico') }}" class="rounded-lg px-3 py-2 font-medium text-slate-700 transition hover:bg-slate-100 hover:text-[#0F2A4A]">Simulador</a>
                    <a href="{{ route('login') }}" class="boton-primario">Iniciar sesión</a>
                </div>
            </nav>
        </header>

        <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6">
            @yield('contenido')
        </main>

        <footer class="border-t border-slate-200 bg-white px-4 py-5 text-center text-xs text-slate-500">
            Universidad Nacional del Altiplano · Sistema Web de Tutoría y Alerta de Riesgo Académico · Prototipo académico con datos ficticios.
        </footer>
    </div>
@endsection
