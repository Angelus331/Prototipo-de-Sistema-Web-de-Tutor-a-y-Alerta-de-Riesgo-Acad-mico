import { api } from '../api';
import { horaActual, hoy } from '../utils/format';
import { admiteSesion, estaVacio, tramosLibres, turnosDisponibles, validarCita } from '../utils/validation';

const citaNueva = () => ({
    estudiante_id: '',
    tutor_id: '',
    fecha: '',
    hora_inicio: '',
    hora_fin: '',
    motivo_consulta: '',
});

const MODIFICABLES = ['confirmada', 'reprogramada'];

// Un mismo componente para los tres roles; `rol` solo decide qué se muestra. La API autoriza.
export default (rol) => ({
    rol,
    hoy: hoy(),

    citas: [],
    filtros: { estado: '', fecha: '' },
    cargando: true,
    errorLista: '',
    consulta: 0,

    tutores: [],
    estudiantes: [],
    errorOpciones: '',

    formularioAbierto: false,
    enEdicion: null,
    formulario: citaNueva(),
    enviando: false,
    errores: {},
    error: '',

    disponibilidad: null,
    consultandoDisponibilidad: false,
    errorDisponibilidad: '',
    consultaDisponibilidad: 0,

    cancelando: false,
    citaPorCancelar: null,
    motivoCancelacion: '',
    erroresCancelacion: {},
    errorCancelacion: '',
    enviandoCancelacion: false,

    get tutorElegido() {
        return this.tutores.find((tutor) => tutor.tutor_id === Number(this.formulario.tutor_id)) ?? null;
    },

    // El tipo no se elige: depende del tutor.
    get tipoCita() {
        if (this.enEdicion) return this.enEdicion.tipo_cita;
        if (!this.tutorElegido) return null;

        return this.tutorElegido.tipo_especialista === 'psicologo' ? 'psicologica' : 'academica';
    },

    // Bienestar no registra ni consulta contenido clínico.
    get pideMotivo() {
        return !this.enEdicion && !(this.rol === 'bienestar' && this.tipoCita === 'psicologica');
    },

    get libres() {
        return this.disponibilidad ? tramosLibres(this.disponibilidad.horarios, this.disponibilidad.ocupados) : [];
    },

    get turnos() {
        return turnosDisponibles(this.libres, { fecha: this.formulario.fecha, hoy: this.hoy, ahora: horaActual() });
    },

    esTurnoElegido(turno) {
        return this.formulario.hora_inicio === turno.hora_inicio && this.formulario.hora_fin === turno.hora_fin;
    },

    elegirTurno(turno) {
        this.formulario.hora_inicio = turno.hora_inicio;
        this.formulario.hora_fin = turno.hora_fin;
        this.errores = {};
        this.error = '';
    },

    init() {
        this.listar();
        if (this.rol !== 'tutor') this.cargarOpciones();
    },

    textoTipo(tipo) {
        return tipo === 'psicologica' ? 'Psicológica' : 'Académica';
    },

    textoMotivo(cita) {
        if (this.rol === 'bienestar' && cita.tipo_cita === 'psicologica') return 'Reservado';

        return cita.motivo_consulta || '—';
    },

    reprogramable(cita) {
        if (typeof cita.puede_reprogramar === 'boolean') return cita.puede_reprogramar;

        return MODIFICABLES.includes(cita.estado)
            && (cita.fecha > this.hoy || (cita.fecha === this.hoy && cita.hora_inicio > horaActual()));
    },

    // Una vez iniciada solo se registra la sesión o la no asistencia.
    cancelable(cita) {
        return ['confirmada', 'reprogramada'].includes(cita.estado)
            && (cita.fecha > this.hoy || (cita.fecha === this.hoy && cita.hora_inicio > horaActual()));
    },

    registrable(cita) {
        return admiteSesion(cita, { hoy: this.hoy, ahora: horaActual() });
    },

    async listar() {
        const consulta = ++this.consulta;
        this.hoy = hoy();
        this.cargando = true;
        this.errorLista = '';

        const parametros = new URLSearchParams(Object.entries(this.filtros).filter(([, valor]) => valor !== ''));

        try {
            const { citas } = await api(`/citas?${parametros}`);

            if (consulta === this.consulta) {
                this.citas = citas.sort((a, b) => b.fecha.localeCompare(a.fecha) || a.hora_inicio.localeCompare(b.hora_inicio));
            }
        } catch (error) {
            if (consulta === this.consulta) this.errorLista = error.message;
        } finally {
            if (consulta === this.consulta) this.cargando = false;
        }
    },

    async cargarOpciones() {
        this.errorOpciones = '';

        try {
            this.tutores = (await api('/tutores')).tutores;

            if (this.rol === 'bienestar') {
                // No existe un listado general: se ofrecen los estudiantes con asignación activa.
                const { asignaciones } = await api('/asignaciones');
                this.estudiantes = [...new Map(asignaciones.map((a) => [a.estudiante.id, a.estudiante])).values()]
                    .sort((a, b) => a.nombre_completo.localeCompare(b.nombre_completo, 'es'));
            }
        } catch (error) {
            this.errorOpciones = error.message;
        }
    },

    abrirFormulario(cita = null) {
        this.enEdicion = cita;
        this.hoy = hoy();
        this.formulario = citaNueva();
        this.errores = {};
        this.error = '';

        if (cita) {
            Object.assign(this.formulario, {
                tutor_id: cita.tutor.id,
                fecha: cita.fecha,
                hora_inicio: cita.hora_inicio,
                hora_fin: cita.hora_fin,
            });
        }

        this.formularioAbierto = true;
        this.consultarDisponibilidad();
        this.$nextTick(() => this.$refs.formulario?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
    },

    cerrarFormulario() {
        this.formularioAbierto = false;
        this.enEdicion = null;
    },

    async consultarDisponibilidad() {
        // El contador descarta respuestas de una selección anterior.
        const consulta = ++this.consultaDisponibilidad;
        const { tutor_id: tutor, fecha } = this.formulario;

        this.disponibilidad = null;
        this.errorDisponibilidad = '';
        this.consultandoDisponibilidad = false;

        if (estaVacio(tutor) || estaVacio(fecha)) return;

        this.consultandoDisponibilidad = true;

        try {
            const datos = await api(`/citas/disponibilidad?${new URLSearchParams({ tutor_id: tutor, fecha })}`);

            if (consulta !== this.consultaDisponibilidad) return;

            this.disponibilidad = {
                horarios: datos.horarios_atencion,
                ocupados: this.sinCitaEnEdicion(datos.bloques_ocupados, fecha),
            };
        } catch (error) {
            if (consulta === this.consultaDisponibilidad) this.errorDisponibilidad = error.message;
        } finally {
            if (consulta === this.consultaDisponibilidad) this.consultandoDisponibilidad = false;
        }
    },

    // Al reprogramar, el bloque que ocupa la propia cita no cuenta como cruce.
    sinCitaEnEdicion(bloques, fecha) {
        const cita = this.enEdicion;

        if (!cita || cita.fecha !== fecha) return bloques;

        return bloques.filter((b) => !(b.hora_inicio === cita.hora_inicio && b.hora_fin === cita.hora_fin));
    },

    validar() {
        this.hoy = hoy();
        const errores = validarCita(this.formulario, this.disponibilidad, { hoy: this.hoy, ahora: horaActual() });

        if (!this.enEdicion) {
            if (this.rol === 'bienestar' && estaVacio(this.formulario.estudiante_id)) errores.estudiante_id = ['Elige el estudiante.'];
            if (estaVacio(this.formulario.tutor_id)) errores.tutor_id = ['Elige el tutor.'];
        }

        return errores;
    },

    cuerpoNuevaCita() {
        const datos = this.formulario;
        const cuerpo = {
            tutor_id: Number(datos.tutor_id),
            tipo_cita: this.tipoCita,
            fecha: datos.fecha,
            hora_inicio: datos.hora_inicio,
            hora_fin: datos.hora_fin,
        };

        // El estudiante nunca envía su identificador: el backend lo toma de la sesión.
        if (this.rol === 'bienestar') cuerpo.estudiante_id = Number(datos.estudiante_id);
        if (this.pideMotivo && !estaVacio(datos.motivo_consulta)) cuerpo.motivo_consulta = datos.motivo_consulta.trim();

        return cuerpo;
    },

    async guardar() {
        if (this.enviando) return;

        this.error = '';
        this.errores = this.validar();

        if (Object.keys(this.errores).length) {
            this.error = 'Revisa los campos marcados.';
            return;
        }

        this.enviando = true;

        try {
            if (this.enEdicion) {
                const { fecha, hora_inicio, hora_fin } = this.formulario;
                await api(`/citas/${this.enEdicion.cita_id}/reprogramar`, { method: 'PATCH', body: { fecha, hora_inicio, hora_fin } });
                this.$store.toast.success('Cita reprogramada.');
            } else {
                await api('/citas', { method: 'POST', body: this.cuerpoNuevaCita() });
                this.$store.toast.success('Cita creada.');
            }

            this.cerrarFormulario();
            this.listar();
        } catch (error) {
            this.errores = error.errores;
            // Sin errores por campo, el mensaje del backend explica el rechazo.
            this.error = error.message;
            if (error.status === 422) this.consultarDisponibilidad();
        } finally {
            this.enviando = false;
        }
    },

    pedirCancelacion(cita) {
        this.citaPorCancelar = cita;
        this.motivoCancelacion = '';
        this.erroresCancelacion = {};
        this.errorCancelacion = '';
        this.cancelando = true;
    },

    async cancelar() {
        if (this.enviandoCancelacion) return;

        this.erroresCancelacion = {};
        this.errorCancelacion = '';

        if (estaVacio(this.motivoCancelacion)) {
            this.erroresCancelacion = { motivo_cancelacion: ['Escribe el motivo.'] };
            return;
        }

        this.enviandoCancelacion = true;
        const id = this.citaPorCancelar.cita_id;

        try {
            await api(`/citas/${id}/cancelar`, { method: 'PATCH', body: { motivo_cancelacion: this.motivoCancelacion.trim() } });
            this.cancelando = false;
            if (this.enEdicion?.cita_id === id) this.cerrarFormulario();
            this.$store.toast.success('Cita cancelada.');
            if (this.formularioAbierto) this.consultarDisponibilidad();
        } catch (error) {
            this.erroresCancelacion = error.errores;
            this.errorCancelacion = error.message;
        } finally {
            this.enviandoCancelacion = false;
            this.listar();
        }
    },
});
