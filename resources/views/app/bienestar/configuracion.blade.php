@extends('layouts.app', ['rol' => 'bienestar', 'titulo' => 'Configuración'])

@section('contenido')
    <div x-data="bienestarConfiguracion" class="max-w-2xl space-y-6">
        <div>
            <h1 class="text-2xl font-bold">Umbrales de riesgo</h1>
            <p class="text-sm text-slate-600">Los cambios se aplican a las cargas que proceses desde ahora; las evaluaciones anteriores no se recalculan.</p>
        </div>

        <x-skeleton x-show="cargando" :lineas="4" />

        <p class="alerta-error" role="alert" x-show="error" x-text="error"></p>
        <button type="button" class="boton-secundario" x-show="error && !valores" @click="cargar()">Reintentar</button>

        <template x-if="valores">
            <form @submit.prevent="revisar()" novalidate>
                <x-card>
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ([
                            'nota_umbral_riesgo' => ['Nota de riesgo', 'Riesgo medio si la nota es menor.', 20],
                            'nota_umbral_critico' => ['Nota crítica', 'Riesgo alto si la nota es menor.', 20],
                            'asistencia_umbral_riesgo' => ['Asistencia de riesgo (%)', 'Riesgo medio si la asistencia es menor.', 100],
                            'asistencia_umbral_critico' => ['Asistencia crítica (%)', 'Riesgo alto si la asistencia es menor.', 100],
                        ] as $clave => [$nombre, $ayuda, $maximo])
                            <div>
                                <label for="{{ $clave }}" class="etiqueta">{{ $nombre }}</label>
                                <input id="{{ $clave }}" type="number" inputmode="decimal" min="0" max="{{ $maximo }}" step="0.01" class="campo"
                                       x-model="valores.{{ $clave }}" :aria-invalid="Boolean(errores.{{ $clave }})"
                                       aria-describedby="ayuda-{{ $clave }} error-{{ $clave }}">
                                <p id="ayuda-{{ $clave }}" class="mt-1 text-xs text-slate-500">{{ $ayuda }}</p>
                                <x-form-error :campo="$clave" />
                            </div>
                        @endforeach
                    </div>
                    <button type="submit" class="boton-primario mt-5" :disabled="guardando">Guardar cambios</button>
                </x-card>
            </form>
        </template>

        <x-modal abierto="confirmando" titulo="Confirmar nuevos umbrales">
            <p class="text-sm text-slate-700">Estos valores cambiarán cómo se clasifica el riesgo en las próximas cargas.</p>
            <div class="mt-5 flex justify-end gap-3">
                <button type="button" class="boton-secundario" @click="confirmando = false">Cancelar</button>
                <button type="button" class="boton-primario" @click="guardar()" :disabled="guardando"
                        x-text="guardando ? 'Guardando…' : 'Confirmar'">Confirmar</button>
            </div>
        </x-modal>
    </div>
@endsection
