@extends('layouts.app', ['rol' => 'bienestar', 'titulo' => 'Inicio'])

@section('contenido')
    <div x-data="bienestarDashboard" class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold">Panel de Bienestar</h1>
            <p class="text-sm text-slate-600">Indicadores acumulados de todos los semestres.</p>
        </div>

        <x-skeleton x-show="cargando" />

        <div x-show="error" class="space-y-3">
            <p class="alerta-error" role="alert" x-text="error"></p>
            <button type="button" class="boton-secundario" @click="cargar()">Reintentar</button>
        </div>

        <template x-if="!cargando && !error">
            <div class="space-y-6">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    <x-stat-card titulo="Total evaluados" valor="$formato.numero(kpis.total_evaluados)" />
                    <x-stat-card titulo="En riesgo medio o alto" valor="$formato.numero(kpis.total_en_riesgo)" />
                    <x-stat-card titulo="Cuentas creadas" valor="$formato.numero(cuentasCreadas)" />
                    <x-stat-card titulo="Cargas procesadas" valor="$formato.numero(cargasProcesadas)" />
                    <x-stat-card titulo="Cobertura tutorial" valor="$formato.porcentaje(kpis.tasa_cobertura_tutorial)" />
                </div>

                <x-empty-state titulo="Todavía no hay cargas" x-show="cargas.length === 0">
                    Sube un CSV para detectar estudiantes en riesgo.
                </x-empty-state>

                <x-card titulo="Accesos rápidos">
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('bienestar.cargas') }}" class="boton-primario">Nueva carga</a>
                        <a href="{{ route('bienestar.tutores') }}" class="boton-secundario">Tutores</a>
                        <a href="{{ route('bienestar.asignaciones') }}" class="boton-secundario">Asignaciones</a>
                        <a href="{{ route('bienestar.citas') }}" class="boton-secundario">Citas</a>
                        <a href="{{ route('bienestar.configuracion') }}" class="boton-secundario">Configuración</a>
                    </div>
                </x-card>
            </div>
        </template>
    </div>
@endsection
