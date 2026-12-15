import { api } from '../api';

const SEGUNDOS_OTP = 10 * 60;

export default () => ({
    paso: 'credenciales',
    email: '',
    password: '',
    verPassword: false,
    codigo: '',
    digitos: ['', '', '', '', '', ''],
    tokenTemporal: null,
    destino: '',
    segundos: 0,
    temporizador: null,
    cargando: false,
    errores: {},
    error: '',
    aviso: '',
    cuentaPendiente: false,

    init() {
        if (this.$store.auth.isAuthenticated()) {
            window.location.replace(this.$store.auth.homePath());
            return;
        }

        const parametros = new URLSearchParams(window.location.search);

        if (parametros.has('activada')) this.aviso = 'Cuenta activada. Ya puedes iniciar sesión.';
        if (parametros.has('expirada')) this.aviso = 'Tu sesión terminó. Vuelve a iniciar sesión.';
    },

    destroy() {
        clearInterval(this.temporizador);
    },

    get tiempoRestante() {
        const minutos = Math.floor(this.segundos / 60);
        const resto = String(this.segundos % 60).padStart(2, '0');

        return `${minutos}:${resto}`;
    },

    limpiarMensajes() {
        this.errores = {};
        this.error = '';
        this.aviso = '';
    },

    reiniciarDigitos() {
        this.digitos = ['', '', '', '', '', ''];
        this.codigo = '';
    },

    actualizarDigito(indice, evento) {
        const soloNumeros = (evento.target.value || '').replace(/\D/g, '');
        if (!soloNumeros) {
            this.digitos[indice] = '';
            this.codigo = this.digitos.join('');
            return;
        }

        const caracteres = soloNumeros.slice(0, 6 - indice).split('');
        caracteres.forEach((c, offset) => {
            this.digitos[indice + offset] = c;
        });
        this.codigo = this.digitos.join('');

        const siguiente = Math.min(5, indice + caracteres.length);
        this.$nextTick(() => this.$refs[`otp${siguiente}`]?.focus());
    },

    retrocederDigito(indice, evento) {
        if (evento.key === 'Backspace' && !this.digitos[indice] && indice > 0) {
            this.digitos[indice - 1] = '';
            this.codigo = this.digitos.join('');
            this.$nextTick(() => this.$refs[`otp${indice - 1}`]?.focus());
        }
    },

    pegarOtp(evento) {
        const texto = (evento.clipboardData?.getData('text') || '').replace(/\D/g, '').slice(0, 6);
        if (!texto) return;
        evento.preventDefault();
        this.digitos = Array.from({ length: 6 }, (_, i) => texto[i] || '');
        this.codigo = this.digitos.join('');
        const foco = Math.min(5, texto.length);
        this.$nextTick(() => this.$refs[`otp${foco}`]?.focus());
    },

    iniciarContador() {
        clearInterval(this.temporizador);
        const limite = Date.now() + SEGUNDOS_OTP * 1000;
        const actualizar = () => {
            this.segundos = Math.max(0, Math.round((limite - Date.now()) / 1000));
            if (this.segundos === 0) clearInterval(this.temporizador);
        };

        actualizar();
        this.temporizador = setInterval(actualizar, 1000);
    },

    async iniciarSesion() {
        if (this.cargando) return;

        this.limpiarMensajes();
        this.cuentaPendiente = false;
        this.cargando = true;

        try {
            const data = await api('/auth/login', {
                method: 'POST',
                publico: true,
                body: { email: this.email.trim(), password: this.password },
            });

            if (data.access_token) {
                this.password = '';
                this.$store.auth.setSession(data.access_token, data.usuario);
                window.location.assign(data.ruta_inicio || this.$store.auth.homePath());
                return;
            }

            this.tokenTemporal = data.token_temporal;
            this.destino = data.destino_otp;
            this.reiniciarDigitos();
            this.paso = 'otp';
            this.iniciarContador();
            this.$nextTick(() => this.$refs.otp0?.focus());
        } catch (error) {
            this.paso = 'credenciales';
            this.errores = error.errores;
            this.error = error.errores.email?.[0] ?? error.message;
            this.cuentaPendiente = error.data?.estado_cuenta === 'pendiente_activacion';
        } finally {
            this.cargando = false;
        }
    },

    async verificar() {
        if (this.cargando) return;

        this.limpiarMensajes();
        this.codigo = this.digitos.join('');

        if (!/^\d{6}$/.test(this.codigo)) {
            this.errores = { codigo_otp: ['Ingresa los 6 dígitos del código de verificación.'] };
            return;
        }

        this.cargando = true;

        try {
            const data = await api('/auth/verificar-otp', {
                method: 'POST',
                publico: true,
                body: { token_temporal: this.tokenTemporal, codigo_otp: this.codigo },
            });

            this.password = '';
            this.$store.auth.setSession(data.access_token, data.usuario);
            window.location.assign(data.ruta_inicio || this.$store.auth.homePath());
        } catch (error) {
            this.errores = error.errores;
            this.reiniciarDigitos();

            if (error.status === 429) {
                this.volver();
                this.error = `${error.message} Inicia sesión otra vez para recibir un código nuevo.`;
            } else {
                this.error = error.message;
                this.$nextTick(() => this.$refs.otp0?.focus());
            }
        } finally {
            this.cargando = false;
        }
    },

    volver() {
        clearInterval(this.temporizador);
        this.limpiarMensajes();
        this.paso = 'credenciales';
        this.password = '';
        this.reiniciarDigitos();
        this.tokenTemporal = null;
    },

    async reenviarActivacion() {
        if (this.cargando) return;

        this.limpiarMensajes();

        if (!this.email.trim()) {
            this.errores = { email: ['Escribe tu correo institucional.'] };
            this.error = this.errores.email[0];
            return;
        }

        this.cargando = true;

        try {
            await api('/auth/reenviar-activacion', { method: 'POST', publico: true, body: { email: this.email.trim() } });
            this.aviso = 'Enviamos un nuevo enlace de activación a tu correo.';
        } catch (error) {
            this.error = error.errores.email?.[0] ?? error.message;
        } finally {
            this.cargando = false;
        }
    },
});
