import { api } from '../api';

export default () => ({
    eventos: [],
    cargando: true,
    error: '',
    filtroAccion: '',
    filtroEntidad: '',

    init() {
        this.cargar();
    },

    async cargar() {
        this.cargando = true;
        this.error = '';

        const parametros = new URLSearchParams();
        if (this.filtroAccion.trim()) parametros.set('accion', this.filtroAccion.trim());
        if (this.filtroEntidad) parametros.set('entidad', this.filtroEntidad);

        try {
            const sufijo = parametros.toString() ? `?${parametros}` : '';
            this.eventos = (await api(`/admin/auditoria${sufijo}`)).eventos;
        } catch (error) {
            this.error = error.message;
        } finally {
            this.cargando = false;
        }
    },
});
