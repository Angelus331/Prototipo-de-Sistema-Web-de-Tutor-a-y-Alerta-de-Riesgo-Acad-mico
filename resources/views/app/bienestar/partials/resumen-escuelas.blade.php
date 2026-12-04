{{-- `escuelas` y `rechazados` son expresiones de Alpine. --}}
<x-card titulo="Resumen por escuela">
    <x-empty-state titulo="Sin filas válidas" x-show="!{{ $escuelas }}.length">No hay datos por escuela en esta carga.</x-empty-state>
    <div class="relative overflow-x-auto" x-show="{{ $escuelas }}.length">
        <table class="tabla">
            <caption>Resumen de riesgo por escuela profesional</caption>
            <thead>
                <tr><th scope="col">Facultad</th><th scope="col">Escuela</th><th scope="col">Bajo</th><th scope="col">Medio</th><th scope="col">Alto</th><th scope="col">Total</th></tr>
            </thead>
            <tbody>
                <template x-for="escuela in {{ $escuelas }}" :key="escuela.codigo_escuela">
                    <tr>
                        <td x-text="escuela.facultad"></td>
                        <td x-text="escuela.escuela"></td>
                        <td x-text="escuela.bajo"></td>
                        <td x-text="escuela.medio"></td>
                        <td x-text="escuela.alto"></td>
                        <td class="font-semibold" x-text="escuela.total"></td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</x-card>

<x-card titulo="Registros rechazados">
    <x-empty-state titulo="Sin rechazos" x-show="!{{ $rechazados }}.length">Ninguna fila fue rechazada.</x-empty-state>
    <div class="relative overflow-x-auto" x-show="{{ $rechazados }}.length">
        <table class="tabla">
            <caption>Filas rechazadas y motivo</caption>
            <thead>
                <tr><th scope="col">Fila</th><th scope="col">Código</th><th scope="col">Error</th></tr>
            </thead>
            <tbody>
                <template x-for="rechazo in {{ $rechazados }}" :key="rechazo.fila">
                    <tr>
                        <td x-text="rechazo.fila"></td>
                        <td x-text="rechazo.codigo_estudiante || '—'"></td>
                        <td x-text="rechazo.error"></td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</x-card>
