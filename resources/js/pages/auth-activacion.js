import { api } from '../api';

export default () => ({
    token: new URLSearchParams(window.location.search).get('token'),
    password: '',
    confirmacion: '',
    email: '',
    verPassword: false,
    cargando: false,
    errores: {},
    error: '',
    aviso: '',

    async activar() {
        if (this.cargando) return;

        this.errores = {};
        this.error = '';

        if (this.password.length < 8) {
            this.errores.password = ['La contraseña debe tener al menos 8 caracteres.'];
        } else if (this.password !== this.confirmacion) {
            this.errores.password_confirmation = ['Las contraseñas no coinciden.'];
        }

        if (Object.keys(this.errores).length) return;

        this.cargando = true;

        try {
            await api('/auth/activar-cuenta', {
                method: 'POST',
                publico: true,
                body: { token: this.token, password: this.password, password_confirmation: this.confirmacion },
            });

            // Una sesión previa en la pestaña impediría ver el formulario de acceso.
            this.$store.auth.clear();
            window.location.assign('/login?activada=1');
        } catch (error) {
            this.errores = error.errores;
            this.error = error.message;
            this.cargando = false;
        }
    },

    async reenviar() {
        if (this.cargando) return;

        this.errores = {};
        this.error = '';
        this.aviso = '';
        this.cargando = true;

        try {
            await api('/auth/reenviar-activacion', { method: 'POST', publico: true, body: { email: this.email.trim() } });
            this.aviso = 'Enviamos un nuevo enlace de activación a tu correo.';
        } catch (error) {
            this.errores = error.errores;
            this.error = error.message;
        } finally {
            this.cargando = false;
        }
    },
});
