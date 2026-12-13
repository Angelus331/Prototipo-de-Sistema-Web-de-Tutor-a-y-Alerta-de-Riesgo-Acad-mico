<x-card titulo="Historial de sesiones">
    <p class="mb-4 text-sm text-slate-600">Solo se muestran las sesiones que registraste.</p>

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
            <li class="rounded-lg border border-slate-200 p-4 text-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-semibold">
                        <span x-text="$formato.fecha(sesion.fecha_sesion)"></span> ·
                        <span x-text="sesion.tipo_atencion === 'psicologica' ? 'Psicológica' : 'Académica'"></span>
                    </p>
                    <span x-show="sesion.tipo_atencion === 'psicologica'">@include('app.partials.tutor.confidencial')</span>
                </div>
                <p class="mt-2 font-semibold text-rose-700" x-show="sesion.resultado === 'no_asistio'">No asistió</p>
                <p class="mt-2 break-words whitespace-pre-line" x-show="sesion.resultado !== 'no_asistio'" x-text="sesion.observaciones"></p>
                <p class="mt-2 break-words text-slate-600" x-show="sesion.resultado !== 'no_asistio' && sesion.compromisos">
                    <span class="font-medium">Compromisos:</span> <span class="whitespace-pre-line" x-text="sesion.compromisos"></span>
                </p>
            </li>
        </template>
    </ul>
</x-card>
