<x-card titulo="Historial de sesiones" subtitulo="Solo se muestran las sesiones que registraste. Las notas psicológicas se ocultan por defecto para proteger la privacidad en pantalla.">
    <div class="mb-4 grid gap-3 sm:grid-cols-3" x-show="historial.length">
        <label class="text-sm">
            <span class="etiqueta">Desde</span>
            <input type="date" class="campo" x-model="filtrosHistorial.desde">
        </label>
        <label class="text-sm">
            <span class="etiqueta">Hasta</span>
            <input type="date" class="campo" x-model="filtrosHistorial.hasta">
        </label>
        <label class="text-sm">
            <span class="etiqueta">Buscar en el texto</span>
            <input type="search" class="campo" x-model="filtrosHistorial.texto">
        </label>
    </div>

    <x-skeleton x-show="cargandoHistorial" />

    <div x-show="errorHistorial" class="space-y-3">
        <p class="alerta-error" role="alert" x-text="errorHistorial"></p>
        <button type="button" class="boton-secundario" @click="cargarHistorial(estudianteHistorial)">Reintentar</button>
    </div>

    <x-empty-state titulo="Sin sesiones" x-show="!cargandoHistorial && !errorHistorial && !historialVisible().length">
        <span x-text="historial.length ? 'Ninguna sesión coincide con los filtros.' : 'Todavía no registraste sesiones con este estudiante.'"></span>
    </x-empty-state>

    <ul class="space-y-3">
        <template x-for="sesion in historialVisible()" :key="sesion.sesion_id">
            <li class="rounded-xl border border-slate-200 bg-white p-4 text-sm shadow-2xs">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                    <p class="font-semibold text-[#0F2A4A]">
                        <span x-text="$formato.fecha(sesion.fecha_sesion)"></span> ·
                        <span x-text="sesion.tipo_atencion === 'psicologica' ? 'Sesión psicológica' : 'Tutoría académica'"></span>
                    </p>
                    <div class="flex flex-wrap items-center gap-2">
                        <span x-show="sesion.tipo_atencion === 'psicologica'">@include('app.partials.tutor.confidencial')</span>
                        <button type="button" class="boton-secundario py-1 text-xs"
                                x-show="sesion.tipo_atencion === 'psicologica'"
                                @click="alternarRevelado(sesion.sesion_id)"
                                x-text="estaRevelada(sesion) ? 'Ocultar nota' : 'Revelar nota'">
                        </button>
                    </div>
                </div>

                <div class="mt-3 transition" :class="estaRevelada(sesion) ? '' : 'blur-xs select-none opacity-65'">
                    <p class="break-words whitespace-pre-line text-slate-800" x-text="sesion.observaciones"></p>
                    <p class="mt-2 break-words text-slate-600" x-show="sesion.compromisos">
                        <span class="font-semibold text-[#0F2A4A]">Compromisos:</span>
                        <span class="whitespace-pre-line" x-text="sesion.compromisos"></span>
                    </p>
                </div>
            </li>
        </template>
    </ul>
</x-card>
