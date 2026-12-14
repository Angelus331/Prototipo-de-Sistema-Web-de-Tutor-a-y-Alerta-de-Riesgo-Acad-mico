{{-- Solo agregados: aquí no se muestra ningún dato individual ni clínico. --}}
<div x-data="reportes" class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-[#0F2A4A]">{{ $titulo }}</h1>
            <p class="text-sm text-slate-600">Consolidado institucional por facultad y escuela profesional (RF06).</p>
        </div>

        <div class="no-imprimir flex flex-wrap items-end gap-3">
            <label class="text-sm">
                <span class="etiqueta">Semestre</span>
                <select class="campo" x-model="semestre" @change="cargar()">
                    <option value="">Todos</option>
                    <template x-for="opcion in semestres" :key="opcion">
                        <option :value="opcion" x-text="opcion"></option>
                    </template>
                </select>
            </label>
            <button type="button" class="boton-secundario" @click="exportarCsv()" :disabled="exportando || !hayDatos"
                    x-text="exportando ? 'Exportando…' : '⬇ Exportar CSV'">⬇ Exportar CSV</button>
            <button type="button" class="boton-primario" @click="imprimirPdf()" :disabled="!hayDatos">🖨 Imprimir / PDF</button>
        </div>
    </div>

    <x-skeleton x-show="cargando" />

    <div x-show="error" class="space-y-3">
        <p class="alerta-error" role="alert" x-text="error"></p>
        <button type="button" class="boton-secundario" @click="cargar()">Reintentar</button>
    </div>

    <template x-if="!cargando && !error && kpis">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <x-stat-card titulo="Total evaluados" titulo-dinamico="semestre ? 'Total evaluados' : 'Evaluaciones'" valor="$formato.numero(kpis.total_evaluados)" acento="navy" />
            <x-stat-card titulo="En riesgo medio o alto" titulo-dinamico="semestre ? 'En riesgo medio o alto' : 'Evaluaciones en riesgo'" valor="$formato.numero(kpis.total_en_riesgo)" acento="rose" />
            <x-stat-card titulo="Porcentaje de riesgo" valor="$formato.porcentaje(kpis.porcentaje_riesgo)" acento="gold" />
            <x-stat-card titulo="Citas atendidas" valor="$formato.numero(kpis.citas_atendidas)" acento="royal" />
            <x-stat-card titulo="Cobertura tutorial" valor="$formato.porcentaje(kpis.tasa_cobertura_tutorial)" acento="emerald" />
        </div>
    </template>

    <x-empty-state titulo="Sin datos" x-show="!cargando && !error && !hayDatos">
        No hay evaluaciones para el semestre elegido.
    </x-empty-state>

    <div class="space-y-6" x-show="!cargando && !error && hayDatos">
        <x-card titulo="Riesgo por facultad">
            <div class="relative h-80">
                <canvas x-ref="facultad" role="img" aria-label="Estudiantes por nivel de riesgo en cada facultad. Los valores están en la tabla siguiente."></canvas>
            </div>
            <div class="relative mt-4 overflow-x-auto">
                @include('app.partials.tabla-riesgo', ['filas' => 'porFacultad', 'campo' => 'facultad', 'encabezado' => 'Facultad'])
            </div>
        </x-card>

        <x-card titulo="Riesgo por escuela profesional">
            <div class="relative" :style="`height: ${Math.max(220, porEscuela.length * 48 + 80)}px`">
                <canvas x-ref="escuela" role="img" aria-label="Estudiantes por nivel de riesgo en cada escuela. Los valores están en la tabla siguiente."></canvas>
            </div>
            <div class="relative mt-4 overflow-x-auto">
                @include('app.partials.tabla-riesgo', ['filas' => 'porEscuela', 'campo' => 'escuela', 'encabezado' => 'Escuela'])
            </div>
        </x-card>

        <p class="text-xs text-slate-500">
            Indicadores, gráficos y tablas usan la carga completada más reciente de cada escuela y semestre. El riesgo bajo solo existe como conteo agregado.
            <span x-show="!semestre">Con «Todos» se suman los semestres: un estudiante cuenta una vez en cada uno.</span>
        </p>
    </div>
</div>
