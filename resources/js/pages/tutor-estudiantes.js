import { api } from '../api';

const ORDEN_RIESGO = { alto: 0, medio: 1, bajo: 2 };

export const porPrioridad = (a, b) =>
    (ORDEN_RIESGO[a.nivel_riesgo] ?? 3) - (ORDEN_RIESGO[b.nivel_riesgo] ?? 3) || a.nombre_completo.localeCompare(b.nombre_completo, 'es');

// Lo usan el inicio del tutor y "Mis estudiantes".
export default () => ({
    estudiantes: [],
    kpis: null,
    filtros: { nivel_riesgo: '', texto: '' },
    cargando: true,
    error: '',

    // Se filtra aquí porque el filtro de la API también recalcularía los indicadores.
    get visibles() {
        const texto = this.filtros.texto.trim().toLowerCase();

        return this.estudiantes.filter(
            (e) =>
                (!this.filtros.nivel_riesgo || e.nivel_riesgo === this.filtros.nivel_riesgo) &&
                (!texto || `${e.codigo_estudiante} ${e.nombre_completo}`.toLowerCase().includes(texto)),
        );
    },

    init() {
        this.cargar();
    },

    async cargar() {
        this.cargando = true;
        this.error = '';

        try {
            const { kpis, estudiantes } = await api('/tutor/estudiantes');
            this.kpis = kpis;
            this.estudiantes = estudiantes.sort(porPrioridad);
        } catch (error) {
            this.error = error.message;
        } finally {
            this.cargando = false;
        }
    },
});
