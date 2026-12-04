<div x-ref="formulario">
    <template x-if="formularioAbierto">
        <x-card>
            <h2 class="mb-4 text-lg font-semibold" x-text="enEdicion ? 'Reprogramar cita' : 'Nueva cita'"></h2>

            <div class="mb-4 space-y-3" x-show="errorOpciones">
                <p class="alerta-error" role="alert" x-text="errorOpciones"></p>
                <button type="button" class="boton-secundario" @click="cargarOpciones()">Reintentar</button>
            </div>

            <form @submit.prevent="guardar()" class="space-y-4" novalidate>
                <p class="text-sm text-slate-600" x-show="enEdicion">
                    Con <strong x-text="enEdicion?.tutor.nombre_completo"></strong>
                    @if ($rol === 'bienestar')
                        para <strong x-text="enEdicion?.estudiante.nombre_completo"></strong>
                    @endif
                </p>

                <div class="grid gap-4 sm:grid-cols-2" x-show="!enEdicion">
                    @if ($rol === 'bienestar')
                        <div>
                            <label for="estudiante_id" class="etiqueta">Estudiante</label>
                            <select id="estudiante_id" class="campo" x-model="formulario.estudiante_id"
                                    :aria-invalid="Boolean(errores.estudiante_id)" aria-describedby="error-estudiante_id">
                                <option value="">Elige un estudiante</option>
                                <template x-for="estudiante in estudiantes" :key="estudiante.id">
                                    <option :value="estudiante.id" x-text="`${estudiante.codigo_estudiante} · ${estudiante.nombre_completo}`"></option>
                                </template>
                            </select>
                            <p class="mt-1 text-xs text-slate-600">Se listan los estudiantes con asignación activa.</p>
                            <x-form-error campo="estudiante_id" />
                        </div>
                    @endif
                    <div>
                        <label for="tutor_id" class="etiqueta">Tutor o psicólogo</label>
                        <select id="tutor_id" class="campo" x-model="formulario.tutor_id" @change="consultarDisponibilidad()"
                                :aria-invalid="Boolean(errores.tutor_id)" aria-describedby="error-tutor_id">
                            <option value="">Elige un tutor</option>
                            <template x-for="tutor in tutores" :key="tutor.tutor_id">
                                <option :value="tutor.tutor_id" x-text="`${tutor.nombre_completo} · ${tutor.tipo_especialista === 'psicologo' ? 'Psicólogo' : 'Académico'}`"></option>
                            </template>
                        </select>
                        <p class="mt-1 text-xs text-slate-600" x-show="tipoCita" x-text="`Cita ${textoTipo(tipoCita).toLowerCase()}`"></p>
                        <x-form-error campo="tutor_id" />
                        <x-form-error campo="tipo_cita" />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="fecha" class="etiqueta">Fecha</label>
                        <input id="fecha" type="date" class="campo" :min="hoy" x-model="formulario.fecha" @change="consultarDisponibilidad()"
                               :aria-invalid="Boolean(errores.fecha)" aria-describedby="error-fecha">
                        <x-form-error campo="fecha" />
                    </div>
                    <div>
                        <label for="hora_inicio" class="etiqueta">Hora de inicio</label>
                        <input id="hora_inicio" type="time" class="campo" x-model="formulario.hora_inicio"
                               :aria-invalid="Boolean(errores.hora_inicio)" aria-describedby="error-hora_inicio">
                        <x-form-error campo="hora_inicio" />
                    </div>
                    <div>
                        <label for="hora_fin" class="etiqueta">Hora de fin</label>
                        <input id="hora_fin" type="time" class="campo" x-model="formulario.hora_fin"
                               :aria-invalid="Boolean(errores.hora_fin)" aria-describedby="error-hora_fin">
                        <x-form-error campo="hora_fin" />
                    </div>
                </div>

                <div class="rounded-lg bg-slate-50 p-4 text-sm" aria-live="polite">
                    <p class="font-semibold">Disponibilidad</p>
                    <p class="text-slate-600" x-show="!consultandoDisponibilidad && !disponibilidad && !errorDisponibilidad">Elige tutor y fecha para ver los horarios.</p>
                    <p class="text-slate-600" x-show="consultandoDisponibilidad">Consultando…</p>
                    <div x-show="errorDisponibilidad" class="space-y-2">
                        <p class="text-rose-700" role="alert" x-text="errorDisponibilidad"></p>
                        <button type="button" class="boton-secundario" @click="consultarDisponibilidad()">Reintentar</button>
                    </div>
                    <p class="text-amber-900" x-show="disponibilidad && !disponibilidad.horarios.length">El tutor no atiende ese día.</p>

                    <div class="mt-2 grid gap-3 sm:grid-cols-3" x-show="disponibilidad?.horarios.length">
                        @foreach ([
                            ['Horario de atención', '(disponibilidad?.horarios ?? [])', 'Sin atención'],
                            ['Ocupado', '(disponibilidad?.ocupados ?? [])', 'Nada ocupado'],
                            ['Libre', 'libres', 'Sin espacios libres'],
                        ] as [$nombre, $lista, $vacio])
                            <div>
                                <p class="text-slate-600">{{ $nombre }}</p>
                                <ul>
                                    <template x-for="(bloque, i) in {{ $lista }}" :key="i">
                                        <li class="font-medium" x-text="`${bloque.hora_inicio}–${bloque.hora_fin}`"></li>
                                    </template>
                                </ul>
                                <p x-show="!{{ $lista }}.length">{{ $vacio }}</p>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4" x-show="disponibilidad?.horarios.length">
                        <p class="text-slate-600">Turnos de 30 minutos (haz clic para elegir)</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <template x-for="turno in turnos" :key="turno.hora_inicio">
                                <button type="button" :class="esTurnoElegido(turno) ? 'boton-primario' : 'boton-secundario'"
                                        :aria-pressed="String(esTurnoElegido(turno))" @click="elegirTurno(turno)"
                                        x-text="`${turno.hora_inicio}–${turno.hora_fin}`"></button>
                            </template>
                        </div>
                        <p x-show="!turnos.length">No quedan turnos disponibles ese día.</p>
                    </div>
                </div>

                <div x-show="pideMotivo">
                    <label for="motivo_consulta" class="etiqueta">Motivo de la consulta (opcional)</label>
                    <textarea id="motivo_consulta" rows="2" maxlength="300" class="campo" x-model="formulario.motivo_consulta"
                              :aria-invalid="Boolean(errores.motivo_consulta)" aria-describedby="error-motivo_consulta"></textarea>
                    <x-form-error campo="motivo_consulta" />
                </div>

                <p class="alerta-error" role="alert" x-show="error" x-text="error"></p>

                <div class="flex flex-wrap gap-3">
                    <button type="submit" class="boton-primario" :disabled="enviando || consultandoDisponibilidad"
                            x-text="enviando ? 'Guardando…' : (enEdicion ? 'Reprogramar' : 'Agendar cita')"></button>
                    <button type="button" class="boton-secundario" @click="cerrarFormulario()">Cerrar</button>
                </div>
            </form>
        </x-card>
    </template>
</div>
