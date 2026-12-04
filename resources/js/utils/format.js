const formatoFecha = new Intl.DateTimeFormat('es-PE', { dateStyle: 'medium', timeStyle: 'short' });

export function fechaHora(valor) {
    return valor ? formatoFecha.format(new Date(valor)) : '—';
}

export function numero(valor, decimales = 0) {
    if (valor === null || valor === undefined) return '—';

    return Number(valor).toLocaleString('es-PE', { maximumFractionDigits: decimales });
}

export function porcentaje(valor) {
    return valor === null || valor === undefined ? '—' : `${numero(valor, 1)} %`;
}
