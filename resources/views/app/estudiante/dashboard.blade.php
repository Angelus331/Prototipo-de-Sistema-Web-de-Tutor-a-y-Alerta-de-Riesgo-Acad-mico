@extends('layouts.app', ['rol' => 'estudiante', 'titulo' => 'Inicio'])

@section('contenido')
    <div x-data="estudianteDashboard" class="space-y-6">
        <h1 class="text-2xl font-bold">Mi seguimiento</h1>

        <x-skeleton x-show="cargando" />

        <div x-show="error" class="space-y-3">
            <p class="alerta-error" role="alert" x-text="error"></p>
            <button type="button" class="boton-secundario" @click="cargar()">Reintentar</button>
        </div>

        <template x-if="!cargando && !error && resumen">
            <div class="space-y-6">
                <p class="text-sm text-slate-600"
                   x-text="[resumen.estudiante.codigo_estudiante, resumen.estudiante.escuela].filter(Boolean).join(' · ')"></p>

                <x-empty-state titulo="Sin evaluación registrada" x-show="!resumen.riesgo">
                    Todavía no hay una evaluación académica a tu nombre.
                </x-empty-state>

                <template x-if="resumen.riesgo">
                    <div class="space-y-6">
                        <div class="grid gap-4 sm:grid-cols-3">
                            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                                <p class="mb-2 text-sm text-slate-600">Nivel de riesgo · <span x-text="resumen.riesgo.semestre"></span></p>
                                <x-badge valor="resumen.riesgo.nivel_riesgo" />
                            </div>
                            <x-stat-card titulo="Promedio" valor="$formato.numero(resumen.riesgo.promedio_nota, 2)" />
                            <x-stat-card titulo="Asistencia" valor="$formato.porcentaje(resumen.riesgo.porcentaje_asistencia)" />
                        </div>

                        <x-card titulo="Qué conviene mejorar" x-show="resumen.riesgo.motivos.length">
                            <ul class="list-disc space-y-1 pl-5 text-sm">
                                <template x-for="motivo in resumen.riesgo.motivos" :key="motivo">
                                    <li x-text="motivo"></li>
                                </template>
                            </ul>
                        </x-card>
                    </div>
                </template>

                <div class="grid gap-6 lg:grid-cols-2">
                    <x-card titulo="Mi tutor">
                        <p class="font-semibold" x-show="resumen.tutor_asignado" x-text="resumen.tutor_asignado?.nombre_completo"></p>
                        <p class="text-sm text-slate-600" x-show="!resumen.tutor_asignado">Aún no tienes un tutor asignado.</p>
                    </x-card>

                    <x-card titulo="Próximas citas">
                        <p class="text-sm text-slate-600" x-show="!proximas.length">No tienes citas próximas.</p>
                        <ul class="divide-y divide-slate-100 text-sm">
                            <template x-for="cita in proximas.slice(0, 3)" :key="cita.cita_id">
                                <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                    <div>
                                        <p class="font-medium" x-text="`${$formato.fecha(cita.fecha)}, ${cita.hora_inicio}–${cita.hora_fin}`"></p>
                                        <p class="text-slate-600" x-text="cita.tutor?.nombre_completo"></p>
                                    </div>
                                    <x-badge valor="cita.estado" />
                                </li>
                            </template>
                        </ul>
                    </x-card>
                </div>

                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('estudiante.citas') }}" class="boton-primario">Ver y agendar citas</a>
                    <a href="{{ route('estudiante.simulador') }}" class="boton-secundario">Simulador e historial</a>
                </div>
            </div>
        </template>
    </div>
@endsection
