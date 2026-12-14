# Sistema Web de Tutoría y Alerta de Riesgo Académico — UNAP

Prototipo web desarrollado en **Laravel 12**, **Tailwind CSS v4**, **Alpine.js** y **Chart.js** para la detección temprana de riesgo académico, asignación automática de tutores, agendamiento de citas, seguimiento confidencial de sesiones, simulador de promedios y reportes institucionales.

## Arquitectura e integración modular

La lógica de los laboratorios del proyecto se encuentra fragmentada e integrada por capas siguiendo principios de alta cohesión, bajo acoplamiento e inversión de dependencias:

- **Contratos (`app/Contracts/`):** `INotificacion`, `IAsignacionTutor`.
- **Servicios (`app/Services/`):** `CargaMasivaService`, `RiskService`, `AsignacionService`, `NotificacionService`, `CitaService`, `SeguimientoService`, `ReporteService`, `AuditService`.
- **Patrón Observer (`app/Events/`, `app/Listeners/`):** `RiesgoCriticoDetectado` → `EnviarAlertaRiesgoListener`.
- **Seguridad y Confidencialidad (`RNF02`):** autenticación MFA con código OTP de 6 dígitos, cifrado `encrypted` en observaciones y compromisos de `SesionTutoria`, `SesionTutoriaPolicy`, limitación de intentos (`throttle`) y visor de auditoría para Bienestar (`/bienestar/auditoria`).
- **Identidad visual (Modelo A — Institucional Moderno UNAP):** paleta azul marino (`#0F2A4A`) con acentos en azul royal (`#1D4ED8`) y dorado institucional (`#D97706`), bandeja interactiva de notificaciones en el topbar, carga CSV Drag & Drop con descarga de plantilla, simulador con barra umbral en `11.0` y reapertura de escenarios, notas psicológicas con difuminado/revelado y exportación de reportes a CSV/PDF.
- **Respaldo histórico de laboratorios:** los scripts originales de laboratorio se archivan sin tildes en `docs/laboratorios/`.

## Requisitos

- PHP >= 8.2
- Composer
- Node.js >= 20 y npm
- PostgreSQL (o SQLite para pruebas locales)

## Instalación y puesta en marcha

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
```

Para ejecutar en desarrollo (servidor Laravel, colas y Vite):

```bash
composer run dev
```

## Credenciales demo (`DatabaseSeeder`)

Contraseña general para cuentas demo: `Unap2026*`

| Rol | Correo institucional |
| :--- | :--- |
| Bienestar Universitario | `bienestar@unap.edu.pe` |
| Tutor Académico | `tutor@unap.edu.pe` |
| Psicólogo | `psicologo@unap.edu.pe` |
| Estudiante | `202089@unap.edu.pe` |
| Autoridad de Facultad | `autoridad@unap.edu.pe` |

*(En entorno local, los códigos OTP y alertas por correo pueden consultarse en Mailpit `http://127.0.0.1:8025` o en `storage/logs/laravel.log` según `MAIL_MAILER`).*

## Ejecución de pruebas automatizadas

```bash
php artisan test
```

Incluye pruebas unitarias y de integración para autenticación OTP, carga masiva CSV (`CP01`–`CP03`), notificaciones y exportación CSV, citas, tutores, sesiones, simulador, reportes, configuración y correos en español.
