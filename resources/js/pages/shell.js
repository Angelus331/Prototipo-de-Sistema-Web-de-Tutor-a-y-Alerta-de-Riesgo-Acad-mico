import { api } from '../api';

// Guard de las páginas privadas + bandeja de notificaciones del topbar.
export default (rolRequerido) => ({
    listo: false,
    error: '',
    menuAbierto: false,
    saliendo: false,
    notificaciones: [],
    noLeidas: 0,
    panelNotificaciones: false,
    cargandoNotificaciones: false,
    tema: localStorage.getItem('tutoria_tema') || 'institucional',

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
            this.cargarNotificaciones();
        } catch (error) {
            if (error.status !== 401) this.error = error.message;
        }
    },

    async cargarNotificaciones() {
        this.cargandoNotificaciones = true;
        try {
            const data = await api('/notificaciones');
            this.notificaciones = data.notificaciones ?? [];
            this.noLeidas = data.no_leidas ?? 0;
        } catch {
            // La bandeja es complementaria; no interrumpe la pantalla principal.
        } finally {
            this.cargandoNotificaciones = false;
        }
    },

    alternarTema() {
        this.tema = this.tema === 'institucional' ? 'bienestar' : 'institucional';
        localStorage.setItem('tutoria_tema', this.tema);
        document.documentElement.dataset.tema = this.tema;
    },

    alternarNotificaciones() {
        this.panelNotificaciones = !this.panelNotificaciones;
        if (this.panelNotificaciones) {
            this.cargarNotificaciones();
        }
    },

    async marcarLeida(item) {
        if (item.leida) return;
        item.leida = true;
        this.noLeidas = Math.max(0, this.noLeidas - 1);
        try {
            await api(`/notificaciones/${item.id}/leer`, { method: 'PATCH' });
        } catch {
            this.cargarNotificaciones();
        }
    },

    async marcarTodasLeidas() {
        this.notificaciones.forEach((n) => (n.leida = true));
        this.noLeidas = 0;
        try {
            await api('/notificaciones/leer-todas', { method: 'PATCH' });
        } catch {
            this.cargarNotificaciones();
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
