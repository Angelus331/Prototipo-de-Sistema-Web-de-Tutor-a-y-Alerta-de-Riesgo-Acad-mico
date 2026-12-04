<x-card titulo="Estudiantes">
    <div class="mb-4 grid gap-3 sm:grid-cols-2 lg:max-w-xl">
        <label class="text-sm">
            <span class="etiqueta">Nivel de riesgo</span>
            <select class="campo" x-model="filtros.nivel_riesgo">
                <option value="">Todos</option>
                <option value="alto">Alto</option>
                <option value="medio">Medio</option>
                <option value="bajo">Bajo</option>
            </select>
        </label>
        <label class="text-sm">
            <span class="etiqueta">Buscar</span>
            <input type="search" class="campo" placeholder="Código o nombre" x-model="filtros.texto">
        </label>
    </div>

    <x-empty-state titulo="Sin estudiantes" x-show="!visibles.length">
        <span x-text="estudiantes.length ? 'Ningún estudiante coincide con los filtros.' : 'Todavía no tienes estudiantes para dar seguimiento.'"></span>
    </x-empty-state>

    <div class="relative overflow-x-auto" x-show="visibles.length">
        <table class="tabla">
            <caption>Estudiantes</caption>
            <thead>
                <tr>
                    <th scope="col">Código</th>
                    <th scope="col">Nombre</th>
                    <th scope="col">Promedio</th>
                    <th scope="col">Asistencia</th>
                    <th scope="col">Riesgo</th>
                    <th scope="col">Última sesión</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                <template x-for="e in visibles" :key="e.estudiante_id">
                    <tr>
                        <td x-text="e.codigo_estudiante"></td>
                        <td x-text="e.nombre_completo"></td>
                        <td x-text="$formato.numero(e.promedio_nota, 2)"></td>
                        <td x-text="$formato.porcentaje(e.porcentaje_asistencia)"></td>
                        <td><x-badge valor="e.nivel_riesgo" /></td>
                        <td class="whitespace-nowrap" x-text="$formato.fecha(e.ultima_sesion)"></td>
                        <td class="whitespace-nowrap">
                            <div class="flex gap-3">
                                <a class="enlace" :href="`/tutor/estudiantes/${e.estudiante_id}`">Ver detalle</a>
                                <a class="enlace" :href="`/tutor/sesiones?estudiante=${e.estudiante_id}`">Registrar sesión</a>
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</x-card>
