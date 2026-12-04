import { api } from '../api';
import { estaVacio, pesosCompletos, sumaPesos, validarSimulacion } from '../utils/validation';

let siguienteId = 0;

const unidad = (nombre, peso) => ({ id: ++siguienteId, nombre, peso, nota: '' });

// La página pública solo calcula; el estudiante autenticado además guarda y consulta su historial.
export default ({ autenticado = false } = {}) => ({
    autenticado,
    historial: [],
    cargandoHistorial: autenticado,
    errorHistorial: '',
    aviso: '',
    nombreCurso: '',
    unidades: [unidad('Unidad 1', 0.3), unidad('Unidad 2', 0.35), unidad('Unidad 3', 0.35)],
    errores: {},
    error: '',
    resultado: null,
    cargando: false,

    init() {
        // Un resultado deja de ser válido en cuanto cambian los datos.
        this.$watch('unidades', () => (this.resultado = null));

        if (this.autenticado) this.cargarHistorial();
    },

    async cargarHistorial() {
        this.cargandoHistorial = true;
        this.errorHistorial = '';

        try {
            this.historial = (await api('/simulador/historial')).historial;
        } catch (error) {
            this.errorHistorial = error.message;
        } finally {
            this.cargandoHistorial = false;
        }
    },

    textoNotaMinima(nota) {
        if (nota === null) return '—';

        return nota <= 0 ? 'Ya asegurada' : this.$formato.numero(nota, 2);
    },

    get suma() {
        return sumaPesos(this.unidades);
    },

    get pesosValidos() {
        return pesosCompletos(this.unidades);
    },

    agregar() {
        this.unidades.push(unidad(`Unidad ${this.unidades.length + 1}`, ''));
    },

    quitar(indice) {
        this.unidades.splice(indice, 1);
        this.errores = {};
    },

    get mensajeResultado() {
        const r = this.resultado;
        if (!r) return '';

        if (r.peso_restante <= 0) {
            return r.es_posible_aprobar
                ? 'Con todas las notas registradas, apruebas el curso.'
                : 'Con todas las notas registradas, no alcanzas la nota aprobatoria.';
        }

        if (r.nota_minima_restante <= 0) {
            return 'Ya tienes asegurada la nota aprobatoria con las unidades registradas.';
        }

        if (!r.es_posible_aprobar) {
            return 'Aun con 20 en las unidades pendientes no alcanzarías 11. Busca orientación con tu tutor.';
        }

        return `Necesitas un promedio mínimo de ${this.$formato.numero(r.nota_minima_restante, 2)} en las unidades pendientes.`;
    },

    async calcular(guardar = false) {
        if (this.cargando) return;

        this.aviso = '';
        this.error = '';
        this.resultado = null;
        this.errores = validarSimulacion(this.nombreCurso, this.unidades);

        if (Object.keys(this.errores).length) {
            this.error = 'Revisa los campos marcados.';
            return;
        }

        this.cargando = true;

        try {
            this.resultado = await api('/simulador/calcular', {
                method: 'POST',
                publico: !this.autenticado,
                body: {
                    nombre_curso: this.nombreCurso.trim(),
                    guardar_escenario: this.autenticado && guardar,
                    // La clave `nota` debe enviarse siempre, aunque esté vacía.
                    unidades: this.unidades.map((u) => ({
                        nombre: u.nombre.trim(),
                        peso: Number(u.peso),
                        nota: estaVacio(u.nota) ? null : Number(u.nota),
                    })),
                },
            });

            if (this.autenticado && guardar) {
                if (this.resultado.guardado) {
                    this.$store.toast.success('Escenario guardado.');
                    this.cargarHistorial();
                } else {
                    this.aviso = 'Se calculó el resultado, pero no se guardó. Vuelve a iniciar sesión e inténtalo otra vez.';
                }
            }
        } catch (error) {
            this.errores = error.errores;
            this.error = error.message;
        } finally {
            this.cargando = false;
        }
    },
});
