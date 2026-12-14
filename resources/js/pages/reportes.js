import { api } from '../api';
import { barrasRiesgo, destruirGraficos } from '../utils/charts';
import { semestresRecientes } from '../utils/format';

const copiar = (filas) => filas.map((fila) => ({ ...fila }));
const URL_BASE = import.meta.env.VITE_API_BASE_URL || '/api';

export default () => ({
    semestres: semestresRecientes(),
    semestre: '',
    cargando: true,
    exportando: false,
    error: '',
    kpis: null,
    porFacultad: [],
    porEscuela: [],
    consulta: 0,

    get hayDatos() {
        return Boolean(this.kpis?.total_evaluados) || this.porEscuela.length > 0;
    },

    init() {
        this.cargar();
    },

    destroy() {
        destruirGraficos(this.$refs.facultad, this.$refs.escuela);
    },

    total(fila) {
        return fila.bajo + fila.medio + fila.alto;
    },

    async exportarCsv() {
        if (this.exportando) return;
        this.exportando = true;
        try {
            const token = sessionStorage.getItem('tutoria_token');
            const parametros = this.semestre ? `?${new URLSearchParams({ semestre: this.semestre })}` : '';
            const respuesta = await fetch(`${URL_BASE}/reportes/riesgo/exportar${parametros}`, {
                headers: token ? { Authorization: `Bearer ${token}` } : {},
            });
            if (!respuesta.ok) throw new Error('No se pudo exportar el reporte.');

            const blob = await respuesta.blob();
            const url = URL.createObjectURL(blob);
            const enlace = document.createElement('a');
            enlace.href = url;
            enlace.download = `reporte_riesgo_unap_${this.semestre || 'todos'}.csv`;
            enlace.click();
            URL.revokeObjectURL(url);
            this.$store.toast.success('Reporte CSV descargado.');
        } catch (error) {
            this.$store.toast.error(error.message || 'No se pudo exportar el reporte.');
        } finally {
            this.exportando = false;
        }
    },

    imprimirPdf() {
        window.print();
    },

    async cargar() {
        const consulta = ++this.consulta;
        const vigente = () => consulta === this.consulta;
        this.cargando = true;
        this.error = '';

        try {
            const parametros = this.semestre ? `?${new URLSearchParams({ semestre: this.semestre })}` : '';
            const reporte = await api(`/reportes/riesgo${parametros}`);

            if (!vigente()) return;

            this.kpis = reporte.kpis;
            this.porFacultad = reporte.por_facultad;
            this.porEscuela = reporte.por_escuela;
        } catch (error) {
            if (vigente()) {
                this.error = error.message;
                this.cargando = false;
            }

            return;
        }

        this.cargando = false;
        await this.$nextTick();

        if (!this.hayDatos || !vigente()) return;

        try {
            await Promise.all([
                barrasRiesgo(this.$refs.facultad, copiar(this.porFacultad), 'facultad', { vigente }),
                barrasRiesgo(this.$refs.escuela, copiar(this.porEscuela), 'escuela', { horizontal: true, vigente }),
            ]);
        } catch {
            if (vigente()) this.$store.toast.error('No se pudieron dibujar los gráficos. Las tablas muestran los mismos datos.');
        }
    },
});
