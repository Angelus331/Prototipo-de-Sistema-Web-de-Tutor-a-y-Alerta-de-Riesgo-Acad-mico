<table class="tabla">
    <caption>Riesgo por {{ mb_strtolower($encabezado) }}</caption>
    <thead>
        <tr>
            <th scope="col">{{ $encabezado }}</th>
            <th scope="col">Bajo</th>
            <th scope="col">Medio</th>
            <th scope="col">Alto</th>
            <th scope="col" x-text="semestre ? 'Total' : 'Evaluaciones'">Total</th>
        </tr>
    </thead>
    <tbody>
        <template x-for="(fila, i) in {{ $filas }}" :key="i">
            <tr>
                <td x-text="fila.{{ $campo }}"></td>
                <td x-text="$formato.numero(fila.bajo)"></td>
                <td x-text="$formato.numero(fila.medio)"></td>
                <td x-text="$formato.numero(fila.alto)"></td>
                <td class="font-semibold" x-text="$formato.numero(total(fila))"></td>
            </tr>
        </template>
    </tbody>
</table>
