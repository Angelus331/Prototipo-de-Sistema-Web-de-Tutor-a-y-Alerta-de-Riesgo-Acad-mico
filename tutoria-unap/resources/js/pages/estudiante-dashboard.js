import { api } from '../api';
import { horaActual, hoy } from '../utils/format';
import { proximasCitas } from '../utils/validation';

export default () => ({
    resumen: null,
    proximas: [],
    cargando: true,
    error: '',

    init() {
        this.cargar();
    },

    async cargar() {
        this.cargando = true;
        this.error = '';

        try {
            const [resumen, { citas }] = await Promise.all([api('/estudiante/resumen'), api('/citas')]);
            this.resumen = resumen;
            this.proximas = proximasCitas(citas, { hoy: hoy(), ahora: horaActual() });
        } catch (error) {
            this.error = error.message;
        } finally {
            this.cargando = false;
        }
    },
});
