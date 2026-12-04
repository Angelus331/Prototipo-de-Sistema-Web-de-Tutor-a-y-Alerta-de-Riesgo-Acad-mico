@extends('layouts.app', ['rol' => 'tutor', 'titulo' => 'Inicio'])

@section('contenido')
    <div x-data="tutorEstudiantes" class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold" x-text="$store.auth.user?.tipo_especialista === 'psicologo' ? 'Panel de psicología' : 'Panel del tutor'">Panel del tutor</h1>
            <p class="text-sm text-slate-600" x-show="$store.auth.user?.tipo_especialista === 'psicologo'">Estudiantes con citas psicológicas contigo.</p>
        </div>

        <x-skeleton x-show="cargando" />

        <div x-show="error" class="space-y-3">
            <p class="alerta-error" role="alert" x-text="error"></p>
            <button type="button" class="boton-secundario" @click="cargar()">Reintentar</button>
        </div>

        <template x-if="!cargando && !error && kpis">
            <div class="space-y-6">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <x-stat-card titulo="Estudiantes" valor="$formato.numero(kpis.total_asignados)" />
                    <x-stat-card titulo="Riesgo alto" valor="$formato.numero(kpis.riesgo_alto)" />
                    <x-stat-card titulo="Riesgo medio" valor="$formato.numero(kpis.riesgo_medio)" />
                    <x-stat-card titulo="Sesiones del mes" valor="$formato.numero(kpis.sesiones_mes)" />
                </div>

                @include('app.partials.tutor.tabla-estudiantes')
            </div>
        </template>
    </div>
@endsection
