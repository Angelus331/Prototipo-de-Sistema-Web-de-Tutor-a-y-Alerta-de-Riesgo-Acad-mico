@extends('layouts.base')

@section('cuerpo')
    <div class="flex min-h-screen flex-col">
        <header class="border-b border-slate-200 bg-white">
            <nav class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-3" aria-label="Principal">
                <a href="{{ route('landing') }}" class="text-lg font-bold text-sky-900">Tutoría UNAP</a>
                <div class="flex flex-wrap items-center justify-end gap-x-4 gap-y-2 text-sm">
                    @unless (request()->routeIs('landing'))
                        <a href="{{ route('landing') }}" class="font-medium text-slate-700 hover:text-sky-900">← Volver al inicio</a>
                    @endunless
                    <a href="{{ route('simulador.publico') }}" class="font-medium text-slate-700 hover:text-sky-900">Simulador</a>
                    <a href="{{ route('login') }}" class="boton-primario">Iniciar sesión</a>
                </div>
            </nav>
        </header>

        <main class="mx-auto w-full max-w-5xl flex-1 px-4 py-8">
            @yield('contenido')
        </main>

        <footer class="border-t border-slate-200 bg-white px-4 py-4 text-center text-xs text-slate-500">
            Prototipo académico con datos ficticios. No ingreses información real.
        </footer>
    </div>
@endsection
