import { api } from '../api';
import { estaVacio, pesosCompletos, sumaPesos, validarSimulacion } from '../utils/validation';

let siguienteId = 0;

const unidad = (nombre, peso, nota = '') => ({ id: ++siguienteId, nombre, peso, nota });

// La página pública solo calcula; el estudiante autenticado además guarda y reabre su historial.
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

    reabrir(item) {
        if (!Array.isArray(item.unidades) || !item.unidades.length) {
            this.$store.toast.error('Este escenario no tiene unidades detalladas para reabrir.');
            return;
        }

        this.nombreCurso = item.nombre_curso;
        this.unidades = item.unidades.map((u) =>
            unidad(u.nombre, u.peso, u.nota === null || u.nota === undefined ? '' : u.nota),
        );
        this.resultado = null;
        this.errores = {};
        this.error = '';
        this.$store.toast.success(`Escenario «${item.nombre_curso}» cargado en el simulador.`);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    },

    textoNotaMinima(nota) {
        if (nota === null) return '—';

        return nota <= 0 ? 'Ya asegurada' : this.$formato.numero(nota, 2);
    },

    get porcentajeBarra() {
        const valor = Number(this.resultado?.promedio_actual_ponderado ?? 0);
        return Math.max(0, Math.min(100, (valor / 20) * 100));
    },

    get colorBarra() {
        const estado = this.resultado?.estado_proyeccion;
        if (estado === 'aprobado') return 'bg-emerald-600';
        if (estado === 'en_riesgo') return 'bg-amber-500';
        return 'bg-rose-600';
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
