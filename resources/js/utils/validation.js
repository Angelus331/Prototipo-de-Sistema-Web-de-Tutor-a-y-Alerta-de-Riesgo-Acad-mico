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

export function validarTutor(tutor, dominio = '@unap.edu.pe') {
    const errores = {};

    if (estaVacio(tutor.nombres)) errores.nombres = ['Escribe los nombres.'];
    if (estaVacio(tutor.apellidos)) errores.apellidos = ['Escribe los apellidos.'];
    if (!String(tutor.email).trim().toLowerCase().endsWith(dominio)) errores.email = [`El correo debe ser ${dominio}.`];

    if (tutor.tipo_especialista === 'academico' && estaVacio(tutor.escuela_id)) {
        errores.escuela_id = ['El tutor académico requiere escuela.'];
    }

    if (fueraDeRango(tutor.capacidad_maxima, 1, 100) || !Number.isInteger(Number(tutor.capacidad_maxima))) {
        errores.capacidad_maxima = ['Ingresa un número entero entre 1 y 100.'];
    }

    tutor.horarios.forEach((bloque, i) => {
        if (!bloque.hora_inicio) errores[`horarios.${i}.hora_inicio`] = ['Indica la hora de inicio.'];

        if (!bloque.hora_fin) {
            errores[`horarios.${i}.hora_fin`] = ['Indica la hora de fin.'];
        } else if (bloque.hora_inicio && bloque.hora_fin <= bloque.hora_inicio) {
            errores[`horarios.${i}.hora_fin`] = ['La hora de fin debe ser posterior a la de inicio.'];
        }

        const cruza = tutor.horarios.slice(0, i).some(
            (otro) => Number(otro.dia_semana) === Number(bloque.dia_semana) && seCruzan(bloque, otro),
        );

        if (cruza) errores[`horarios.${i}.hora_inicio`] = ['El bloque se cruza con otro del mismo día.'];
    });

    return errores;
}

export function validarReasignacion(datos) {
    const errores = {};

    if (estaVacio(datos.nuevo_tutor_id)) errores.nuevo_tutor_id = ['Elige el nuevo tutor.'];

    if (estaVacio(datos.motivo_reasignacion)) {
        errores.motivo_reasignacion = ['Escribe el motivo.'];
    } else if (datos.motivo_reasignacion.length > 255) {
        errores.motivo_reasignacion = ['El motivo admite como máximo 255 caracteres.'];
    }

    return errores;
}

// Las horas se comparan como texto "HH:MM". Los bloques contiguos no se cruzan.
export function seCruzan(a, b) {
    return a.hora_inicio < b.hora_fin && a.hora_fin > b.hora_inicio;
}

export function tramosLibres(horarios, ocupados) {
    const ordenados = [...ocupados].sort((a, b) => a.hora_inicio.localeCompare(b.hora_inicio));

    return horarios.flatMap((horario) => {
        const libres = [];
        let desde = horario.hora_inicio;

        ordenados.filter((bloque) => seCruzan(horario, bloque)).forEach((bloque) => {
            if (bloque.hora_inicio > desde) libres.push({ hora_inicio: desde, hora_fin: bloque.hora_inicio });
            if (bloque.hora_fin > desde) desde = bloque.hora_fin;
        });

        if (desde < horario.hora_fin) libres.push({ hora_inicio: desde, hora_fin: horario.hora_fin });

        return libres;
    });
}

const aMinutos = (hora) => {
    const [horas, minutos] = hora.split(':').map(Number);

    return horas * 60 + minutos;
};

const aHora = (total) => `${String(Math.floor(total / 60)).padStart(2, '0')}:${String(total % 60).padStart(2, '0')}`;

// Divide los tramos libres en turnos de 30 minutos. No ofrece los que ya pasaron.
export function turnosDisponibles(libres, { fecha, hoy, ahora }, duracion = 30) {
    const turnos = libres.flatMap((tramo) => {
        const lista = [];

        for (let desde = aMinutos(tramo.hora_inicio); desde + duracion <= aMinutos(tramo.hora_fin); desde += duracion) {
            lista.push({ hora_inicio: aHora(desde), hora_fin: aHora(desde + duracion) });
        }

        return lista;
    });

    return turnos.filter((turno) => fecha > hoy || (fecha === hoy && turno.hora_inicio > ahora));
}

/**
 * `disponibilidad` es { horarios, ocupados } o null si no se pudo consultar;
 * en ese caso el horario y los cruces los valida solo el backend.
 */
export function validarCita(cita, disponibilidad, { hoy, ahora }) {
    const errores = {};

    if (estaVacio(cita.fecha)) {
        errores.fecha = ['Elige la fecha.'];
    } else if (cita.fecha < hoy) {
        errores.fecha = ['La fecha no puede ser anterior a hoy.'];
    } else if (disponibilidad && !disponibilidad.horarios.length) {
        errores.fecha = ['El tutor no atiende ese día.'];
    }

    if (!cita.hora_inicio) errores.hora_inicio = ['Indica la hora de inicio.'];
    if (!cita.hora_fin) errores.hora_fin = ['Indica la hora de fin.'];

    if (errores.hora_inicio || errores.hora_fin) return errores;

    if (cita.hora_fin <= cita.hora_inicio) {
        errores.hora_fin = ['La hora de fin debe ser posterior a la de inicio.'];
    } else if (cita.fecha === hoy && cita.hora_inicio <= ahora) {
        errores.hora_inicio = ['Esa hora ya pasó.'];
    } else if (disponibilidad?.horarios.length) {
        const dentro = disponibilidad.horarios.some(
            (bloque) => cita.hora_inicio >= bloque.hora_inicio && cita.hora_fin <= bloque.hora_fin,
        );

        if (!dentro) {
            errores.hora_inicio = ['El rango debe quedar dentro de un bloque de atención.'];
        } else if (disponibilidad.ocupados.some((bloque) => seCruzan(cita, bloque))) {
            errores.hora_inicio = ['Existe cruce con otra cita.'];
        }
    }

    return errores;
}

const CITAS_ABIERTAS = ['confirmada', 'reprogramada'];

// Una cita admite registrar su sesión si sigue abierta y su hora de inicio ya llegó.
export function admiteSesion(cita, { hoy, ahora }) {
    return CITAS_ABIERTAS.includes(cita.estado)
        && (cita.fecha < hoy || (cita.fecha === hoy && cita.hora_inicio <= ahora));
}

// Citas abiertas que todavía no terminan, de la más cercana a la más lejana.
export function proximasCitas(citas, { hoy, ahora }) {
    return citas
        .filter((cita) => CITAS_ABIERTAS.includes(cita.estado) && (cita.fecha > hoy || (cita.fecha === hoy && cita.hora_fin > ahora)))
        .sort((a, b) => a.fecha.localeCompare(b.fecha) || a.hora_inicio.localeCompare(b.hora_inicio));
}

export function validarSesion(sesion, { hoy }) {
    const errores = {};

    if (estaVacio(sesion.estudiante_id)) errores.estudiante_id = ['Elige el estudiante.'];

    if (estaVacio(sesion.fecha_sesion)) {
        errores.fecha_sesion = ['Indica la fecha de la sesión.'];
    } else if (sesion.fecha_sesion > hoy) {
        errores.fecha_sesion = ['La fecha no puede ser posterior a hoy.'];
    }

    if (sesion.resultado !== 'no_asistio' && estaVacio(sesion.observaciones)) {
        errores.observaciones = ['Escribe las observaciones.'];
    }

    return errores;
}
