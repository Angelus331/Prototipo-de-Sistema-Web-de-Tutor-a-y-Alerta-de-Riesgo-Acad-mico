import { api } from '../api';
import { horaActual, hoy } from '../utils/format';
import { historialSesiones } from '../utils/sesiones';
import { admiteSesion, validarSesion } from '../utils/validation';
import { porPrioridad } from './tutor-estudiantes';

const PASOS = ['Estudiante y cita', 'Contenido', 'Revisión'];

const CAMPOS_POR_PASO = { 1: ['estudiante_id', 'cita_id'], 2: ['fecha_sesion', 'observaciones', 'compromisos'] };

// No se envían `tipo_atencion` ni `es_confidencial`: el backend los deriva del especialista.
const sesionNueva = () => ({ estudiante_id: '', cita_id: '', fecha_sesion: hoy(), resultado: 'asistio', observaciones: '', compromisos: '' });

export default () => ({
    ...historialSesiones(),
    pasos: PASOS,
    paso: 1,
    hoy: hoy(),

    estudiantes: [],
    citas: [],
    cargando: true,
    errorCarga: '',

    formulario: sesionNueva(),
    errores: {},
    error: '',
    enviando: false,

    estudianteElegido() {
        return this.estudiantes.find((e) => e.estudiante_id === Number(this.formulario.estudiante_id)) ?? null;
    },

    citasDisponibles() {
        const id = Number(this.formulario.estudiante_id);

        return this.citas.filter((cita) => cita.estudiante?.id === id && admiteSesion(cita, { hoy: this.hoy, ahora: horaActual() }));
    },

    citaElegida() {
        return this.citas.find((cita) => cita.cita_id === Number(this.formulario.cita_id)) ?? null;
    },

    textoCita(cita) {
        return cita ? `${this.$formato.fecha(cita.fecha)}, ${cita.hora_inicio}–${cita.hora_fin}` : 'Sin cita asociada';
    },

    init() {
        this.cargar();
    },

    async cargar() {
        this.cargando = true;
        this.errorCarga = '';

        try {
            const [listado, agenda] = await Promise.all([api('/tutor/estudiantes'), api('/citas')]);
            this.estudiantes = listado.estudiantes.sort(porPrioridad);
            this.citas = agenda.citas;
        } catch (error) {
            this.errorCarga = error.message;
            return;
        } finally {
            this.cargando = false;
        }

        await this.preseleccionar();
    },

    // Admite llegar desde el listado o la agenda con ?estudiante=&cita=
    async preseleccionar() {
        const parametros = new URLSearchParams(window.location.search);
        const estudiante = Number(parametros.get('estudiante'));

        if (!this.estudiantes.some((e) => e.estudiante_id === estudiante)) return;

        // Las opciones de cada lista deben existir antes de asignar su valor.
        await this.$nextTick();
        this.formulario.estudiante_id = String(estudiante);
        this.cargarHistorial(estudiante);

        const cita = this.citasDisponibles().find((c) => c.cita_id === Number(parametros.get('cita')));
        if (!cita) return;

        await this.$nextTick();
        this.formulario.cita_id = String(cita.cita_id);
        this.elegirCita();
    },

    elegirEstudiante() {
        this.formulario.cita_id = '';
        this.errores = {};
        this.error = '';
        this.filtrosHistorial = { desde: '', hasta: '', texto: '' };
        this.cargarHistorial(Number(this.formulario.estudiante_id));
    },

    elegirCita() {
        const cita = this.citaElegida();
        if (cita) this.formulario.fecha_sesion = cita.fecha;
    },

    erroresDelPaso(paso) {
        this.hoy = hoy();
        const errores = validarSesion(this.formulario, { hoy: this.hoy });

        return Object.fromEntries(Object.entries(errores).filter(([campo]) => CAMPOS_POR_PASO[paso].includes(campo)));
    },

    siguiente() {
        this.error = '';
        this.errores = this.erroresDelPaso(this.paso);

        if (Object.keys(this.errores).length) {
            this.error = 'Revisa los campos marcados.';
            return;
        }

        this.irA(this.paso + 1);
    },

    anterior() {
        this.error = '';
        this.errores = {};
        this.irA(this.paso - 1);
    },

    irA(paso) {
        this.paso = paso;
        this.$nextTick(() => this.$refs[`titulo${paso}`]?.focus());
    },

    // Enter o el botón principal: avanza y solo registra desde la revisión.
    enviar() {
        return this.paso < PASOS.length ? this.siguiente() : this.registrar();
    },

    async registrar() {
        if (this.enviando) return;

        this.enviando = true;
        this.error = '';
        this.errores = {};

        const datos = { ...this.formulario };
        const noAsistio = datos.resultado === 'no_asistio';

        try {
            await api('/tutor/sesiones', {
                method: 'POST',
                body: {
                    estudiante_id: Number(datos.estudiante_id),
                    cita_id: datos.cita_id ? Number(datos.cita_id) : null,
                    fecha_sesion: datos.fecha_sesion,
                    resultado: datos.resultado,
                    observaciones: noAsistio ? null : datos.observaciones.trim(),
                    compromisos: noAsistio ? null : (datos.compromisos.trim() || null),
                },
            });

            this.$store.toast.success(noAsistio ? 'No asistencia registrada.' : 'Sesión registrada.');
            this.formulario = { ...sesionNueva(), estudiante_id: datos.estudiante_id };
            this.irA(1);
            this.cargarHistorial(Number(datos.estudiante_id));
            this.actualizarCitas();
        } catch (error) {
            this.errores = error.errores;
            this.error = error.message;

            if (error.errores.cita_id) {
                this.formulario.cita_id = '';
                this.actualizarCitas();
            }

            const paso = [1, 2].find((p) => CAMPOS_POR_PASO[p].some((campo) => error.errores[campo]));
            if (paso) this.irA(paso);
        } finally {
            this.enviando = false;
        }
    },

    async actualizarCitas() {
        try {
            this.citas = (await api('/citas')).citas;
        } catch (error) {
            this.$store.toast.error(error.message);
        }
    },
});
