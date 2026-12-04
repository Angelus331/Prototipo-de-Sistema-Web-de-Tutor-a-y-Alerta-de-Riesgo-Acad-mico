import { api } from '../api';
import { historialSesiones } from '../utils/sesiones';

export default (id) => ({
    ...historialSesiones(),
    estudiante: null,
    cargando: true,
    noEncontrado: false,
    error: '',

    init() {
        this.cargar();
    },

    async cargar() {
        this.cargando = true;
        this.error = '';
        this.noEncontrado = false;

        try {
            // No hay endpoint de detalle: se toma del listado propio del tutor.
            const { estudiantes } = await api('/tutor/estudiantes');
            this.estudiante = estudiantes.find((e) => e.estudiante_id === id) ?? null;
            this.noEncontrado = !this.estudiante;

            if (this.estudiante) this.cargarHistorial(id);
        } catch (error) {
            this.error = error.message;
        } finally {
            this.cargando = false;
        }
    },
});
