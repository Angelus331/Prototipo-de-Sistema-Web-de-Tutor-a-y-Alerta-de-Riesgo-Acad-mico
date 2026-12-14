@php
    $secciones = [
        'bienestar' => [
            ['Inicio', 'bienestar/dashboard'],
            ['Cargas de riesgo', 'bienestar/cargas'],
            ['Tutores', 'bienestar/tutores'],
            ['Asignaciones', 'bienestar/asignaciones'],
            ['Citas', 'bienestar/citas'],
            ['Reportes', 'bienestar/reportes'],
            ['Auditoría', 'bienestar/auditoria'],
            ['Configuración', 'bienestar/configuracion'],
        ],
        'estudiante' => [
            ['Inicio', 'estudiante/dashboard'],
            ['Mis citas', 'estudiante/citas'],
            ['Simulador', 'estudiante/simulador'],
        ],
        'tutor' => [
            ['Inicio', 'tutor/dashboard'],
            ['Mis estudiantes', 'tutor/estudiantes'],
            ['Sesiones', 'tutor/sesiones'],
            ['Mi agenda', 'tutor/citas'],
        ],
        'autoridad' => [
            ['Reportes institucionales', 'autoridad/dashboard'],
        ],
    ];
@endphp

<div x-show="menuAbierto" class="fixed inset-0 z-30 bg-slate-950/50 backdrop-blur-sm lg:hidden" @click="menuAbierto = false" aria-hidden="true"></div>

<aside id="menu-lateral"
       class="fixed inset-y-0 left-0 z-40 w-64 flex-col bg-[linear-gradient(180deg,#082f49_0%,#0c4a6e_100%)] text-sky-50 shadow-2xl lg:flex"
       :class="menuAbierto ? 'flex' : 'hidden'"
       @keydown.escape.window="menuAbierto = false">
    <div class="flex items-center justify-between gap-3 border-b border-white/10 px-5 py-5">
        <a href="/{{ $rol }}/dashboard" class="flex min-w-0 items-center gap-3">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white/10 font-serif text-lg font-bold text-white ring-1 ring-white/15 ring-inset" aria-hidden="true">U</span>
            <span class="min-w-0">
                <span class="block truncate text-sm font-bold tracking-tight text-white">Tutoría UNAP</span>
                <span class="mt-0.5 block text-[10px] font-medium tracking-[0.18em] text-sky-300 uppercase">Bienestar universitario</span>
            </span>
        </a>
        <button type="button" class="rounded-lg p-2 text-sky-200 hover:bg-white/10 hover:text-white lg:hidden" @click="menuAbierto = false" aria-label="Cerrar menú">✕</button>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-5" aria-label="Secciones">
        <p class="px-3 pb-2 text-[10px] font-semibold tracking-[0.2em] text-sky-300/80 uppercase">Menú principal</p>
        @foreach ($secciones[$rol] as [$nombre, $ruta])
            @php($activa = request()->is($ruta, $ruta.'/*'))
            <a href="/{{ $ruta }}"
               class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ $activa ? 'bg-white/10 text-white shadow-sm ring-1 ring-white/10 ring-inset' : 'text-sky-100 hover:bg-white/5 hover:text-white' }}"
               @if ($activa) aria-current="page" @endif>
                <span class="size-1.5 shrink-0 rounded-full transition {{ $activa ? 'bg-amber-300' : 'bg-sky-500/70 group-hover:bg-sky-300' }}" aria-hidden="true"></span>
                <span>{{ $nombre }}</span>
            </a>
        @endforeach
    </nav>

    <div class="border-t border-white/10 px-5 py-4">
        <p class="text-[11px] font-medium text-sky-300">UNAP · Prototipo académico</p>
    </div>
</aside>
