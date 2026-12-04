import { api } from '../api';
import { barrasRiesgo, destruirGraficos } from '../utils/charts';
import { semestresRecientes } from '../utils/format';

// Copia sin la reactividad de Alpine: sus proxies interfieren con Chart.js.
const copiar = (filas) => filas.map((fila) => ({ ...fila }));

// Solo datos agregados: lo usan Autoridad y Bienestar.
export default () => ({
    semestres: semestresRecientes(),
    semestre: '',
    cargando: true,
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
        // Los lienzos deben estar visibles antes de dibujar para tomar su tamaño.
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
