@extends('layouts.app', ['rol' => 'estudiante', 'titulo' => 'Inicio'])

@section('contenido')
    <div x-data="estudianteDashboard" class="space-y-6">
        <div class="rounded-2xl bg-gradient-to-r from-[#0F2A4A] to-[#163A63] px-6 py-5 text-white shadow-sm">
            <p class="text-xs font-semibold tracking-wider text-amber-300 uppercase">Seguimiento académico personal</p>
            <h1 class="mt-1 text-2xl font-bold" x-text="resumen ? `Hola, ${resumen.estudiante.nombre_completo}` : 'Mi seguimiento'">Mi seguimiento</h1>
            <p class="mt-1 text-sm text-slate-200" x-show="resumen"
               x-text="resumen ? [resumen.estudiante.codigo_estudiante, resumen.estudiante.escuela].filter(Boolean).join(' · ') : ''"></p>
        </div>

        <x-skeleton x-show="cargando" />

        <div x-show="error" class="space-y-3">
            <p class="alerta-error" role="alert" x-text="error"></p>
            <button type="button" class="boton-secundario" @click="cargar()">Reintentar</button>
        </div>

        <template x-if="!cargando && !error && resumen">
            <div class="space-y-6">
                <x-empty-state titulo="Sin evaluación registrada" x-show="!resumen.riesgo">
                    Todavía no hay una evaluación académica a tu nombre. Puedes proyectar tus notas en el simulador.
                </x-empty-state>

                <template x-if="resumen.riesgo">
                    <div class="space-y-5">
                        <div class="grid gap-4 md:grid-cols-3">
                            <div class="rounded-xl border border-slate-200 border-t-4 border-t-[#0F2A4A] bg-white p-4 shadow-2xs">
                                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Nivel de riesgo · <span x-text="resumen.riesgo.semestre"></span></p>
                                <div class="mt-2.5">
                                    <x-badge valor="resumen.riesgo.nivel_riesgo" />
                                </div>
                            </div>

                            <div class="rounded-xl border border-slate-200 border-t-4 border-t-[#1D4ED8] bg-white p-4 shadow-2xs">
                                <div class="flex items-baseline justify-between">
                                    <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Promedio</p>
                                    <p class="text-2xl font-bold text-[#0F2A4A]" x-text="$formato.numero(resumen.riesgo.promedio_nota, 2)"></p>
                                </div>
                                <div class="relative mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full transition-all"
                                         :class="resumen.riesgo.promedio_nota < 11 ? 'bg-rose-600' : 'bg-emerald-600'"
                                         :style="`width: ${Math.min(100, Math.max(0, (resumen.riesgo.promedio_nota / 20) * 100))}%`"></div>
                                    <div class="absolute inset-y-0 left-[55%] w-0.5 bg-slate-800/60" title="Umbral aprobatorio 11.0"></div>
                                </div>
                                <p class="mt-1 text-[11px] text-slate-500">Umbral aprobatorio: 11.00 / 20</p>
                            </div>

                            <div class="rounded-xl border border-slate-200 border-t-4 border-t-[#D97706] bg-white p-4 shadow-2xs">
                                <div class="flex items-baseline justify-between">
                                    <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Asistencia</p>
                                    <p class="text-2xl font-bold text-[#0F2A4A]" x-text="$formato.porcentaje(resumen.riesgo.porcentaje_asistencia)"></p>
                                </div>
                                <div class="relative mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full transition-all"
                                         :class="resumen.riesgo.porcentaje_asistencia < 85 ? 'bg-amber-500' : 'bg-emerald-600'"
                                         :style="`width: ${Math.min(100, Math.max(0, resumen.riesgo.porcentaje_asistencia))}%`"></div>
                                    <div class="absolute inset-y-0 left-[85%] w-0.5 bg-slate-800/60" title="Umbral mínimo 85%"></div>
                                </div>
                                <p class="mt-1 text-[11px] text-slate-500">Asistencia mínima recomendada: 85%</p>
                            </div>
                        </div>

                        <x-card titulo="Aspectos prioritarios a reforzar" x-show="resumen.riesgo.motivos.length">
                            <ul class="list-disc space-y-1 pl-5 text-sm text-slate-700">
                                <template x-for="motivo in resumen.riesgo.motivos" :key="motivo">
                                    <li x-text="motivo"></li>
                                </template>
                            </ul>
                        </x-card>
                    </div>
                </template>

                <div class="grid gap-6 lg:grid-cols-2">
                    <x-card titulo="Tu tutor asignado">
                        <template x-if="resumen.tutor_asignado">
                            <div class="flex flex-wrap items-center justify-between gap-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex size-11 items-center justify-center rounded-full bg-[#0F2A4A] text-sm font-bold text-amber-300"
                                         x-text="(resumen.tutor_asignado.nombre_completo || 'TU').split(' ').slice(0, 2).map(p => p[0]).join('').toUpperCase()"></div>
                                    <div>
                                        <p class="font-bold text-[#0F2A4A]" x-text="resumen.tutor_asignado.nombre_completo"></p>
                                        <p class="text-xs text-slate-500 capitalize" x-text="`Tutor ${resumen.tutor_asignado.tipo_especialista}`"></p>
                                    </div>
                                </div>
                                <a href="{{ route('estudiante.citas') }}" class="boton-primario text-xs">Reservar cita</a>
                            </div>
                        </template>
                        <p class="text-sm text-slate-600" x-show="!resumen.tutor_asignado">Aún no tienes un tutor asignado. Bienestar gestionará tu vinculación si es necesaria.</p>
                    </x-card>

                    <x-card titulo="Próximas citas">
                        <p class="text-sm text-slate-600" x-show="!proximas.length">No tienes citas próximas agendadas.</p>
                        <ul class="divide-y divide-slate-100 text-sm">
                            <template x-for="cita in proximas.slice(0, 3)" :key="cita.cita_id">
                                <li class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                                    <div>
                                        <p class="font-semibold text-[#0F2A4A]" x-text="`${$formato.fecha(cita.fecha)}, ${cita.hora_inicio}–${cita.hora_fin}`"></p>
                                        <p class="text-xs text-slate-600" x-text="cita.tutor?.nombre_completo"></p>
                                    </div>
                                    <x-badge valor="cita.estado" />
                                </li>
                            </template>
                        </ul>
                    </x-card>
                </div>

                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('estudiante.citas') }}" class="boton-primario">Ver y agendar citas</a>
                    <a href="{{ route('estudiante.simulador') }}" class="boton-secundario">Abrir simulador de notas</a>
                </div>
            </div>
        </template>
    </div>
@endsection
