import { api } from '../api';
import { totalesPorNivel } from '../utils/risk';

export default (cargaId) => ({
    cargando: true,
    noEncontrada: false,
    error: '',
    carga: null,

    init() {
        this.cargar();
    },

    // El detalle no incluye alto/medio/bajo: se suman desde el resumen por escuela.
    get niveles() {
        return totalesPorNivel(this.carga?.resumen_escuelas);
    },

    async cargar() {
        this.cargando = true;
        this.error = '';

        try {
            this.carga = (await api(`/riesgo/cargas/${cargaId}`)).carga;
        } catch (error) {
            this.noEncontrada = error.status === 404;
            this.error = this.noEncontrada ? '' : error.message;
        } finally {
            this.cargando = false;
        }
    },
});
