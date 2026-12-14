# Sistema Web de Tutoría y Alerta de Riesgo Académico — UNAP

Prototipo web desarrollado en **Laravel 12**, **Tailwind CSS v4**, **Alpine.js** y **Chart.js** para la detección temprana de riesgo académico, asignación automática de tutores, agendamiento de citas, seguimiento confidencial de sesiones, simulador de promedios y reportes institucionales.

## Arquitectura e integración modular

La lógica de los laboratorios del proyecto se encuentra fragmentada e integrada por capas siguiendo principios de alta cohesión, bajo acoplamiento e inversión de dependencias:

- **Contratos (`app/Contracts/`):** `INotificacion`, `IAsignacionTutor`.
- **Servicios (`app/Services/`):** `CargaMasivaService`, `RiskService`, `AsignacionService`, `NotificacionService`, `CitaService`, `SeguimientoService`, `ReporteService`, `AuditService`.
- **Patrón Observer (`app/Events/`, `app/Listeners/`):** `RiesgoCriticoDetectado` → `EnviarAlertaRiesgoListener`.
- **Seguridad y Confidencialidad (`RNF02`):** autenticación MFA con OTP, cifrado `encrypted` en observaciones/compromisos de `SesionTutoria`, `SesionTutoriaPolicy`, bloqueo temporal de login/OTP, límites por correo/IP, auditoría con redacción de datos sensibles y visor para Bienestar (`/bienestar/auditoria`).
- **Identidad visual (Modelo A — Institucional Moderno UNAP):** paleta azul marino (`#0F2A4A`) con acentos en azul royal (`#1D4ED8`) y dorado institucional (`#D97706`), bandeja interactiva de notificaciones en el topbar, carga CSV Drag & Drop con descarga de plantilla, simulador con barra umbral en `11.0` y reapertura de escenarios, notas psicológicas con difuminado/revelado y exportación de reportes a CSV/PDF.
- **Respaldo histórico de laboratorios:** los scripts originales de laboratorio se archivan sin tildes en `docs/laboratorios/`.

## Controles de seguridad implementados

- **Validación y sanitización:** el CSV se limpia de BOM/caracteres de control, se limitan longitudes, se valida el correo institucional y se rechazan fórmulas (`=`, `+`, `-`, `@`) para evitar inyección CSV.
- **Auditoría y trazabilidad:** `AuditService` registra acción, entidad, usuario e IP; los detalles pasan por un redactor que oculta contraseñas, tokens, OTP y enmascara correos.
- **Fuerza bruta y abuso:** límites por minuto para login, OTP y activación; tras 5 fallos se aplica un bloqueo temporal de 15 minutos, se audita el evento y se genera una notificación interna.
- **Datos sensibles y secretos:** sesiones cifradas, logs con redacción automática, variables sensibles fuera de Git y comando para revocar tokens/OTP/activaciones:

```bash
php artisan security:rotate-tokens
```

En producción configure `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` y use HTTPS.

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

## Despliegue con Docker / Railway

El `Dockerfile` usa una etapa de Node para compilar Vite y sirve la aplicación con Apache en producción. El arranque genera `APP_KEY` solo si no existe, ejecuta migraciones, siembra el catálogo de escuelas y, opcionalmente, los datos demo con `SEED_DEMO=true`.

Variables mínimas en Railway:

```env
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...
APP_URL=https://tu-dominio.up.railway.app
DB_CONNECTION=pgsql
DATABASE_URL=${{Postgres.DATABASE_URL}}
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
MAIL_MAILER=smtp
MAIL_HOST=mailpit.railway.internal
MAIL_PORT=1025
MAIL_FROM_ADDRESS=no-reply@unap.edu.pe
SEED_DEMO=true
```

Para una demo sin proveedor externo, agrega un servicio `axllent/mailpit` en el mismo proyecto y protege su UI con `MP_UI_AUTH`. La aplicación envía los OTP a `mailpit.railway.internal:1025` y el buzón se consulta desde el dominio público de Mailpit. Para correo real, reemplaza `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME` y `MAIL_PASSWORD` por los del proveedor SMTP.

Agrega el plugin PostgreSQL, define `RAILWAY_TOKEN` o ejecuta `railway login`, y despliega con `railway up`. El archivo `railway.json` configura el build por Dockerfile y el healthcheck `/up`. Si el contenedor no está expuesto directamente, configura `TRUSTED_PROXIES` con las IPs del proxy de la plataforma; evita `*` cuando sea posible.

## Ejecución de pruebas automatizadas

```bash
php artisan test
```

Incluye pruebas unitarias y de integración para autenticación OTP, carga masiva CSV (`CP01`–`CP03`), notificaciones y exportación CSV, citas, tutores, sesiones, simulador, reportes, configuración y correos en español.
