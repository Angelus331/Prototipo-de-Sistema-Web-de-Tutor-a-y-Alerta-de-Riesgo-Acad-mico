import { authStore } from './stores/auth';

const URL_BASE = import.meta.env.VITE_API_BASE_URL || '/api';
const MENSAJE_GENERICO = 'No se pudo completar la operación.';

function crearError(mensaje, status, errores = {}, data = null) {
    const error = new Error(mensaje);
    error.status = status;
    error.errores = errores;
    error.data = data;

    return error;
}

/**
 * Cliente de la API. El backend responde { ok, mensaje, data, errores }.
 * Con `publico: true` no se envía el token de sesión.
 */
export async function api(ruta, { method = 'GET', body = null, publico = false } = {}) {
    const token = publico ? null : sessionStorage.getItem('tutoria_token');
    const headers = { Accept: 'application/json' };

    if (token) {
        headers.Authorization = `Bearer ${token}`;
    }

    let cuerpo = body;

    if (body && !(body instanceof FormData)) {
        headers['Content-Type'] = 'application/json';
        cuerpo = JSON.stringify(body);
    }

    let respuesta;

    try {
        respuesta = await fetch(`${URL_BASE}${ruta}`, { method, headers, body: cuerpo });
    } catch {
        throw crearError('No hay conexión con el servidor. Inténtalo nuevamente.', 0);
    }

    const json = await respuesta.json().catch(() => null);

    if (respuesta.ok && json && json.ok !== false) {
        return json.data;
    }

    if (respuesta.status === 401 && token) {
        authStore.clear();
        window.location.assign('/login?expirada=1');
    }

    // Cuando no hay errores por campo el backend envía un arreglo vacío.
    const errores = json?.errores && !Array.isArray(json.errores) ? json.errores : {};

    let mensaje = json?.mensaje || MENSAJE_GENERICO;

    if (respuesta.status >= 500) {
        mensaje = 'Ocurrió un error en el servidor. Inténtalo más tarde.';
    } else if (respuesta.status === 429 && !json?.mensaje) {
        mensaje = 'Demasiados intentos. Espera un momento antes de volver a probar.';
    }

    throw crearError(mensaje, respuesta.status, errores, json?.data ?? null);
}
