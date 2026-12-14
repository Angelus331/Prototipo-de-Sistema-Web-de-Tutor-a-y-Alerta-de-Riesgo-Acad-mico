import './bootstrap';
import Alpine from 'alpinejs';
import { authStore } from './stores/auth';
import { toastStore } from './stores/toast';
import { estiloEstado } from './utils/risk';
import { fecha, fechaHora, nombreDia, numero, porcentaje } from './utils/format';
import shell from './pages/shell';
import simulador from './pages/simulador';
import authLogin from './pages/auth-login';
import authActivacion from './pages/auth-activacion';
import bienestarDashboard from './pages/bienestar-dashboard';
import bienestarCargas from './pages/bienestar-cargas';
import bienestarCargaDetalle from './pages/bienestar-carga-detalle';
import bienestarConfiguracion from './pages/bienestar-configuracion';
import bienestarTutores from './pages/bienestar-tutores';
import bienestarAsignaciones from './pages/bienestar-asignaciones';
import bienestarAuditoria from './pages/bienestar-auditoria';
import citas from './pages/citas';
import tutorEstudiantes from './pages/tutor-estudiantes';
import tutorEstudianteDetalle from './pages/tutor-estudiante-detalle';
import tutorSesiones from './pages/tutor-sesiones';
import estudianteDashboard from './pages/estudiante-dashboard';
import reportes from './pages/reportes';

window.Alpine = Alpine;

Alpine.store('auth', authStore);
Alpine.store('toast', toastStore);

Alpine.magic('estado', () => estiloEstado);
Alpine.magic('formato', () => ({ fecha, fechaHora, nombreDia, numero, porcentaje }));

Object.entries({
    shell,
    simulador,
    authLogin,
    authActivacion,
    bienestarDashboard,
    bienestarCargas,
    bienestarCargaDetalle,
    bienestarConfiguracion,
    bienestarTutores,
    bienestarAsignaciones,
    bienestarAuditoria,
    citas,
    tutorEstudiantes,
    tutorEstudianteDetalle,
    tutorSesiones,
    estudianteDashboard,
    reportes,
}).forEach(([nombre, componente]) => Alpine.data(nombre, componente));

Alpine.start();
