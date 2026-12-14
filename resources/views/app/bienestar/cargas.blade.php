@extends('layouts.app', ['rol' => 'bienestar', 'titulo' => 'Cargas de riesgo'])

@section('contenido')
    <div x-data="bienestarCargas" class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-[#0F2A4A]">Cargas de riesgo académico (RF01)</h1>
                <p class="text-sm text-slate-600">Importa notas y asistencias en CSV (separado por coma o punto y coma) para detectar riesgo, asignar tutores y enviar alertas.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" class="boton-secundario" @click="descargarPlantilla()">⬇ Descargar plantilla CSV</button>
                <button type="button" class="boton-secundario" @click="cargarEjemploTexto()">Pegar ejemplo rápido</button>
            </div>
        </div>

        <x-card titulo="Nueva carga masiva">
            <div class="alerta-aviso mb-5 space-y-1">
                <p>Solo se crean cuentas y se emiten alertas para estudiantes en riesgo <strong>medio o alto</strong>. Los alumnos regulares se contabilizan en reportes sin generar cuenta.</p>
                <p><strong>Cada carga reemplaza la anterior de esa escuela y semestre</strong> en los reportes institucionales.</p>
            </div>

            <form @submit.prevent="enviar()" class="space-y-5" novalidate>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="semestre" class="etiqueta">Semestre académico</label>
                        <input id="semestre" type="text" maxlength="10" class="campo" x-model="semestre"
                               :aria-invalid="Boolean(errores.semestre)" aria-describedby="error-semestre">
                        <x-form-error campo="semestre" />
                    </div>

                    <div>
                        <span class="etiqueta">Modalidad de ingreso</span>
                        <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-1 text-sm">
                            <button type="button" class="rounded-md px-3.5 py-1.5 font-medium transition"
                                    :class="modo === 'archivo' ? 'bg-white text-[#0F2A4A] shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                                    @click="modo = 'archivo'">Archivo CSV</button>
                            <button type="button" class="rounded-md px-3.5 py-1.5 font-medium transition"
                                    :class="modo === 'texto' ? 'bg-white text-[#0F2A4A] shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                                    @click="modo = 'texto'">Pegar CSV directo</button>
                        </div>
                    </div>
                </div>

                <div x-show="modo === 'archivo'">
                    <label for="archivo_csv" class="etiqueta">Archivo (.csv, máximo 2 MB)</label>
                    <div class="zona-drop" :class="{ 'activa': arrastrando }"
                         @dragover.prevent="arrastrando = true"
                         @dragleave.prevent="arrastrando = false"
                         @drop.prevent="soltar($event)">
                        <p class="text-sm font-semibold text-[#0F2A4A]">Arrastra y suelta tu archivo CSV aquí</p>
                        <p class="mt-1 text-xs text-slate-500">Soporta separador coma (,) o punto y coma (;) exportado desde Excel</p>
                        <label for="archivo_csv" class="boton-secundario mt-3 cursor-pointer">Seleccionar archivo</label>
                        <input id="archivo_csv" x-ref="archivo" type="file" accept=".csv" class="sr-only" @change="seleccionar($event)"
                               :aria-invalid="Boolean(errores.archivo_csv)" aria-describedby="error-archivo_csv">
                        <p class="mt-3 text-xs font-semibold text-emerald-700" x-show="archivo" x-text="archivo ? `Archivo listo: ${archivo.name}` : ''"></p>
                    </div>
                    <x-form-error campo="archivo_csv" />
                </div>

                <div x-show="modo === 'texto'">
                    <label for="csv_texto" class="etiqueta">Contenido CSV</label>
                    <textarea id="csv_texto" rows="6" class="campo font-mono text-xs" x-model="csvTexto"
                              placeholder="codigo_estudiante,nombres,apellidos,email,escuela_codigo,promedio_nota,porcentaje_asistencia"
                              :aria-invalid="Boolean(errores.csv_texto)" aria-describedby="error-csv_texto"></textarea>
                    <x-form-error campo="csv_texto" />
                </div>

                <p class="text-xs break-words text-slate-500">Columnas obligatorias: <code class="rounded bg-slate-100 px-1.5 py-0.5 text-slate-700">codigo_estudiante,nombres,apellidos,email,escuela_codigo,promedio_nota,porcentaje_asistencia</code></p>

                <p class="alerta-error" role="alert" x-show="error" x-text="error"></p>

                <button type="submit" class="boton-primario" :disabled="enviando" x-text="enviando ? 'Procesando y enviando alertas…' : 'Procesar carga masiva'">Procesar carga masiva</button>
            </form>
        </x-card>

        <div aria-live="polite">
            <template x-if="resultado">
                <div class="space-y-6">
                    <h2 class="text-xl font-bold text-[#0F2A4A]">Resultado de la carga</h2>
                    <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-5">
                        <x-stat-card titulo="Filas" valor="resultado.resumen.total_filas" acento="navy" />
                        <x-stat-card titulo="Válidas" valor="resultado.resumen.total_validos" acento="emerald" />
                        <x-stat-card titulo="Rechazadas" valor="resultado.resumen.total_rechazados" acento="gold" />
                        <x-stat-card titulo="Riesgo alto" valor="resultado.resumen.alto" acento="rose" />
                        <x-stat-card titulo="Riesgo medio" valor="resultado.resumen.medio" acento="gold" />
                        <x-stat-card titulo="Riesgo bajo" valor="resultado.resumen.bajo" acento="emerald" />
                        <x-stat-card titulo="Alertas enviadas" valor="resultado.alertas_enviadas" acento="royal" />
                        <x-stat-card titulo="Cuentas creadas" valor="resultado.resumen.total_cuentas_creadas" acento="navy" />
                        <x-stat-card titulo="Asignaciones automáticas" valor="resultado.asignaciones_automaticas_creadas" acento="royal" />
                    </div>
                    @include('app.bienestar.partials.resumen-escuelas', ['escuelas' => 'resultado.resumen_escuelas', 'rechazados' => 'resultado.registros_rechazados'])
                </div>
            </template>
        </div>

        <x-card titulo="Historial de cargas">
            <x-skeleton x-show="cargandoLista && !cargas.length" />

            <div x-show="errorLista" class="space-y-3">
                <p class="alerta-error" role="alert" x-text="errorLista"></p>
                <button type="button" class="boton-secundario" @click="listar()">Reintentar</button>
            </div>

            <x-empty-state titulo="Sin cargas" x-show="!cargandoLista && !errorLista && !cargas.length">
                Las cargas que proceses aparecerán aquí.
            </x-empty-state>

            <div class="relative overflow-x-auto" x-show="cargas.length">
                <table class="tabla">
                    <caption>Cargas procesadas</caption>
                    <thead>
                        <tr><th scope="col">Fecha</th><th scope="col">Semestre</th><th scope="col">Archivo</th><th scope="col">Estado</th><th scope="col">Filas</th><th scope="col">Cuentas</th><th scope="col"><span class="sr-only">Acciones</span></th></tr>
                    </thead>
                    <tbody>
                        <template x-for="carga in cargas" :key="carga.carga_id">
                            <tr>
                                <td class="whitespace-nowrap" x-text="$formato.fechaHora(carga.created_at)"></td>
                                <td x-text="carga.semestre"></td>
                                <td x-text="carga.nombre_archivo"></td>
                                <td><x-badge valor="carga.estado" /></td>
                                <td x-text="carga.resumen.total_filas"></td>
                                <td x-text="carga.resumen.total_cuentas_creadas"></td>
                                <td><a class="enlace whitespace-nowrap" :href="`/bienestar/cargas/${carga.carga_id}`">Ver detalle</a></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
@endsection
