import { api } from '../api';

export default () => ({
    cargando: true,
    error: '',
    kpis: null,
    cargas: [],

    init() {
        this.cargar();
    },

    get cuentasCreadas() {
        return this.cargas.reduce((total, carga) => total + carga.resumen.total_cuentas_creadas, 0);
    },

    get cargasProcesadas() {
        return this.cargas.filter((carga) => carga.estado === 'completada').length;
    },

    async cargar() {
        this.cargando = true;
        this.error = '';

        try {
            const [reporte, listado] = await Promise.all([api('/reportes/riesgo'), api('/riesgo/cargas')]);
            this.kpis = reporte.kpis;
            this.cargas = listado.cargas;
        } catch (error) {
            this.error = error.message;
        } finally {
            this.cargando = false;
        }
    },
});
