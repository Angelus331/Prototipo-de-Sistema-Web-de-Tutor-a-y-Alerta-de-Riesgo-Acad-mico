import { api } from '../api';
import { estaVacio, validarArchivoCsv } from '../utils/validation';

const PLANTILLA_CSV = [
    'codigo_estudiante,nombres,apellidos,email,escuela_codigo,promedio_nota,porcentaje_asistencia',
    '900001,Ana,Quispe,900001@unap.edu.pe,SIS,14.5,95',
    '900002,Luis,Mamani,900002@unap.edu.pe,SIS,10.5,82',
    '900003,Carla,Condori,900003@unap.edu.pe,SIS,07.5,68',
].join('\n');

export default () => ({
    semestre: '2026-II',
    modo: 'archivo',
    archivo: null,
    arrastrando: false,
    csvTexto: '',
    enviando: false,
    errores: {},
    error: '',
    resultado: null,
    cargas: [],
    cargandoLista: true,
    errorLista: '',

    init() {
        this.listar();
    },

    seleccionar(evento) {
        this.archivo = evento.target.files[0] ?? null;
        delete this.errores.archivo_csv;
    },

    soltar(evento) {
        this.arrastrando = false;
        const archivo = evento.dataTransfer?.files?.[0] ?? null;
        if (archivo) {
            this.archivo = archivo;
            delete this.errores.archivo_csv;
        }
    },

    descargarPlantilla() {
        const blob = new Blob([`\uFEFF${PLANTILLA_CSV}`], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const enlace = document.createElement('a');
        enlace.href = url;
        enlace.download = 'plantilla_carga_riesgo_unap.csv';
        enlace.click();
        URL.revokeObjectURL(url);
    },

    cargarEjemploTexto() {
        this.modo = 'texto';
        this.csvTexto = PLANTILLA_CSV;
        delete this.errores.csv_texto;
    },

    validar() {
        const errores = {};

        if (estaVacio(this.semestre)) errores.semestre = ['Indica el semestre.'];

        if (this.modo === 'archivo') {
            const problema = validarArchivoCsv(this.archivo);
            if (problema) errores.archivo_csv = [problema];
        } else if (estaVacio(this.csvTexto)) {
            errores.csv_texto = ['Pega el contenido CSV.'];
        }

        return errores;
    },

    async enviar() {
        if (this.enviando) return;

        this.error = '';
        this.resultado = null;
        this.errores = this.validar();

        if (Object.keys(this.errores).length) {
            this.error = 'Revisa los campos marcados.';
            return;
        }

        const formulario = new FormData();
        formulario.append('semestre', this.semestre.trim());

        if (this.modo === 'archivo') {
            formulario.append('archivo_csv', this.archivo);
        } else {
            formulario.append('csv_texto', this.csvTexto);
        }

        this.enviando = true;

        try {
            this.resultado = await api('/riesgo/cargas', { method: 'POST', body: formulario });
            this.$store.toast.success('Carga procesada y alertas enviadas.');
            this.archivo = null;
            this.csvTexto = '';
            if (this.$refs.archivo) this.$refs.archivo.value = '';
        } catch (error) {
            this.errores = error.errores;
            this.error = error.message;
        } finally {
            this.enviando = false;
            this.listar();
        }
    },

    async listar() {
        this.cargandoLista = true;
        this.errorLista = '';

        try {
            this.cargas = (await api('/riesgo/cargas')).cargas;
        } catch (error) {
            this.errorLista = error.message;
        } finally {
            this.cargandoLista = false;
        }
    },
});
