<header class="flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3 sm:px-6 lg:px-8">
    <button type="button" class="boton-secundario lg:hidden" @click="menuAbierto = true"
            aria-controls="menu-lateral" :aria-expanded="menuAbierto">☰ <span class="sr-only">Abrir menú</span></button>

    <div class="ml-auto min-w-0 text-right">
        <p class="truncate text-sm font-semibold" x-text="`${$store.auth.user?.nombres} ${$store.auth.user?.apellidos}`"></p>
        <p class="text-xs text-slate-500 capitalize">{{ $rol }}</p>
    </div>

    <button type="button" class="boton-secundario" @click="cerrarSesion()" :disabled="saliendo">Cerrar sesión</button>
</header>
