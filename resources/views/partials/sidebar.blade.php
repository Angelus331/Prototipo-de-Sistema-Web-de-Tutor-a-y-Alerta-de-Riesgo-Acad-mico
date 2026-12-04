@php
    // Solo se listan las pantallas que ya existen.
    $secciones = [
        'bienestar' => [
            ['Inicio', 'bienestar/dashboard'],
            ['Cargas de riesgo', 'bienestar/cargas'],
            ['Tutores', 'bienestar/tutores'],
            ['Asignaciones', 'bienestar/asignaciones'],
            ['Citas', 'bienestar/citas'],
            ['Reportes', 'bienestar/reportes'],
            ['Configuración', 'bienestar/configuracion'],
        ],
        'estudiante' => [['Inicio', 'estudiante/dashboard'], ['Mis citas', 'estudiante/citas'], ['Simulador', 'estudiante/simulador']],
        'tutor' => [['Inicio', 'tutor/dashboard'], ['Mis estudiantes', 'tutor/estudiantes'], ['Sesiones', 'tutor/sesiones'], ['Mi agenda', 'tutor/citas']],
        'autoridad' => [['Inicio', 'autoridad/dashboard']],
    ];
@endphp

<div x-show="menuAbierto" class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden" @click="menuAbierto = false" aria-hidden="true"></div>

<aside id="menu-lateral"
       class="fixed inset-y-0 left-0 z-40 w-64 flex-col bg-sky-950 text-sky-50 lg:flex"
       :class="menuAbierto ? 'flex' : 'hidden'"
       @keydown.escape.window="menuAbierto = false">
    <div class="flex items-center justify-between px-5 py-4">
        <span class="text-lg font-bold">Tutoría UNAP</span>
        <button type="button" class="rounded px-2 py-1 lg:hidden" @click="menuAbierto = false" aria-label="Cerrar menú">✕</button>
    </div>
    <nav class="flex-1 space-y-1 px-3" aria-label="Secciones">
        @foreach ($secciones[$rol] as [$nombre, $ruta])
            @php($activa = request()->is($ruta, $ruta.'/*'))
            <a href="/{{ $ruta }}"
               class="block rounded-lg px-3 py-2 text-sm font-medium {{ $activa ? 'bg-sky-800 text-white' : 'text-sky-100 hover:bg-sky-900' }}"
               @if ($activa) aria-current="page" @endif>{{ $nombre }}</a>
        @endforeach
    </nav>
</aside>
