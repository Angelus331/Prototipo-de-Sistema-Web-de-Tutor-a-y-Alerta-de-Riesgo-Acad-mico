@extends('layouts.app', ['rol' => 'bienestar', 'titulo' => 'Cargas de riesgo'])

@section('contenido')
    <div x-data="bienestarCargas" class="space-y-6">
        <h1 class="text-2xl font-bold">Cargas de riesgo académico</h1>

        <x-card titulo="Nueva carga">
            <div class="alerta-aviso mb-4 space-y-1">
                <p>Solo se crean cuentas para estudiantes en riesgo <strong>medio o alto</strong>.</p>
                <p><strong>Cada carga reemplaza la anterior de esa escuela y semestre</strong> en los reportes: sube siempre la lista completa de cada escuela incluida.</p>
                <p>Usa únicamente datos ficticios: no subas CSV reales de la institución.</p>
            </div>

            <form @submit.prevent="enviar()" class="space-y-4" novalidate>
                <div class="max-w-xs">
                    <label for="semestre" class="etiqueta">Semestre</label>
                    <input id="semestre" type="text" maxlength="10" class="campo" x-model="semestre"
                           :aria-invalid="Boolean(errores.semestre)" aria-describedby="error-semestre">
                    <x-form-error campo="semestre" />
                </div>

                <fieldset class="flex flex-wrap gap-4 text-sm">
                    <legend class="etiqueta">Origen de los datos</legend>
                    <label class="flex items-center gap-2"><input type="radio" value="archivo" x-model="modo"> Archivo CSV</label>
                    <label class="flex items-center gap-2"><input type="radio" value="texto" x-model="modo"> Pegar texto (prueba)</label>
                </fieldset>

                <div x-show="modo === 'archivo'">
                    <label for="archivo_csv" class="etiqueta">Archivo (.csv, máximo 2 MB)</label>
                    <input id="archivo_csv" x-ref="archivo" type="file" accept=".csv" class="campo" @change="seleccionar($event)"
                           :aria-invalid="Boolean(errores.archivo_csv)" aria-describedby="error-archivo_csv">
                    <x-form-error campo="archivo_csv" />
                </div>

                <div x-show="modo === 'texto'">
                    <label for="csv_texto" class="etiqueta">Contenido CSV</label>
                    <textarea id="csv_texto" rows="6" class="campo font-mono" x-model="csvTexto"
                              :aria-invalid="Boolean(errores.csv_texto)" aria-describedby="error-csv_texto"></textarea>
                    <x-form-error campo="csv_texto" />
                </div>

                <p class="text-xs break-words text-slate-600">Columnas: <code>codigo_estudiante,nombres,apellidos,email,escuela_codigo,promedio_nota,porcentaje_asistencia</code></p>

                <p class="alerta-error" role="alert" x-show="error" x-text="error"></p>

                <button type="submit" class="boton-primario" :disabled="enviando" x-text="enviando ? 'Procesando…' : 'Procesar carga'">Procesar carga</button>
            </form>
        </x-card>

        <div aria-live="polite">
            <template x-if="resultado">
                <div class="space-y-6">
                    <h2 class="text-xl font-bold">Resultado de la carga</h2>
                    <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-5">
                        <x-stat-card titulo="Filas" valor="resultado.resumen.total_filas" />
                        <x-stat-card titulo="Válidas" valor="resultado.resumen.total_validos" />
                        <x-stat-card titulo="Rechazadas" valor="resultado.resumen.total_rechazados" />
                        <x-stat-card titulo="Riesgo alto" valor="resultado.resumen.alto" />
                        <x-stat-card titulo="Riesgo medio" valor="resultado.resumen.medio" />
                        <x-stat-card titulo="Riesgo bajo" valor="resultado.resumen.bajo" />
                        <x-stat-card titulo="Aprobados omitidos" valor="resultado.resumen.total_aprobados_omitidos" />
                        <x-stat-card titulo="Cuentas creadas" valor="resultado.resumen.total_cuentas_creadas" />
                        <x-stat-card titulo="Asignaciones automáticas" valor="resultado.asignaciones_automaticas_creadas" />
                    </div>
                    @include('app.bienestar.partials.resumen-escuelas', ['escuelas' => 'resultado.resumen_escuelas', 'rechazados' => 'resultado.registros_rechazados'])
                </div>
            </template>
        </div>

        <x-card titulo="Cargas anteriores">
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
