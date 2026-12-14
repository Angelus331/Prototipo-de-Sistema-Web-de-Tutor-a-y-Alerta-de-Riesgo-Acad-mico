<header class="sticky top-0 z-20 flex items-center justify-between gap-3 border-b border-slate-200 bg-white/95 px-4 py-3 backdrop-blur-xs sm:px-6 lg:px-8">
    <div class="flex items-center gap-3">
        <button type="button" class="boton-secundario lg:hidden" @click="menuAbierto = true"
                aria-controls="menu-lateral" :aria-expanded="menuAbierto">☰ <span class="sr-only">Abrir menú</span></button>
        <div class="hidden sm:block">
            <p class="text-[11px] font-semibold tracking-wider text-slate-500 uppercase">Dirección de Bienestar Universitario · UNAP</p>
            <p class="text-sm font-bold text-[#0F2A4A]">{{ $titulo ?? 'Panel' }}</p>
        </div>
    </div>

    <div class="ml-auto flex items-center gap-3">
        {{-- AQUÍ VA EL BOTÓN PARA CAMBIAR EL ESTILO --}}
        <button type="button"
                class="boton-secundario px-3 text-xs"
                @click="alternarTema()"
                :title="tema === 'institucional' ? 'Cambiar a estilo Bienestar (Teal)' : 'Cambiar a estilo Institucional UNAP (Azul)'">
            <span aria-hidden="true" x-text="tema === 'institucional' ? ':D' : ':3'"></span>
            <span class="hidden md:inline" x-text="tema === 'institucional' ? 'Estilo Bienestar' : 'Estilo UNAP'"></span>
        </button>

        <div class="relative">
            <button type="button" class="boton-secundario relative px-3" @click="alternarNotificaciones()"
                    :aria-expanded="panelNotificaciones" aria-label="Notificaciones">
                <span aria-hidden="true">🔔</span>
                <span x-show="noLeidas > 0" x-cloak x-text="noLeidas > 9 ? '9+' : noLeidas"
                      class="absolute -top-1.5 -right-1.5 flex min-w-5 items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold text-white shadow-xs"></span>
            </button>

            <div x-show="panelNotificaciones" x-cloak @click.outside="panelNotificaciones = false"
                 class="absolute right-0 mt-2 w-80 max-w-[calc(100vw-2rem)] rounded-xl border border-slate-200 bg-white p-3 shadow-lg">
                <div class="mb-2 flex items-center justify-between border-b border-slate-100 pb-2">
                    <p class="text-sm font-bold text-[#0F2A4A]">Notificaciones</p>
                    <button type="button" class="text-xs font-semibold text-[#1D4ED8] hover:underline"
                            x-show="noLeidas > 0" @click="marcarTodasLeidas()">Marcar todas leídas</button>
                </div>

                <p class="py-4 text-center text-xs text-slate-500" x-show="cargandoNotificaciones && !notificaciones.length">Cargando…</p>
                <p class="py-4 text-center text-xs text-slate-500" x-show="!cargandoNotificaciones && !notificaciones.length">No tienes notificaciones pendientes.</p>

                <ul class="max-h-72 divide-y divide-slate-100 overflow-y-auto text-xs" x-show="notificaciones.length">
                    <template x-for="n in notificaciones" :key="n.id">
                        <li class="cursor-pointer rounded-lg p-2.5 transition hover:bg-slate-50"
                            :class="n.leida ? 'opacity-70' : 'bg-blue-50/50'"
                            @click="marcarLeida(n)">
                            <div class="flex items-start justify-between gap-2">
                                <p class="font-semibold text-slate-900" x-text="n.titulo"></p>
                                <span class="mt-1 size-2 shrink-0 rounded-full bg-[#1D4ED8]" x-show="!n.leida"></span>
                            </div>
                            <p class="mt-0.5 text-slate-600" x-text="n.mensaje"></p>
                            <p class="mt-1 text-[10px] text-slate-400" x-text="$formato.fechaHora(n.created_at)"></p>
                        </li>
                    </template>
                </ul>
            </div>
        </div>

        <div class="hidden min-w-0 text-right md:block">
            <p class="truncate text-sm font-semibold text-slate-900" x-text="`${$store.auth.user?.nombres ?? ''} ${$store.auth.user?.apellidos ?? ''}`"></p>
            <p class="text-xs text-slate-500 capitalize">{{ $rol }}</p>
        </div>

        <button type="button" class="boton-secundario" @click="cerrarSesion()" :disabled="saliendo">Cerrar sesión</button>
    </div>
</header>