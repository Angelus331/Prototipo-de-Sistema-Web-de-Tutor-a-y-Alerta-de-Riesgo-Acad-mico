<x-card titulo="Listado">
    <div class="mb-4 grid gap-3 sm:grid-cols-2 lg:max-w-xl">
        <label class="text-sm">
            <span class="etiqueta">Estado</span>
            <select class="campo" x-model="filtros.estado" @change="listar()">
                <option value="">Todos</option>
                <option value="confirmada">Confirmada</option>
                <option value="reprogramada">Reprogramada</option>
                <option value="pendiente_sesion">Sesión pendiente</option>
                <option value="completada">Completada</option>
                <option value="cancelada">Cancelada</option>
            </select>
        </label>
        <label class="text-sm">
            <span class="etiqueta">Fecha</span>
            <input type="date" class="campo" x-model="filtros.fecha" @change="listar()">
        </label>
    </div>

    <x-skeleton x-show="cargando && !citas.length" />

    <div x-show="errorLista" class="space-y-3">
        <p class="alerta-error" role="alert" x-text="errorLista"></p>
        <button type="button" class="boton-secundario" @click="listar()">Reintentar</button>
    </div>

    <x-empty-state titulo="Sin citas" x-show="!cargando && !errorLista && !citas.length">
        No hay citas que mostrar con esos filtros.
    </x-empty-state>

    <div class="relative overflow-x-auto" x-show="citas.length && !errorLista">
        <table class="tabla">
            <caption>Citas</caption>
            <thead>
                <tr>
                    <th scope="col">Fecha y hora</th>
                    @if ($rol !== 'estudiante') <th scope="col">Estudiante</th> @endif
                    @if ($rol !== 'tutor') <th scope="col">Tutor</th> @endif
                    <th scope="col">Tipo</th>
                    <th scope="col">Motivo</th>
                    <th scope="col">Estado</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                <template x-for="cita in citas" :key="cita.cita_id">
                    <tr>
                        <td class="whitespace-nowrap"><span x-text="$formato.fecha(cita.fecha)"></span><span class="block text-slate-500" x-text="`${cita.hora_inicio}–${cita.hora_fin}`"></span></td>
                        @if ($rol !== 'estudiante')
                            <td><span x-text="cita.estudiante?.nombre_completo"></span><span class="block text-slate-500" x-text="cita.estudiante?.codigo_estudiante"></span></td>
                        @endif
                        @if ($rol !== 'tutor')
                            <td x-text="cita.tutor?.nombre_completo"></td>
                        @endif
                        <td x-text="textoTipo(cita.tipo_cita)"></td>
                        <td class="max-w-xs break-words" x-text="textoMotivo(cita)"></td>
                        <td><x-badge valor="cita.estado_visual" /></td>
                        @if ($rol !== 'tutor')
                            <td class="whitespace-nowrap">
                                <div class="flex gap-3">
                                    <button type="button" class="enlace" x-show="reprogramable(cita)" @click="abrirFormulario(cita)">Reprogramar</button>
                                    <button type="button" class="enlace" x-show="cancelable(cita)" @click="pedirCancelacion(cita)">Cancelar</button>
                                </div>
                            </td>
                        @else
                            <td class="whitespace-nowrap">
                                <div class="flex gap-3">
                                    <button type="button" class="enlace" x-show="reprogramable(cita)" @click="abrirFormulario(cita)">Reprogramar</button>
                                    <a class="enlace" x-show="registrable(cita)"
                                       :href="`/tutor/sesiones?estudiante=${cita.estudiante?.id}&cita=${cita.cita_id}`">Registrar sesión</a>
                                </div>
                            </td>
                        @endif
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</x-card>
