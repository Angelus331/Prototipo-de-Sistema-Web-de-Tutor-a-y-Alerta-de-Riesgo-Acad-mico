@extends('layouts.app', ['rol' => 'tutor', 'titulo' => 'Sesiones'])

@section('contenido')
    <div x-data="tutorSesiones" class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold">Sesiones de tutoría</h1>
            {{-- Solo el psicólogo registra sesiones confidenciales. --}}
            <span x-show="$store.auth.user?.tipo_especialista === 'psicologo'">@include('app.partials.tutor.confidencial')</span>
        </div>

        <x-skeleton x-show="cargando" />

        <div x-show="errorCarga" class="space-y-3">
            <p class="alerta-error" role="alert" x-text="errorCarga"></p>
            <button type="button" class="boton-secundario" @click="cargar()">Reintentar</button>
        </div>

        <x-empty-state titulo="Sin estudiantes" x-show="!cargando && !errorCarga && !estudiantes.length">
            Todavía no tienes estudiantes con quienes registrar sesiones.
        </x-empty-state>

        <div x-show="!cargando && !errorCarga && estudiantes.length" class="space-y-6">
            <x-card titulo="Registrar sesión">
                <ol class="mb-5 flex flex-wrap gap-4 text-sm">
                    <template x-for="(nombre, i) in pasos" :key="nombre">
                        <li class="flex items-center gap-2" :aria-current="paso === i + 1 ? 'step' : false"
                            :class="paso === i + 1 ? 'font-semibold text-sky-900' : 'text-slate-500'">
                            <span class="flex size-6 items-center justify-center rounded-full ring-1 ring-current ring-inset" x-text="paso > i + 1 ? '✓' : i + 1"></span>
                            <span x-text="nombre"></span>
                        </li>
                    </template>
                </ol>

                <form @submit.prevent="enviar()" novalidate class="space-y-4">
                    <div x-show="paso === 1" class="space-y-4">
                        <h3 class="sr-only" tabindex="-1" x-ref="titulo1">Paso 1: estudiante y cita</h3>
                        <div>
                            <label for="estudiante_id" class="etiqueta">Estudiante</label>
                            <select id="estudiante_id" class="campo" x-model="formulario.estudiante_id" @change="elegirEstudiante()"
                                    :aria-invalid="Boolean(errores.estudiante_id)" aria-describedby="error-estudiante_id">
                                <option value="">Elige un estudiante</option>
                                <template x-for="e in estudiantes" :key="e.estudiante_id">
                                    <option :value="e.estudiante_id" x-text="`${e.codigo_estudiante} · ${e.nombre_completo}`"></option>
                                </template>
                            </select>
                            <x-form-error campo="estudiante_id" />
                        </div>
                        <div>
                            <label for="cita_id" class="etiqueta">Cita (opcional)</label>
                            <select id="cita_id" class="campo" x-model="formulario.cita_id" @change="elegirCita()" :disabled="!formulario.estudiante_id"
                                    :aria-invalid="Boolean(errores.cita_id)" aria-describedby="error-cita_id ayuda-cita">
                                <option value="">Sin cita asociada</option>
                                <template x-for="cita in citasDisponibles()" :key="cita.cita_id">
                                    <option :value="cita.cita_id" x-text="textoCita(cita)"></option>
                                </template>
                            </select>
                            <p id="ayuda-cita" class="mt-1 text-sm text-slate-600">Se listan las citas abiertas hasta hoy. La cita elegida quedará como completada.</p>
                            <x-form-error campo="cita_id" />
                        </div>
                    </div>

                    <div x-show="paso === 2" class="space-y-4">
                        <h3 class="sr-only" tabindex="-1" x-ref="titulo2">Paso 2: contenido de la sesión</h3>
                        <fieldset>
                            <legend class="etiqueta">Resultado</legend>
                            <div class="flex flex-wrap gap-5">
                                <label class="inline-flex items-center gap-2 text-sm">
                                    <input type="radio" value="asistio" x-model="formulario.resultado">
                                    Asistió
                                </label>
                                <label class="inline-flex items-center gap-2 text-sm">
                                    <input type="radio" value="no_asistio" x-model="formulario.resultado">
                                    No asistió
                                </label>
                            </div>
                        </fieldset>

                        <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900" x-show="formulario.resultado === 'no_asistio'">
                            Se registrará la cita como “No asistió”. No necesitas completar observaciones ni compromisos.
                        </p>

                        <div class="sm:max-w-xs" x-show="formulario.resultado === 'asistio'">
                            <label for="fecha_sesion" class="etiqueta">Fecha de la sesión</label>
                            <input id="fecha_sesion" type="date" class="campo" :max="hoy" x-model="formulario.fecha_sesion"
                                   :aria-invalid="Boolean(errores.fecha_sesion)" aria-describedby="error-fecha_sesion">
                            <x-form-error campo="fecha_sesion" />
                        </div>
                        <div x-show="formulario.resultado === 'asistio'">
                            <label for="observaciones" class="etiqueta">Observaciones</label>
                            <textarea id="observaciones" rows="5" class="campo" autocomplete="off" x-model="formulario.observaciones"
                                      :aria-invalid="Boolean(errores.observaciones)" aria-describedby="error-observaciones"></textarea>
                            <x-form-error campo="observaciones" />
                        </div>
                        <div x-show="formulario.resultado === 'asistio'">
                            <label for="compromisos" class="etiqueta">Compromisos (opcional)</label>
                            <textarea id="compromisos" rows="3" class="campo" autocomplete="off" x-model="formulario.compromisos"
                                      :aria-invalid="Boolean(errores.compromisos)" aria-describedby="error-compromisos"></textarea>
                            <x-form-error campo="compromisos" />
                        </div>
                    </div>

                    <div x-show="paso === 3" class="space-y-3">
                        <h3 class="font-semibold" tabindex="-1" x-ref="titulo3">Revisa antes de confirmar</h3>
                        <dl class="grid gap-3 text-sm sm:grid-cols-2">
                            <div><dt class="text-slate-600">Estudiante</dt><dd class="font-medium" x-text="estudianteElegido()?.nombre_completo"></dd></div>
                            <div><dt class="text-slate-600">Cita</dt><dd class="font-medium" x-text="textoCita(citaElegida())"></dd></div>
                            <div><dt class="text-slate-600">Fecha de la sesión</dt><dd class="font-medium" x-text="$formato.fecha(formulario.fecha_sesion)"></dd></div>
                            <div><dt class="text-slate-600">Resultado</dt><dd class="font-medium" x-text="formulario.resultado === 'no_asistio' ? 'No asistió' : 'Asistió'"></dd></div>
                            <div class="sm:col-span-2" x-show="formulario.resultado === 'asistio'"><dt class="text-slate-600">Observaciones</dt><dd class="break-words whitespace-pre-line" x-text="formulario.observaciones"></dd></div>
                            <div class="sm:col-span-2" x-show="formulario.resultado === 'asistio'"><dt class="text-slate-600">Compromisos</dt><dd class="break-words whitespace-pre-line" x-text="formulario.compromisos.trim() || '—'"></dd></div>
                        </dl>
                    </div>

                    <p class="alerta-error" role="alert" x-show="error" x-text="error"></p>

                    <div class="flex flex-wrap gap-3">
                        <button type="button" class="boton-secundario" x-show="paso > 1" @click="anterior()" :disabled="enviando">Anterior</button>
                        <button type="submit" class="boton-primario" :disabled="enviando"
                                x-text="paso < 3 ? 'Siguiente' : (enviando ? 'Registrando…' : 'Confirmar y registrar')">Siguiente</button>
                    </div>
                </form>
            </x-card>

            <p class="text-sm text-slate-600" x-show="!estudianteHistorial">Elige un estudiante para ver su historial.</p>
            <div x-show="estudianteHistorial">
                @include('app.partials.tutor.historial')
            </div>
        </div>
    </div>
@endsection
