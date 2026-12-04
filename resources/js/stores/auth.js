const CLAVE_TOKEN = 'tutoria_token';
const CLAVE_USUARIO = 'tutoria_user';

const INICIOS = {
    estudiante: '/estudiante/dashboard',
    tutor: '/tutor/dashboard',
    bienestar: '/bienestar/dashboard',
    autoridad: '/autoridad/dashboard',
};

export const authStore = {
    token: sessionStorage.getItem(CLAVE_TOKEN),
    user: JSON.parse(sessionStorage.getItem(CLAVE_USUARIO) || 'null'),

    isAuthenticated() {
        return Boolean(this.token);
    },

    setSession(token, user) {
        this.token = token;
        this.user = user;
        sessionStorage.setItem(CLAVE_TOKEN, token);
        sessionStorage.setItem(CLAVE_USUARIO, JSON.stringify(user));
    },

    clear() {
        this.token = null;
        this.user = null;
        sessionStorage.removeItem(CLAVE_TOKEN);
        sessionStorage.removeItem(CLAVE_USUARIO);
    },

    homePath() {
        return INICIOS[this.user?.rol] || '/';
    },
};
