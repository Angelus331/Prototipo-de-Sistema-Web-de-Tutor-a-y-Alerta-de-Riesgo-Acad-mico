import { api } from '../api';
import { validarUmbrales } from '../utils/validation';

export default () => ({
    cargando: true,
    guardando: false,
    confirmando: false,
    valores: null,
    errores: {},
    error: '',

    init() {
        this.cargar();
    },

    async cargar() {
        this.cargando = true;
        this.error = '';

        try {
            this.valores = (await api('/admin/configuraciones')).configuraciones;
        } catch (error) {
            this.error = error.message;
        } finally {
            this.cargando = false;
        }
    },

    revisar() {
        this.error = '';
        this.errores = validarUmbrales(this.valores);

        if (Object.keys(this.errores).length) {
            this.error = 'Revisa los campos marcados.';
            return;
        }

        this.confirmando = true;
    },

    async guardar() {
        if (this.guardando) return;

        this.guardando = true;

        try {
            await api('/admin/configuraciones', { method: 'PUT', body: this.valores });
            this.$store.toast.success('Configuración actualizada.');
            await this.cargar();
        } catch (error) {
            this.errores = error.errores;
            this.error = error.message;
        } finally {
            this.guardando = false;
            this.confirmando = false;
        }
    },
});
