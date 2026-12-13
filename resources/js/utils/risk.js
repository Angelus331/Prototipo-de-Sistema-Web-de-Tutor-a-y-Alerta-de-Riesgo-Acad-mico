const VERDE = 'bg-emerald-50 text-emerald-800 ring-emerald-600/30';
const AMBAR = 'bg-amber-50 text-amber-900 ring-amber-600/30';
const ROSA = 'bg-rose-50 text-rose-800 ring-rose-600/30';
const CELESTE = 'bg-sky-50 text-sky-800 ring-sky-600/30';
const INDIGO = 'bg-indigo-50 text-indigo-800 ring-indigo-600/30';
const GRIS = 'bg-slate-100 text-slate-700 ring-slate-500/30';

// Cada estado lleva texto e ícono para no depender solo del color.
const ESTADOS = {
    bajo: { texto: 'Riesgo bajo', icono: '✓', clase: VERDE },
    medio: { texto: 'Riesgo medio', icono: '!', clase: AMBAR },
    alto: { texto: 'Riesgo alto', icono: '▲', clase: ROSA },

    pendiente: { texto: 'Pendiente', icono: '…', clase: GRIS },
    procesando: { texto: 'Procesando', icono: '↻', clase: CELESTE },
    completada: { texto: 'Completada', icono: '✓', clase: VERDE },
    fallida: { texto: 'Fallida', icono: '✕', clase: ROSA },

    activa: { texto: 'Activa', icono: '✓', clase: VERDE },
    pendiente_activacion: { texto: 'Pendiente de activación', icono: '…', clase: AMBAR },
    inactiva: { texto: 'Inactiva', icono: '✕', clase: GRIS },
    bloqueada: { texto: 'Bloqueada', icono: '✕', clase: ROSA },
    reasignada: { texto: 'Reasignada', icono: '↻', clase: INDIGO },

    confirmada: { texto: 'Confirmada', icono: '●', clase: CELESTE },
    reprogramada: { texto: 'Reprogramada', icono: '↻', clase: INDIGO },
    en_proceso: { texto: 'En proceso', icono: '▶', clase: CELESTE },
    finalizada_pendiente: { texto: 'Finalizada · sesión pendiente', icono: '!', clase: AMBAR },
    no_asistio: { texto: 'No asistió', icono: '✕', clase: GRIS },
    cancelada: { texto: 'Cancelada', icono: '✕', clase: GRIS },

    aprobado: { texto: 'Proyección favorable', icono: '✓', clase: VERDE },
    en_riesgo: { texto: 'En riesgo', icono: '!', clase: AMBAR },
    desaprobado: { texto: 'Desaprobado', icono: '▲', clase: ROSA },
};

export function estiloEstado(valor) {
    return ESTADOS[valor] || { texto: valor || 'Sin dato', icono: '•', clase: GRIS };
}

export function totalesPorNivel(escuelas = []) {
    return escuelas.reduce(
        (total, escuela) => ({
            alto: total.alto + Number(escuela.alto || 0),
            medio: total.medio + Number(escuela.medio || 0),
            bajo: total.bajo + Number(escuela.bajo || 0),
        }),
        { alto: 0, medio: 0, bajo: 0 },
    );
}
