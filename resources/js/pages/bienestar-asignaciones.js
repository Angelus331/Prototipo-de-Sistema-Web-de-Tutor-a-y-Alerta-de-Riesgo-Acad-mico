import { api } from '../api';
import { validarReasignacion } from '../utils/validation';

const datosNuevos = () => ({ nuevo_tutor_id: '', motivo_reasignacion: '' });

export default () => ({
    escuelas: [],
    asignaciones: [],
    filtros: { semestre: '', escuela_id: '' },
    cargando: true,
    errorLista: '',
    consulta: 0,

    abierto: false,
    confirmando: false,
    enviando: false,
    seleccionada: null,
    candidatos: [],
    cargandoCandidatos: false,
    datos: datosNuevos(),
    errores: {},
    error: '',

    init() {
        this.cargarEscuelas();
        this.listar();
    },

    async cargarEscuelas() {
        try {
            this.escuelas = (await api('/escuelas')).escuelas;
        } catch (error) {
            this.$store.toast.error(error.message);
        }
    },

    async listar() {
        const consulta = ++this.consulta;
        this.cargando = true;
        this.errorLista = '';

        const parametros = new URLSearchParams(
            Object.entries(this.filtros)
                .map(([clave, valor]) => [clave, String(valor).trim()])
                .filter(([, valor]) => valor !== ''),
        );

        try {
            const { asignaciones } = await api(`/asignaciones?${parametros}`);
            if (consulta === this.consulta) this.asignaciones = asignaciones;
        } catch (error) {
            if (consulta === this.consulta) this.errorLista = error.message;
        } finally {
            if (consulta === this.consulta) this.cargando = false;
        }
    },

    get nuevoTutor() {
        return this.candidatos.find((tutor) => tutor.tutor_id === Number(this.datos.nuevo_tutor_id)) ?? null;
    },

    async abrir(asignacion) {
        this.seleccionada = asignacion;
        this.datos = datosNuevos();
        this.errores = {};
        this.error = '';
        this.confirmando = false;
        this.candidatos = [];
        this.cargandoCandidatos = true;
        this.abierto = true;

        try {
            const { tutores } = await api('/tutores?tipo_especialista=academico&disponible=1');

            if (this.seleccionada.asignacion_id === asignacion.asignacion_id) {
                this.candidatos = tutores.filter((tutor) => tutor.tutor_id !== asignacion.tutor.id);
            }
        } catch (error) {
            this.error = error.message;
        } finally {
            this.cargandoCandidatos = false;
        }
    },

    revisar() {
        this.error = '';
        this.errores = validarReasignacion(this.datos);

        if (!Object.keys(this.errores).length) this.confirmando = true;
    },

    async reasignar() {
        if (this.enviando) return;

        this.enviando = true;

        try {
            await api(`/asignaciones/${this.seleccionada.asignacion_id}/reasignar`, {
                method: 'POST',
                body: {
                    nuevo_tutor_id: Number(this.datos.nuevo_tutor_id),
                    motivo_reasignacion: this.datos.motivo_reasignacion.trim(),
                },
            });
            this.abierto = false;
            this.$store.toast.success('Reasignación completada.');
        } catch (error) {
            this.confirmando = false;

            if (error.errores.asignacion) {
                // La fila quedó desactualizada: no tiene sentido seguir en el formulario.
                this.abierto = false;
                this.$store.toast.error(error.errores.asignacion[0]);
            } else {
                this.errores = error.errores;
                this.error = error.message;
            }
        } finally {
            this.enviando = false;
            this.listar();
        }
    },
});
