import { api } from '../api';

/**
 * Estado y acciones del historial de sesiones, para combinar con un componente.
 * Las observaciones confidenciales se ocultan visualmente hasta pulsar "Revelar nota".
 */
export const historialSesiones = () => ({
    historial: [],
    reveladas: {},
    cargandoHistorial: false,
    errorHistorial: '',
    consultaHistorial: 0,
    estudianteHistorial: null,
    filtrosHistorial: { desde: '', hasta: '', texto: '' },

    estaRevelada(sesion) {
        if (sesion.tipo_atencion !== 'psicologica') return true;
        return Boolean(this.reveladas[sesion.sesion_id]);
    },

    alternarRevelado(sesionId) {
        this.reveladas[sesionId] = !this.reveladas[sesionId];
    },

    historialVisible() {
        const { desde, hasta } = this.filtrosHistorial;
        const texto = this.filtrosHistorial.texto.trim().toLowerCase();

        return this.historial.filter(
            (sesion) =>
                (!desde || sesion.fecha_sesion >= desde) &&
                (!hasta || sesion.fecha_sesion <= hasta) &&
                (!texto || `${sesion.observaciones} ${sesion.compromisos ?? ''}`.toLowerCase().includes(texto)),
        );
    },

    async cargarHistorial(estudianteId) {
        const consulta = ++this.consultaHistorial;
        this.estudianteHistorial = estudianteId || null;
        this.historial = [];
        this.reveladas = {};
        this.errorHistorial = '';
        this.cargandoHistorial = Boolean(estudianteId);

        if (!estudianteId) return;

        try {
            const { historial } = await api(`/tutor/sesiones?${new URLSearchParams({ estudiante_id: estudianteId })}`);
            if (consulta === this.consultaHistorial) this.historial = historial;
        } catch (error) {
            if (consulta === this.consultaHistorial) this.errorHistorial = error.message;
        } finally {
            if (consulta === this.consultaHistorial) this.cargandoHistorial = false;
        }
    },
});
