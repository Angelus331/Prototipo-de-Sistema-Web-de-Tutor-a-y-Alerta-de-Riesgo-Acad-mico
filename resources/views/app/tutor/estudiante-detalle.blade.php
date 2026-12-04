@extends('layouts.app', ['rol' => 'tutor', 'titulo' => 'Detalle del estudiante'])

@section('contenido')
    <div x-data="tutorEstudianteDetalle({{ (int) $estudiante }})" class="space-y-6">
        <a href="{{ route('tutor.estudiantes') }}" class="enlace text-sm">← Volver a mis estudiantes</a>

        <x-skeleton x-show="cargando" />

        <x-empty-state titulo="Estudiante no encontrado" x-show="noEncontrado">No figura entre tus estudiantes.</x-empty-state>

        <div x-show="error" class="space-y-3">
            <p class="alerta-error" role="alert" x-text="error"></p>
            <button type="button" class="boton-secundario" @click="cargar()">Reintentar</button>
        </div>

        <template x-if="estudiante && !cargando">
            <div class="space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 class="text-2xl font-bold" x-text="estudiante.nombre_completo"></h1>
                        <p class="mb-2 text-sm text-slate-600" x-text="estudiante.codigo_estudiante"></p>
                        <x-badge valor="estudiante.nivel_riesgo" />
                    </div>
                    <a class="boton-primario" :href="`/tutor/sesiones?estudiante=${estudiante.estudiante_id}`">Registrar sesión</a>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <x-stat-card titulo="Promedio" valor="$formato.numero(estudiante.promedio_nota, 2)" />
                    <x-stat-card titulo="Asistencia" valor="$formato.porcentaje(estudiante.porcentaje_asistencia)" />
                    <x-stat-card titulo="Última sesión" valor="$formato.fecha(estudiante.ultima_sesion)" />
                </div>

                @include('app.partials.tutor.historial')
            </div>
        </template>
    </div>
@endsection
