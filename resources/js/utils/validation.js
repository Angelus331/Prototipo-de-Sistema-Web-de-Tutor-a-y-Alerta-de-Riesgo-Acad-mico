export const TAMANO_MAXIMO_CSV = 2 * 1024 * 1024;

export function estaVacio(valor) {
    return valor === null || valor === undefined || String(valor).trim() === '';
}

function fueraDeRango(valor, minimo, maximo) {
    return estaVacio(valor) || Number.isNaN(Number(valor)) || Number(valor) < minimo || Number(valor) > maximo;
}

export function sumaPesos(unidades) {
    const suma = unidades.reduce((total, unidad) => total + (Number(unidad.peso) || 0), 0);

    return Math.round(suma * 10000) / 10000;
}

export function pesosCompletos(unidades) {
    return Math.abs(sumaPesos(unidades) - 1) <= 0.001;
}

export function validarSimulacion(nombreCurso, unidades) {
    const errores = {};

    if (estaVacio(nombreCurso)) errores.nombre_curso = ['Escribe el nombre del curso.'];

    unidades.forEach((unidad, i) => {
        if (estaVacio(unidad.nombre)) errores[`unidades.${i}.nombre`] = ['Escribe el nombre de la unidad.'];

        if (fueraDeRango(unidad.peso, 0, 1) || Number(unidad.peso) === 0) {
            errores[`unidades.${i}.peso`] = ['El peso debe ser mayor que 0 y como máximo 1.'];
        }

        if (!estaVacio(unidad.nota) && fueraDeRango(unidad.nota, 0, 20)) {
            errores[`unidades.${i}.nota`] = ['La nota debe estar entre 0 y 20.'];
        }
    });

    if (!pesosCompletos(unidades)) errores.unidades = ['La suma de pesos debe ser 1.00.'];

    return errores;
}

export function validarArchivoCsv(archivo) {
    if (!archivo) return 'Selecciona un archivo CSV.';
    if (!archivo.name.toLowerCase().endsWith('.csv')) return 'El archivo debe tener extensión .csv.';
    if (archivo.size > TAMANO_MAXIMO_CSV) return 'El archivo no debe superar los 2 MB.';

    return null;
}

export function validarUmbrales(valores) {
    const errores = {};
    const limites = {
        nota_umbral_riesgo: 20,
        nota_umbral_critico: 20,
        asistencia_umbral_riesgo: 100,
        asistencia_umbral_critico: 100,
    };

    Object.entries(limites).forEach(([clave, maximo]) => {
        if (fueraDeRango(valores[clave], 0, maximo)) errores[clave] = [`Ingresa un valor entre 0 y ${maximo}.`];
    });

    ['nota', 'asistencia'].forEach((tipo) => {
        const critico = `${tipo}_umbral_critico`;

        if (!errores[critico] && Number(valores[critico]) > Number(valores[`${tipo}_umbral_riesgo`])) {
            errores[critico] = ['El umbral crítico no puede ser mayor que el umbral de riesgo.'];
        }
    });

    return errores;
}
