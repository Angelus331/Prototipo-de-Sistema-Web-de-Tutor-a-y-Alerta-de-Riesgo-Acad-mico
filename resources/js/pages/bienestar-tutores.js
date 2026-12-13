import { api } from '../api';
import { DIAS } from '../utils/format';
import { validarTutor } from '../utils/validation';

const bloqueNuevo = () => ({ dia_semana: 1, hora_inicio: '', hora_fin: '' });

const tutorNuevo = () => ({
    nombres: '',
    apellidos: '',
    email: '',
    tipo_especialista: 'academico',
    escuela_id: '',
    capacidad_maxima: 15,
    horarios: [bloqueNuevo()],
});

export default () => ({
    dias: DIAS,
    escuelas: [],
    errorEscuelas: '',
    tutores: [],
    filtros: { tipo_especialista: '', escuela_id: '' },
    cargando: true,
    errorLista: '',
    consulta: 0,
    reenviando: null,
    formulario: tutorNuevo(),
    enviando: false,
    errores: {},
    error: '',

    init() {
        this.cargarEscuelas();
        this.listar();
    },

    async cargarEscuelas() {
        this.errorEscuelas = '';

        try {
            this.escuelas = (await api('/escuelas')).escuelas;
        } catch (error) {
            this.errorEscuelas = error.message;
        }
    },

    async listar() {
        const consulta = ++this.consulta;
        this.cargando = true;
        this.errorLista = '';

        const parametros = new URLSearchParams(Object.entries(this.filtros).filter(([, valor]) => valor !== ''));

        try {
            const { tutores } = await api(`/tutores?${parametros}`);
            if (consulta === this.consulta) this.tutores = tutores;
        } catch (error) {
            if (consulta === this.consulta) this.errorLista = error.message;
        } finally {
            if (consulta === this.consulta) this.cargando = false;
        }
    },

    agregarBloque() {
        this.formulario.horarios.push(bloqueNuevo());
    },

    quitarBloque(indice) {
        this.formulario.horarios.splice(indice, 1);
        // Los errores por índice dejan de corresponder a las filas.
        this.errores = {};
    },

    async crear() {
        if (this.enviando) return;

        this.error = '';
        this.errores = validarTutor(this.formulario);

        if (Object.keys(this.errores).length) {
            this.error = 'Revisa los campos marcados.';
            return;
        }

        const datos = this.formulario;
        this.enviando = true;

        try {
            await api('/admin/tutores', {
                method: 'POST',
                body: {
                    ...datos,
                    nombres: datos.nombres.trim(),
                    apellidos: datos.apellidos.trim(),
                    email: datos.email.trim().toLowerCase(),
                    escuela_id: datos.escuela_id === '' ? null : Number(datos.escuela_id),
                    capacidad_maxima: Number(datos.capacidad_maxima),
                    horarios: datos.horarios.map((bloque) => ({ ...bloque, dia_semana: Number(bloque.dia_semana) })),
                },
            });
            this.$store.toast.success('Tutor creado; activación enviada.');
            this.formulario = tutorNuevo();
            this.listar();
        } catch (error) {
            this.errores = error.errores;
            this.error = error.message;
        } finally {
            this.enviando = false;
        }
    },

    async reenviar(tutor) {
        if (this.reenviando) return;

        this.reenviando = tutor.tutor_id;

        try {
            await api('/auth/reenviar-activacion', { method: 'POST', body: { email: tutor.email } });
            this.$store.toast.success('Enlace de activación reenviado.');
        } catch (error) {
            this.$store.toast.error(error.message);
        } finally {
            this.reenviando = null;
        }
    },
});
