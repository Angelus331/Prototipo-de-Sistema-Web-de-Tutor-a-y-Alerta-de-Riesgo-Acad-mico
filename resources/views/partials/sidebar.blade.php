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

<div x-show="menuAbierto" class="fixed inset-0 z-30 bg-slate-900/50 backdrop-blur-xs lg:hidden" @click="menuAbierto = false" aria-hidden="true"></div>

<aside id="menu-lateral"
       class="fixed inset-y-0 left-0 z-40 w-64 flex-col bg-gradient-to-b from-[#0F2A4A] to-[#0A1D35] text-slate-100 shadow-xl lg:flex"
       :class="menuAbierto ? 'flex' : 'hidden'"
       @keydown.escape.window="menuAbierto = false">
    <div class="flex items-center justify-between border-b border-white/10 px-5 py-4">
        <div class="flex items-center gap-2.5">
            <span class="flex size-8 items-center justify-center rounded-lg bg-[#D97706] text-xs font-extrabold tracking-tight text-white shadow-xs">UNAP</span>
            <div>
                <p class="text-sm font-bold leading-tight text-white">Tutoría UNAP</p>
                <p class="text-[11px] text-slate-300">Semestre 2026-II</p>
            </div>
        </div>
        <button type="button" class="rounded px-2 py-1 text-slate-300 hover:bg-white/10 lg:hidden" @click="menuAbierto = false" aria-label="Cerrar menú">✕</button>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Secciones">
        @foreach ($secciones[$rol] as [$nombre, $ruta])
            @php($activa = request()->is($ruta, $ruta.'/*'))
            <a href="/{{ $ruta }}"
               class="flex items-center rounded-lg px-3 py-2.5 text-sm font-medium transition {{ $activa ? 'border-l-4 border-[#D97706] bg-white/15 text-white' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}"
               @if ($activa) aria-current="page" @endif>
                {{ $nombre }}
            </a>
        @endforeach
    </nav>

    <div class="border-t border-white/10 bg-black/15 px-4 py-3 text-xs text-slate-300">
        <p class="truncate font-semibold text-white" x-text="`${$store.auth.user?.nombres ?? ''} ${$store.auth.user?.apellidos ?? ''}`"></p>
        <p class="mt-0.5 capitalize text-amber-300">{{ $rol }}</p>
    </div>
</aside>
