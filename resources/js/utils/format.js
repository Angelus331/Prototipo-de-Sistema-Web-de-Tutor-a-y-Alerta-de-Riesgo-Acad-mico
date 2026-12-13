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

export const DIAS = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

// `dia` sigue la convención del backend: 1 = lunes … 6 = sábado.
export function nombreDia(dia) {
    return DIAS[dia - 1] ?? '—';
}

const formatoDia = new Intl.DateTimeFormat('es-PE', { dateStyle: 'medium' });

// Para fechas sin hora (AAAA-MM-DD): `new Date(texto)` las tomaría como UTC y mostraría el día anterior.
export function fecha(valor) {
    if (!valor) return '—';

    const [anio, mes, dia] = valor.split('-').map(Number);

    return formatoDia.format(new Date(anio, mes - 1, dia));
}

const dosDigitos = (n) => String(n).padStart(2, '0');

export function hoy(ahora = new Date()) {
    return `${ahora.getFullYear()}-${dosDigitos(ahora.getMonth() + 1)}-${dosDigitos(ahora.getDate())}`;
}

export function horaActual(ahora = new Date()) {
    return `${dosDigitos(ahora.getHours())}:${dosDigitos(ahora.getMinutes())}`;
}

// Semestres I y II del año actual y de los dos anteriores, del más reciente al más antiguo.
export function semestresRecientes(ahora = new Date()) {
    return [0, 1, 2].flatMap((atras) => ['II', 'I'].map((periodo) => `${ahora.getFullYear() - atras}-${periodo}`));
}
