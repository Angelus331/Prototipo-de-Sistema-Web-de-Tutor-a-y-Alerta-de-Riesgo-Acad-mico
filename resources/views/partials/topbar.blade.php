<header class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/90 px-4 py-3 backdrop-blur sm:px-6 lg:px-8">
    <div class="flex items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-3">
            <button type="button" class="boton-secundario lg:hidden" @click="menuAbierto = true"
                    aria-controls="menu-lateral" :aria-expanded="menuAbierto">☰ <span class="sr-only">Abrir menú</span></button>
            <div class="hidden min-w-0 sm:block">
                <p class="text-[10px] font-semibold tracking-[0.18em] text-slate-400 uppercase">Tutoría UNAP</p>
                <p class="truncate text-sm font-semibold text-slate-900">{{ $titulo ?? 'Panel' }}</p>
            </div>
        </div>

        <div class="flex min-w-0 items-center gap-3">
            <div class="hidden min-w-0 text-right md:block">
                <p class="truncate text-sm font-semibold text-slate-900" x-text="`${$store.auth.user?.nombres} ${$store.auth.user?.apellidos}`"></p>
                <p class="text-xs text-slate-500 capitalize">{{ $rol }}</p>
            </div>
            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-sky-100 text-xs font-bold text-sky-900 ring-1 ring-sky-200 ring-inset"
                  x-text="(($store.auth.user?.nombres?.[0] ?? '') + ($store.auth.user?.apellidos?.[0] ?? '')).toUpperCase()"></span>
            <button type="button" class="boton-secundario" @click="cerrarSesion()" :disabled="saliendo">
                <span class="hidden sm:inline">Cerrar sesión</span>
                <span class="sm:hidden" aria-hidden="true">Salir</span>
                <span class="sr-only sm:hidden">Cerrar sesión</span>
            </button>
        </div>
    </div>
</header>
