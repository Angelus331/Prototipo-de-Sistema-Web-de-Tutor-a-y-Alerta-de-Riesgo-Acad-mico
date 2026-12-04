import { api } from '../api';

// Guard de las páginas privadas. Es solo experiencia de usuario: quien autoriza es la API.
export default (rolRequerido) => ({
    listo: false,
    error: '',
    menuAbierto: false,
    saliendo: false,

    init() {
        this.verificar();
    },

    async verificar() {
        const auth = this.$store.auth;

        if (!auth.isAuthenticated()) {
            window.location.replace('/login');
            return;
        }

        this.error = '';

        try {
            const usuario = await api('/auth/me');
            auth.setSession(auth.token, usuario);

            if (usuario.rol !== rolRequerido) {
                window.location.replace(auth.homePath());
                return;
            }

            this.listo = true;
        } catch (error) {
            // El 401 ya lo gestiona el cliente de la API.
            if (error.status !== 401) this.error = error.message;
        }
    },

    async cerrarSesion() {
        this.saliendo = true;

        try {
            await api('/auth/logout', { method: 'POST' });
        } catch {
            // La sesión local se limpia aunque el servidor no responda.
        }

        this.$store.auth.clear();
        window.location.assign('/login');
    },
});
