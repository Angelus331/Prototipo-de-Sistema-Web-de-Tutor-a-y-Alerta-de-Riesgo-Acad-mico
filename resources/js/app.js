import './bootstrap';
import Alpine from 'alpinejs';
import { authStore } from './stores/auth';
import { toastStore } from './stores/toast';
import { estiloEstado } from './utils/risk';
import { fecha, fechaHora, nombreDia, numero, porcentaje } from './utils/format';
import shell from './pages/shell';
import publicSimulador from './pages/public-simulador';
import authLogin from './pages/auth-login';
import authActivacion from './pages/auth-activacion';
import bienestarDashboard from './pages/bienestar-dashboard';
import bienestarCargas from './pages/bienestar-cargas';
import bienestarCargaDetalle from './pages/bienestar-carga-detalle';
import bienestarConfiguracion from './pages/bienestar-configuracion';
import bienestarTutores from './pages/bienestar-tutores';
import bienestarAsignaciones from './pages/bienestar-asignaciones';
import citas from './pages/citas';

window.Alpine = Alpine;

Alpine.store('auth', authStore);
Alpine.store('toast', toastStore);

Alpine.magic('estado', () => estiloEstado);
Alpine.magic('formato', () => ({ fecha, fechaHora, nombreDia, numero, porcentaje }));

Object.entries({
    shell,
    publicSimulador,
    authLogin,
    authActivacion,
    bienestarDashboard,
    bienestarCargas,
    bienestarCargaDetalle,
    bienestarConfiguracion,
    bienestarTutores,
    bienestarAsignaciones,
    citas,
}).forEach(([nombre, componente]) => Alpine.data(nombre, componente));

Alpine.start();
