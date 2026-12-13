@extends('layouts.app', ['rol' => 'bienestar', 'titulo' => 'Tutores'])

@section('contenido')
    <div x-data="bienestarTutores" class="space-y-6">
        <h1 class="text-2xl font-bold">Tutores y psicólogos</h1>

        <x-card titulo="Nuevo tutor">
            <p class="alerta-aviso mb-4">La persona recibirá un correo para activar su cuenta. Usa solo datos ficticios.</p>

            <div class="mb-4 space-y-3" x-show="errorEscuelas">
                <p class="alerta-error" role="alert" x-text="errorEscuelas"></p>
                <button type="button" class="boton-secundario" @click="cargarEscuelas()">Reintentar escuelas</button>
            </div>

            <form @submit.prevent="crear()" class="space-y-4" novalidate>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="nombres" class="etiqueta">Nombres</label>
                        <input id="nombres" type="text" maxlength="100" class="campo" x-model="formulario.nombres"
                               :aria-invalid="Boolean(errores.nombres)" aria-describedby="error-nombres">
                        <x-form-error campo="nombres" />
                    </div>
                    <div>
                        <label for="apellidos" class="etiqueta">Apellidos</label>
                        <input id="apellidos" type="text" maxlength="100" class="campo" x-model="formulario.apellidos"
                               :aria-invalid="Boolean(errores.apellidos)" aria-describedby="error-apellidos">
                        <x-form-error campo="apellidos" />
                    </div>
                    <div>
                        <label for="email" class="etiqueta">Correo institucional</label>
                        <input id="email" type="email" maxlength="150" class="campo" placeholder="nombre@unap.edu.pe" x-model="formulario.email"
                               :aria-invalid="Boolean(errores.email)" aria-describedby="error-email">
                        <x-form-error campo="email" />
                    </div>
                    <div>
                        <label for="tipo_especialista" class="etiqueta">Tipo de especialista</label>
                        <select id="tipo_especialista" class="campo" x-model="formulario.tipo_especialista"
                                :aria-invalid="Boolean(errores.tipo_especialista)" aria-describedby="error-tipo_especialista">
                            <option value="academico">Tutor académico</option>
                            <option value="psicologo">Psicólogo</option>
                        </select>
                        <x-form-error campo="tipo_especialista" />
                    </div>
                    <div>
                        <label for="escuela_id" class="etiqueta" x-text="formulario.tipo_especialista === 'academico' ? 'Escuela' : 'Escuela (opcional)'">Escuela</label>
                        <select id="escuela_id" class="campo" x-model="formulario.escuela_id"
                                :aria-invalid="Boolean(errores.escuela_id)" aria-describedby="error-escuela_id">
                            <option value="">Sin escuela</option>
                            <template x-for="escuela in escuelas" :key="escuela.id">
                                <option :value="escuela.id" x-text="escuela.nombre"></option>
                            </template>
                        </select>
                        <x-form-error campo="escuela_id" />
                    </div>
                    <div>
                        <label for="capacidad_maxima" class="etiqueta">Capacidad máxima de estudiantes</label>
                        <input id="capacidad_maxima" type="number" min="1" max="100" class="campo" x-model="formulario.capacidad_maxima"
                               :aria-invalid="Boolean(errores.capacidad_maxima)" aria-describedby="error-capacidad_maxima">
                        <x-form-error campo="capacidad_maxima" />
                    </div>
                </div>

                <fieldset class="space-y-3">
                    <legend class="etiqueta">Horario de atención</legend>

                    <div class="grid gap-2 sm:grid-cols-3" role="radiogroup" aria-label="Forma de configurar el horario">
                        <label class="flex items-center gap-2">
                            <input type="radio" value="laboral" x-model="formulario.modo_horario" @change="errores = {}">
                            <span>Lunes a viernes</span>
                        </label>
                        <label class="flex items-center gap-2">
                            <input type="radio" value="dias" x-model="formulario.modo_horario" @change="errores = {}">
                            <span>Días específicos</span>
                        </label>
                        <label class="flex items-center gap-2">
                            <input type="radio" value="personalizado" x-model="formulario.modo_horario" @change="errores = {}">
                            <span>Personalizado</span>
                        </label>
                    </div>

                    <div class="space-y-3" x-show="formulario.modo_horario !== 'personalizado'">
                        <p class="text-sm text-slate-600" x-show="formulario.modo_horario === 'laboral'">
                            Se aplica el mismo horario de lunes a viernes. Puedes editar las horas.
                        </p>

                        <div class="space-y-2" x-show="formulario.modo_horario === 'dias'">
                            <span class="etiqueta">Días</span>
                            <div class="flex flex-wrap gap-x-4 gap-y-2">
                                <template x-for="(dia, d) in dias" :key="d">
                                    <label class="flex items-center gap-2">
                                        <input type="checkbox" :value="d + 1" x-model="formulario.dias_seleccionados">
                                        <span x-text="dia"></span>
                                    </label>
                                </template>
                            </div>
                            <p id="error-dias_seleccionados" class="text-sm text-rose-700" role="alert"
                               x-show="errores.dias_seleccionados" x-text="errores.dias_seleccionados?.[0]"></p>
                        </div>

                        <template x-for="(bloque, i) in formulario.bloques_comunes" :key="i">
                            <div class="rounded-lg border border-slate-200 p-3">
                                <div class="grid grid-cols-2 gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                                    <label class="text-sm">
                                        <span class="etiqueta">Desde</span>
                                        <input type="time" class="campo" x-model="bloque.hora_inicio" :aria-invalid="Boolean(errores[`bloques_comunes.${i}.hora_inicio`])">
                                    </label>
                                    <label class="text-sm">
                                        <span class="etiqueta">Hasta</span>
                                        <input type="time" class="campo" x-model="bloque.hora_fin" :aria-invalid="Boolean(errores[`bloques_comunes.${i}.hora_fin`])">
                                    </label>
                                    <button type="button" class="boton-secundario col-span-2 sm:col-span-1" @click="quitarBloqueComun(i)"
                                            :aria-label="`Quitar bloque ${i + 1}`" x-show="formulario.bloques_comunes.length > 1">Quitar</button>
                                </div>
                                <template x-for="campo in ['hora_inicio', 'hora_fin']" :key="campo">
                                    <p class="mt-1 text-sm text-rose-700" role="alert" x-show="errores[`bloques_comunes.${i}.${campo}`]" x-text="errores[`bloques_comunes.${i}.${campo}`]?.[0]"></p>
                                </template>
                            </div>
                        </template>

                        <button type="button" class="boton-secundario" @click="agregarBloqueComun()">Agregar bloque</button>
                    </div>

                    <div class="space-y-3" x-show="formulario.modo_horario === 'personalizado'">
                        <p class="text-sm text-slate-600">Cada bloque puede tener un día y un horario distinto.</p>

                        <template x-for="(bloque, i) in formulario.horarios" :key="i">
                            <div class="rounded-lg border border-slate-200 p-3">
                                <div class="grid grid-cols-2 gap-3 sm:grid-cols-[1fr_1fr_1fr_auto] sm:items-end">
                                    <label class="col-span-2 text-sm sm:col-span-1">
                                        <span class="etiqueta">Día</span>
                                        <select class="campo" x-model="bloque.dia_semana">
                                            <template x-for="(dia, d) in dias" :key="d">
                                                <option :value="d + 1" :selected="Number(bloque.dia_semana) === d + 1" x-text="dia"></option>
                                            </template>
                                        </select>
                                    </label>
                                    <label class="text-sm">
                                        <span class="etiqueta">Desde</span>
                                        <input type="time" class="campo" x-model="bloque.hora_inicio" :aria-invalid="Boolean(errores[`horarios.${i}.hora_inicio`])">
                                    </label>
                                    <label class="text-sm">
                                        <span class="etiqueta">Hasta</span>
                                        <input type="time" class="campo" x-model="bloque.hora_fin" :aria-invalid="Boolean(errores[`horarios.${i}.hora_fin`])">
                                    </label>
                                    <button type="button" class="boton-secundario col-span-2 sm:col-span-1" @click="quitarBloque(i)" :aria-label="`Quitar horario ${i + 1}`">Quitar</button>
                                </div>
                                <template x-for="campo in ['dia_semana', 'hora_inicio', 'hora_fin']" :key="campo">
                                    <p class="mt-1 text-sm text-rose-700" role="alert" x-show="errores[`horarios.${i}.${campo}`]" x-text="errores[`horarios.${i}.${campo}`]?.[0]"></p>
                                </template>
                            </div>
                        </template>

                        <button type="button" class="boton-secundario" @click="agregarBloque()">Agregar horario</button>
                        <x-form-error campo="horarios" />
                    </div>
                </fieldset>

                <p class="alerta-error" role="alert" x-show="error" x-text="error"></p>

                <button type="submit" class="boton-primario" :disabled="enviando" x-text="enviando ? 'Creando…' : 'Crear tutor'">Crear tutor</button>
            </form>
        </x-card>

        <x-card titulo="Tutores registrados">
            <div class="mb-4 grid gap-3 sm:grid-cols-2 lg:max-w-xl">
                <label class="text-sm">
                    <span class="etiqueta">Tipo</span>
                    <select class="campo" x-model="filtros.tipo_especialista" @change="listar()">
                        <option value="">Todos</option>
                        <option value="academico">Tutor académico</option>
                        <option value="psicologo">Psicólogo</option>
                    </select>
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
            </div>

            <x-skeleton x-show="cargando && !tutores.length" />

            <div x-show="errorLista" class="space-y-3">
                <p class="alerta-error" role="alert" x-text="errorLista"></p>
                <button type="button" class="boton-secundario" @click="listar()">Reintentar</button>
            </div>

            <x-empty-state titulo="Sin tutores" x-show="!cargando && !errorLista && !tutores.length">
                No hay tutores que coincidan con los filtros.
            </x-empty-state>

            <div class="relative overflow-x-auto" x-show="tutores.length && !errorLista">
                <table class="tabla">
                    <caption>Tutores activos</caption>
                    <thead>
                        <tr><th scope="col">Nombre</th><th scope="col">Tipo</th><th scope="col">Escuela</th><th scope="col">Carga</th><th scope="col">Horarios</th><th scope="col">Cuenta</th></tr>
                    </thead>
                    <tbody>
                        <template x-for="tutor in tutores" :key="tutor.tutor_id">
                            <tr>
                                <td><span class="font-medium" x-text="tutor.nombre_completo"></span><span class="block text-slate-500" x-text="tutor.email"></span></td>
                                <td x-text="tutor.tipo_especialista === 'psicologo' ? 'Psicólogo' : 'Académico'"></td>
                                <td x-text="tutor.escuela || '—'"></td>
                                <td class="whitespace-nowrap">
                                    <span x-text="`${tutor.carga_actual} / ${tutor.capacidad_maxima}`"></span>
                                    <span class="block text-slate-500" x-show="!tutor.disponible">Sin cupo</span>
                                </td>
                                <td class="whitespace-nowrap">
                                    <span x-show="!tutor.horarios.length">Sin horarios</span>
                                    <template x-for="(h, i) in tutor.horarios" :key="i">
                                        <span class="block" x-text="`${$formato.nombreDia(h.dia_semana)} ${h.hora_inicio}–${h.hora_fin}`"></span>
                                    </template>
                                </td>
                                <td>
                                    <x-badge valor="tutor.estado_cuenta" />
                                    <button type="button" class="enlace mt-1 block whitespace-nowrap" x-show="tutor.estado_cuenta === 'pendiente_activacion'"
                                            :disabled="reenviando === tutor.tutor_id" @click="reenviar(tutor)">Reenviar activación</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
@endsection
