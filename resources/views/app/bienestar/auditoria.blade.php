@extends('layouts.app', ['rol' => 'bienestar', 'titulo' => 'Auditoría'])

@section('contenido')
    <div x-data="bienestarAuditoria" class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-[#0F2A4A]">Registro de auditoría del sistema (RNF02)</h1>
            <p class="text-sm text-slate-600">Trazabilidad de accesos OTP, cargas masivas, citas, cambios de configuración y consultas de historial de sesiones.</p>
        </div>

        <x-card titulo="Eventos recientes">
            <form class="mb-4 grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end lg:max-w-2xl" @submit.prevent="cargar()">
                <label class="text-sm">
                    <span class="etiqueta">Filtrar por acción</span>
                    <input type="search" class="campo" placeholder="Ej. sesion, riesgo, auth" x-model="filtroAccion">
                </label>
                <label class="text-sm">
                    <span class="etiqueta">Entidad</span>
                    <select class="campo" x-model="filtroEntidad" @change="cargar()">
                        <option value="">Todas</option>
                        <option value="users">Usuarios / OTP</option>
                        <option value="cargas_masivas">Cargas masivas</option>
                        <option value="citas">Citas</option>
                        <option value="sesiones_tutoria">Sesiones de tutoría</option>
                        <option value="estudiantes">Consultas de historial</option>
                        <option value="asignaciones_tutoria">Asignaciones</option>
                        <option value="configuraciones_sistema">Configuraciones</option>
                    </select>
                </label>
                <button type="submit" class="boton-secundario">Filtrar</button>
            </form>

            <x-skeleton x-show="cargando" />

            <div x-show="error" class="space-y-3">
                <p class="alerta-error" role="alert" x-text="error"></p>
                <button type="button" class="boton-secundario" @click="cargar()">Reintentar</button>
            </div>

            <x-empty-state titulo="Sin eventos" x-show="!cargando && !error && !eventos.length">
                No se encontraron eventos de auditoría con esos filtros.
            </x-empty-state>

            <div class="relative overflow-x-auto" x-show="!cargando && !error && eventos.length">
                <table class="tabla">
                    <caption>Eventos de auditoría</caption>
                    <thead>
                        <tr>
                            <th scope="col">Fecha y hora</th>
                            <th scope="col">Usuario</th>
                            <th scope="col">Acción</th>
                            <th scope="col">Entidad</th>
                            <th scope="col">IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="ev in eventos" :key="ev.id">
                            <tr>
                                <td class="whitespace-nowrap" x-text="$formato.fechaHora(ev.created_at)"></td>
                                <td>
                                    <p class="font-medium text-slate-900" x-text="ev.usuario"></p>
                                    <p class="text-xs text-slate-500" x-text="ev.email || '—'"></p>
                                </td>
                                <td><code class="rounded bg-slate-100 px-2 py-0.5 text-xs font-semibold text-[#0F2A4A]" x-text="ev.accion"></code></td>
                                <td class="text-xs text-slate-600" x-text="ev.entidad_id ? `${ev.entidad} #${ev.entidad_id}` : ev.entidad"></td>
                                <td class="font-mono text-xs text-slate-500" x-text="ev.ip_origen || '—'"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
@endsection
