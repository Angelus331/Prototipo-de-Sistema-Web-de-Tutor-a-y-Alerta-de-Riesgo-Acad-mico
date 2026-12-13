@extends('layouts.app', ['rol' => 'bienestar', 'titulo' => 'Inicio'])

@section('contenido')
    <div x-data="bienestarDashboard" class="space-y-6">
        <div class="rounded-2xl bg-gradient-to-r from-[#0F2A4A] to-[#163A63] px-6 py-5 text-white shadow-sm">
            <p class="text-xs font-semibold tracking-wider text-amber-300 uppercase">Dirección de Bienestar Universitario</p>
            <h1 class="mt-1 text-2xl font-bold">Panel de Bienestar</h1>
            <p class="mt-1 text-sm text-slate-200">Indicadores acumulados de detección temprana, asignación tutorial y seguimiento.</p>
        </div>

        <x-skeleton x-show="cargando" />

        <div x-show="error" class="space-y-3">
            <p class="alerta-error" role="alert" x-text="error"></p>
            <button type="button" class="boton-secundario" @click="cargar()">Reintentar</button>
        </div>

        <template x-if="!cargando && !error">
            <div class="space-y-6">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    <x-stat-card titulo="Evaluaciones" valor="$formato.numero(kpis.total_evaluados)" acento="navy" />
                    <x-stat-card titulo="Evaluaciones en riesgo" valor="$formato.numero(kpis.total_en_riesgo)" acento="rose" />
                    <x-stat-card titulo="Cuentas creadas" valor="$formato.numero(cuentasCreadas)" acento="royal" />
                    <x-stat-card titulo="Cargas procesadas" valor="$formato.numero(cargasProcesadas)" acento="gold" />
                    <x-stat-card titulo="Cobertura tutorial" valor="$formato.porcentaje(kpis.tasa_cobertura_tutorial)" acento="emerald" />
                </div>

                <x-empty-state titulo="Todavía no hay cargas" x-show="cargas.length === 0">
                    Sube un CSV para detectar estudiantes en riesgo y asignar tutores automáticamente.
                </x-empty-state>

                <x-card titulo="Accesos rápidos">
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('bienestar.cargas') }}" class="boton-primario">+ Nueva carga CSV</a>
                        <a href="{{ route('bienestar.tutores') }}" class="boton-secundario">Tutores</a>
                        <a href="{{ route('bienestar.asignaciones') }}" class="boton-secundario">Asignaciones</a>
                        <a href="{{ route('bienestar.citas') }}" class="boton-secundario">Citas</a>
                        <a href="{{ route('bienestar.reportes') }}" class="boton-secundario">Reportes</a>
                        <a href="{{ route('bienestar.auditoria') }}" class="boton-secundario">Auditoría</a>
                        <a href="{{ route('bienestar.configuracion') }}" class="boton-secundario">Configuración</a>
                    </div>
                </x-card>
            </div>
        </template>
    </div>
@endsection
