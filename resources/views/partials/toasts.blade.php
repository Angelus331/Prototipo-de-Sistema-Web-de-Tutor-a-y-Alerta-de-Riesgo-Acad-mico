<div x-data class="pointer-events-none fixed inset-x-4 bottom-4 z-50 flex flex-col items-end gap-2" aria-live="polite">
    <template x-for="item in $store.toast.items" :key="item.id">
        <div class="pointer-events-auto flex max-w-sm items-start gap-3 shadow-lg"
             :class="item.tipo === 'error' ? 'alerta-error' : 'alerta-exito'">
            <span x-text="item.mensaje"></span>
            <button type="button" @click="$store.toast.cerrar(item.id)" aria-label="Cerrar aviso">✕</button>
        </div>
    </template>
</div>
