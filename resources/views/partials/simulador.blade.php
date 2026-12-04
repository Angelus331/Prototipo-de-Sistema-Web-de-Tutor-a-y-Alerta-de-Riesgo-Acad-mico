{{-- Formulario del simulador. `$autenticado` habilita el guardado y el historial del estudiante. --}}
<div x-data="simulador({ autenticado: {{ $autenticado ? 'true' : 'false' }} })" class="mt-6 space-y-6">
    <form @submit.prevent="calcular()" novalidate class="space-y-6">
        <x-card>
            <label for="nombre_curso" class="etiqueta">Nombre del curso</label>
            <input id="nombre_curso" type="text" maxlength="120" class="campo" x-model="nombreCurso"
                   :aria-invalid="Boolean(errores.nombre_curso)" aria-describedby="error-nombre_curso">
            <x-form-error campo="nombre_curso" />
        </x-card>

        <x-card titulo="Unidades">
            <p class="mb-4 text-sm text-slate-600">Los pesos van de 0 a 1 y deben sumar 1.00. Deja vacía la nota que aún no tienes.</p>

            <div class="space-y-4">
                <template x-for="(unidad, i) in unidades" :key="unidad.id">
                    <fieldset class="grid grid-cols-2 gap-3 border-b border-slate-100 pb-4 sm:grid-cols-[1fr_7rem_7rem_auto]">
                        <legend class="sr-only" x-text="`Unidad ${i + 1}`"></legend>
                        <div class="col-span-2 sm:col-span-1">
                            <label :for="`nombre-${unidad.id}`" class="etiqueta">Unidad</label>
                            <input :id="`nombre-${unidad.id}`" type="text" maxlength="100" class="campo" x-model="unidad.nombre"
                                   :aria-invalid="Boolean(errores[`unidades.${i}.nombre`])" :aria-describedby="`error-nombre-${unidad.id}`">
                            <p :id="`error-nombre-${unidad.id}`" class="mt-1 text-sm text-rose-700" x-text="errores[`unidades.${i}.nombre`]?.[0]"></p>
                        </div>
                        <div>
                            <label :for="`peso-${unidad.id}`" class="etiqueta">Peso</label>
                            <input :id="`peso-${unidad.id}`" type="number" inputmode="decimal" min="0" max="1" step="0.01" class="campo" x-model="unidad.peso"
                                   :aria-invalid="Boolean(errores[`unidades.${i}.peso`])" :aria-describedby="`error-peso-${unidad.id}`">
                            <p :id="`error-peso-${unidad.id}`" class="mt-1 text-sm text-rose-700" x-text="errores[`unidades.${i}.peso`]?.[0]"></p>
                        </div>
                        <div>
                            <label :for="`nota-${unidad.id}`" class="etiqueta">Nota</label>
                            <input :id="`nota-${unidad.id}`" type="number" inputmode="decimal" min="0" max="20" step="0.01" class="campo" placeholder="Pendiente" x-model="unidad.nota"
                                   :aria-invalid="Boolean(errores[`unidades.${i}.nota`])" :aria-describedby="`error-nota-${unidad.id}`">
                            <p :id="`error-nota-${unidad.id}`" class="mt-1 text-sm text-rose-700" x-text="errores[`unidades.${i}.nota`]?.[0]"></p>
                        </div>
                        <div class="col-span-2 sm:col-span-1 sm:pt-6">
                            <button type="button" class="boton-secundario" @click="quitar(i)" :disabled="unidades.length === 1"
                                    :aria-label="`Quitar unidad ${i + 1}`">Quitar</button>
                        </div>
                    </fieldset>
                </template>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <button type="button" class="boton-secundario" @click="agregar()">Agregar unidad</button>
                <p class="text-sm font-semibold" :class="pesosValidos ? 'text-emerald-700' : 'text-rose-700'" role="status">
                    Suma de pesos: <span x-text="suma.toFixed(2)"></span>
                    <span x-text="pesosValidos ? '✓ correcta' : '(debe ser 1.00)'"></span>
                </p>
            </div>
            <x-form-error campo="unidades" />
        </x-card>

        <p class="alerta-error" role="alert" x-show="error" x-cloak x-text="error"></p>

        <p class="alerta-aviso" role="alert" x-show="aviso" x-cloak x-text="aviso"></p>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="boton-primario" :disabled="cargando" x-text="cargando ? 'Calculando…' : 'Calcular'">Calcular</button>
            @if ($autenticado)
                <button type="button" class="boton-secundario" :disabled="cargando" @click="calcular(true)">Calcular y guardar</button>
            @endif
        </div>

        <div aria-live="polite">
            <template x-if="resultado">
                <x-card titulo="Resultado">
                    <x-badge valor="resultado.estado_proyeccion" />
                    <p class="mt-3 font-medium" x-text="mensajeResultado"></p>
                    <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                        <div><dt class="text-slate-600">Puntaje ponderado acumulado</dt><dd class="text-xl font-bold" x-text="$formato.numero(resultado.promedio_actual_ponderado, 2)"></dd></div>
                        <div><dt class="text-slate-600">Peso pendiente</dt><dd class="text-xl font-bold" x-text="$formato.numero(resultado.peso_restante, 2)"></dd></div>
                    </dl>
                    @unless ($autenticado)
                        <p class="mt-4 text-sm text-slate-600"><a href="{{ route('login') }}" class="enlace">Inicia sesión</a> para acceder a tu espacio de tutoría.</p>
                    @endunless
                </x-card>
            </template>
        </div>
    </form>

    @if ($autenticado)
        <x-card titulo="Escenarios guardados">
            <x-skeleton x-show="cargandoHistorial && !historial.length" />

            <div x-show="errorHistorial" class="space-y-3">
                <p class="alerta-error" role="alert" x-text="errorHistorial"></p>
                <button type="button" class="boton-secundario" @click="cargarHistorial()">Reintentar</button>
            </div>

            <x-empty-state titulo="Sin escenarios" x-show="!cargandoHistorial && !errorHistorial && !historial.length">
                Usa «Calcular y guardar» para conservar una simulación.
            </x-empty-state>

            <div class="relative overflow-x-auto" x-show="historial.length">
                <table class="tabla">
                    <caption>Escenarios guardados</caption>
                    <thead>
                        <tr>
                            <th scope="col">Curso</th>
                            <th scope="col">Guardado</th>
                            <th scope="col">Puntaje acumulado</th>
                            <th scope="col">Nota mínima pendiente</th>
                            <th scope="col">Proyección</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="item in historial" :key="item.simulacion_id">
                            <tr>
                                <td class="break-words" x-text="item.nombre_curso"></td>
                                <td class="whitespace-nowrap" x-text="$formato.fechaHora(item.created_at)"></td>
                                <td x-text="$formato.numero(item.promedio_proyectado, 2)"></td>
                                <td x-text="textoNotaMinima(item.nota_minima_restante)"></td>
                                <td><x-badge valor="item.estado_proyeccion" /></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </x-card>
    @endif
</div>
