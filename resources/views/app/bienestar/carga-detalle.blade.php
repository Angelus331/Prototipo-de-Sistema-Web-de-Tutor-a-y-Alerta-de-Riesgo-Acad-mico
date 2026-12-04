@extends('layouts.app', ['rol' => 'bienestar', 'titulo' => 'Detalle de carga'])

@section('contenido')
    <div x-data="bienestarCargaDetalle({{ (int) $carga }})" class="space-y-6">
        <a href="{{ route('bienestar.cargas') }}" class="enlace text-sm">← Volver a las cargas</a>
        <h1 class="text-2xl font-bold">Carga #{{ (int) $carga }}</h1>

        <x-skeleton x-show="cargando" />

        <x-empty-state titulo="Carga no encontrada" x-show="noEncontrada">Revisa el listado de cargas.</x-empty-state>

        <div x-show="error" class="space-y-3">
            <p class="alerta-error" role="alert" x-text="error"></p>
            <button type="button" class="boton-secundario" @click="cargar()">Reintentar</button>
        </div>

        <template x-if="carga && !cargando">
            <div class="space-y-6">
                <div class="flex flex-wrap items-center gap-3 text-sm text-slate-600">
                    <x-badge valor="carga.estado" />
                    <span>Semestre <strong x-text="carga.semestre"></strong></span>
                    <span x-text="carga.nombre_archivo"></span>
                    <span x-text="$formato.fechaHora(carga.created_at)"></span>
                </div>

                <p class="alerta-aviso" x-show="carga.estado === 'procesando'">La carga no terminó de procesarse; sus totales pueden estar incompletos.</p>

                <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                    <x-stat-card titulo="Filas" valor="carga.resumen.total_filas" />
                    <x-stat-card titulo="Válidas" valor="carga.resumen.total_validos" />
                    <x-stat-card titulo="Rechazadas" valor="carga.resumen.total_rechazados" />
                    <x-stat-card titulo="Cuentas creadas" valor="carga.resumen.total_cuentas_creadas" />
                    <x-stat-card titulo="Riesgo alto" valor="niveles.alto" />
                    <x-stat-card titulo="Riesgo medio" valor="niveles.medio" />
                    <x-stat-card titulo="Riesgo bajo" valor="niveles.bajo" />
                    <x-stat-card titulo="Aprobados omitidos" valor="carga.resumen.total_aprobados_omitidos" />
                </div>

                @include('app.bienestar.partials.resumen-escuelas', ['escuelas' => 'carga.resumen_escuelas', 'rechazados' => 'carga.registros_rechazados'])
            </div>
        </template>
    </div>
@endsection
