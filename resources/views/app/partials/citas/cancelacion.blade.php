<x-modal abierto="cancelando" titulo="Cancelar cita">
    <form @submit.prevent="cancelar()" class="space-y-4" novalidate>
        <p class="text-sm text-slate-600">
            Cita del <span x-text="$formato.fecha(citaPorCancelar?.fecha)"></span>,
            <span x-text="`${citaPorCancelar?.hora_inicio}–${citaPorCancelar?.hora_fin}`"></span>. Quedará en el historial como cancelada.
        </p>
        <div>
            <label for="motivo_cancelacion" class="etiqueta">Motivo de la cancelación</label>
            <textarea id="motivo_cancelacion" rows="3" maxlength="300" class="campo" x-model="motivoCancelacion"
                      :aria-invalid="Boolean(erroresCancelacion.motivo_cancelacion)" aria-describedby="error-motivo_cancelacion"></textarea>
            <p id="error-motivo_cancelacion" class="mt-1 text-sm text-rose-700" x-show="erroresCancelacion.motivo_cancelacion" x-text="erroresCancelacion.motivo_cancelacion?.[0]"></p>
        </div>
        <p class="alerta-error" role="alert" x-show="errorCancelacion" x-text="errorCancelacion"></p>
        <div class="flex justify-end gap-3">
            <button type="button" class="boton-secundario" @click="cancelando = false">Volver</button>
            <button type="submit" class="boton-primario" :disabled="enviandoCancelacion" x-text="enviandoCancelacion ? 'Cancelando…' : 'Cancelar cita'"></button>
        </div>
    </form>
</x-modal>
