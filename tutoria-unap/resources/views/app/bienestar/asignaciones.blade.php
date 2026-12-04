@extends('layouts.app', ['rol' => 'bienestar', 'titulo' => 'Asignaciones'])

@section('contenido')
    <div x-data="bienestarAsignaciones" class="space-y-6">
        <h1 class="text-2xl font-bold">Asignaciones de tutoría</h1>

        <x-card titulo="Asignaciones activas">
            <form class="mb-4 grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end lg:max-w-2xl" @submit.prevent="listar()">
                <label class="text-sm">
                    <span class="etiqueta">Semestre</span>
                    <input type="text" maxlength="10" class="campo" placeholder="Ej. 2026-II" x-model="filtros.semestre">
                </label>
                <label class="text-sm">
                    <span class="etiqueta">Escuela</span>
                    <select class="campo" x-model="filtros.escuela_id" @change="listar()">
                        <option value="">Todas</option>
                        <template x-for="escuela in escuelas" :key="escuela.id">
                            <option :value="escuela.id" x-text="escuela.nombre"></option>
                        </template>
                    </select>
                </label>
                <button type="submit" class="boton-secundario">Filtrar</button>
            </form>

            <x-skeleton x-show="cargando && !asignaciones.length" />

            <div x-show="errorLista" class="space-y-3">
                <p class="alerta-error" role="alert" x-text="errorLista"></p>
                <button type="button" class="boton-secundario" @click="listar()">Reintentar</button>
            </div>

            <x-empty-state titulo="Sin asignaciones" x-show="!cargando && !errorLista && !asignaciones.length">
                No hay asignaciones activas con esos filtros.
            </x-empty-state>

            <div class="relative overflow-x-auto" x-show="asignaciones.length && !errorLista">
                <table class="tabla">
                    <caption>Asignaciones activas</caption>
                    <thead>
                        <tr><th scope="col">Estudiante</th><th scope="col">Riesgo</th><th scope="col">Tutor</th><th scope="col">Carga</th><th scope="col">Origen</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Acciones</span></th></tr>
                    </thead>
                    <tbody>
                        <template x-for="asignacion in asignaciones" :key="asignacion.asignacion_id">
                            <tr>
                                <td><span class="font-medium" x-text="asignacion.estudiante.nombre_completo"></span><span class="block text-slate-500" x-text="asignacion.estudiante.codigo_estudiante"></span></td>
                                <td><x-badge valor="asignacion.estudiante.nivel_riesgo" /></td>
                                <td x-text="asignacion.tutor.nombre_completo"></td>
                                <td class="whitespace-nowrap" x-text="`${asignacion.tutor.carga_actual} / ${asignacion.tutor.capacidad_maxima}`"></td>
                                <td x-text="asignacion.origen === 'automatica' ? 'Automática' : 'Manual'"></td>
                                <td><x-badge valor="asignacion.estado" /></td>
                                <td><button type="button" class="enlace" @click="abrir(asignacion)" :aria-label="`Reasignar a ${asignacion.estudiante.nombre_completo}`">Reasignar</button></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-modal abierto="abierto" titulo="Reasignar tutor">
            <p class="mb-3 text-sm text-slate-600">
                <span x-text="seleccionada?.estudiante.nombre_completo"></span> · tutor actual:
                <span x-text="seleccionada?.tutor.nombre_completo"></span>
            </p>

            <form @submit.prevent="revisar()" class="space-y-4" novalidate x-show="!confirmando">
                <div>
                    <label for="nuevo_tutor_id" class="etiqueta">Nuevo tutor académico con cupo</label>
                    <select id="nuevo_tutor_id" class="campo" x-model="datos.nuevo_tutor_id" :disabled="cargandoCandidatos"
                            :aria-invalid="Boolean(errores.nuevo_tutor_id)" aria-describedby="error-nuevo_tutor_id">
                        <option value="" x-text="cargandoCandidatos ? 'Cargando…' : 'Elige un tutor'"></option>
                        <template x-for="tutor in candidatos" :key="tutor.tutor_id">
                            <option :value="tutor.tutor_id" x-text="`${tutor.nombre_completo} (${tutor.carga_actual}/${tutor.capacidad_maxima})`"></option>
                        </template>
                    </select>
                    <p class="mt-1 text-sm text-slate-600" x-show="!cargandoCandidatos && !candidatos.length && !error">No hay otro tutor académico con cupo.</p>
                    <x-form-error campo="nuevo_tutor_id" />
                </div>
                <div>
                    <label for="motivo_reasignacion" class="etiqueta">Motivo</label>
                    <textarea id="motivo_reasignacion" rows="3" maxlength="255" class="campo" x-model="datos.motivo_reasignacion"
                              :aria-invalid="Boolean(errores.motivo_reasignacion)" aria-describedby="error-motivo_reasignacion"></textarea>
                    <x-form-error campo="motivo_reasignacion" />
                </div>
                <p class="alerta-error" role="alert" x-show="error" x-text="error"></p>
                <div class="flex justify-end gap-3">
                    <button type="button" class="boton-secundario" @click="abierto = false">Cerrar</button>
                    <button type="submit" class="boton-primario" :disabled="cargandoCandidatos || !candidatos.length">Continuar</button>
                </div>
            </form>

            <div class="space-y-4" x-show="confirmando">
                <p class="text-sm">¿Confirmas la reasignación a <strong x-text="nuevoTutor?.nombre_completo"></strong>?</p>
                <div class="flex justify-end gap-3">
                    <button type="button" class="boton-secundario" @click="confirmando = false" :disabled="enviando">Volver</button>
                    <button type="button" class="boton-primario" @click="reasignar()" :disabled="enviando" x-text="enviando ? 'Reasignando…' : 'Confirmar'"></button>
                </div>
            </div>
        </x-modal>
    </div>
@endsection
