import { api } from '../api';
import { DIAS } from '../utils/format';
import { seCruzan, validarTutor } from '../utils/validation';

const DIAS_LABORALES = [1, 2, 3, 4, 5];

const bloqueNuevo = () => ({ dia_semana: 1, hora_inicio: '', hora_fin: '' });

const bloquesComunesPorDefecto = () => [
    { hora_inicio: '08:30', hora_fin: '12:00' },
    { hora_inicio: '14:00', hora_fin: '17:00' },
];

const tutorNuevo = () => ({
    nombres: '',
    apellidos: '',
    email: '',
    tipo_especialista: 'academico',
    escuela_id: '',
    capacidad_maxima: 15,
    modo_horario: 'laboral',
    dias_seleccionados: [...DIAS_LABORALES],
    bloques_comunes: bloquesComunesPorDefecto(),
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

    agregarBloqueComun() {
        this.formulario.bloques_comunes.push({ hora_inicio: '', hora_fin: '' });
    },

    quitarBloqueComun(indice) {
        if (this.formulario.bloques_comunes.length <= 1) return;

        this.formulario.bloques_comunes.splice(indice, 1);
        // Los errores por índice dejan de corresponder a las filas.
        this.errores = {};
    },

    agregarBloque() {
        this.formulario.horarios.push(bloqueNuevo());
    },

    quitarBloque(indice) {
        if (this.formulario.horarios.length <= 1) return;

        this.formulario.horarios.splice(indice, 1);
        // Los errores por índice dejan de corresponder a las filas.
        this.errores = {};
    },

    // Traduce los tres modos de configuración al arreglo que espera el backend.
    horariosParaEnviar() {
        const formulario = this.formulario;

        if (formulario.modo_horario === 'personalizado') {
            return formulario.horarios.map((bloque) => ({
                dia_semana: Number(bloque.dia_semana),
                hora_inicio: bloque.hora_inicio,
                hora_fin: bloque.hora_fin,
            }));
        }

        const dias = formulario.modo_horario === 'laboral'
            ? DIAS_LABORALES
            : formulario.dias_seleccionados;

        return [...dias]
            .sort((a, b) => a - b)
            .flatMap((dia) => formulario.bloques_comunes.map((bloque) => ({
                dia_semana: Number(dia),
                hora_inicio: bloque.hora_inicio,
                hora_fin: bloque.hora_fin,
            })));
    },

    validarHorariosComunes(errores) {
        const formulario = this.formulario;

        if (formulario.modo_horario === 'dias' && !formulario.dias_seleccionados.length) {
            errores.dias_seleccionados = ['Selecciona al menos un día.'];
        }

        formulario.bloques_comunes.forEach((bloque, i) => {
            if (!bloque.hora_inicio) {
                errores[`bloques_comunes.${i}.hora_inicio`] = ['Indica la hora de inicio.'];
            }

            if (!bloque.hora_fin) {
                errores[`bloques_comunes.${i}.hora_fin`] = ['Indica la hora de fin.'];
            } else if (bloque.hora_inicio && bloque.hora_fin <= bloque.hora_inicio) {
                errores[`bloques_comunes.${i}.hora_fin`] = ['La hora de fin debe ser posterior a la de inicio.'];
            }

            const cruza = formulario.bloques_comunes.slice(0, i).some((otro) => seCruzan(bloque, otro));

            if (cruza) {
                errores[`bloques_comunes.${i}.hora_inicio`] = ['El bloque se cruza con otro del mismo horario.'];
            }
        });

        return errores;
    },

    async crear() {
        if (this.enviando) return;

        this.error = '';
        const horarios = this.horariosParaEnviar();
        this.errores = validarTutor({
            ...this.formulario,
            horarios: this.formulario.modo_horario === 'personalizado' ? horarios : [],
        });

        if (this.formulario.modo_horario !== 'personalizado') {
            this.validarHorariosComunes(this.errores);
        }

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
                    nombres: datos.nombres.trim(),
                    apellidos: datos.apellidos.trim(),
                    email: datos.email.trim().toLowerCase(),
                    tipo_especialista: datos.tipo_especialista,
                    escuela_id: datos.escuela_id === '' ? null : Number(datos.escuela_id),
                    capacidad_maxima: Number(datos.capacidad_maxima),
                    horarios,
                },
            });
            this.$store.toast.success('Tutor creado; activación enviada.');
            this.formulario = tutorNuevo();
            this.errores = {};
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
