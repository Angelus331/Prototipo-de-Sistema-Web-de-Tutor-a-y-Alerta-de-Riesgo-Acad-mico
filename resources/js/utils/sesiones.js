import { api } from '../api';

/**
 * Estado y acciones del historial de sesiones, para combinar con un componente.
 * Las observaciones se mantienen solo en memoria: nunca se guardan en el navegador.
 */
export const historialSesiones = () => ({
    historial: [],
    cargandoHistorial: false,
    errorHistorial: '',
    consultaHistorial: 0,
    estudianteHistorial: null,
    filtrosHistorial: { desde: '', hasta: '', texto: '' },

    historialVisible() {
        const { desde, hasta } = this.filtrosHistorial;
        const texto = this.filtrosHistorial.texto.trim().toLowerCase();

        return this.historial.filter(
            (sesion) =>
                (!desde || sesion.fecha_sesion >= desde) &&
                (!hasta || sesion.fecha_sesion <= hasta) &&
                (!texto || `${sesion.resultado === 'no_asistio' ? 'No asistió' : ''} ${sesion.observaciones ?? ''} ${sesion.compromisos ?? ''}`.toLowerCase().includes(texto)),
        );
    },

    async cargarHistorial(estudianteId) {
        const consulta = ++this.consultaHistorial;
        this.estudianteHistorial = estudianteId || null;
        this.historial = [];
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
