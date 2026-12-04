import { api } from '../api';
import { estaVacio, validarArchivoCsv } from '../utils/validation';

export default () => ({
    semestre: '2026-II',
    modo: 'archivo',
    archivo: null,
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
            this.$store.toast.success('Carga procesada.');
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
