# Setup externo - Tutoria UNAP (Backend)

Este archivo indica lo que debes hacer **fuera del entorno de código** para que el backend funcione con PostgreSQL y puedas probarlo.

## 1) ¿XAMPP trae PostgreSQL?

**No.** XAMPP normalmente incluye Apache, MariaDB/MySQL, PHP y phpMyAdmin. **No incluye PostgreSQL**.

Para este proyecto tienes 2 opciones:

- **Opción A (recomendada para local Windows):** instalar PostgreSQL en Windows.
- **Opción B:** usar PostgreSQL por Docker (si tienes Docker Desktop).

Puedes seguir usando XAMPP para PHP/Apache si quieres, pero la base de datos será PostgreSQL.

## 2) Instalar PostgreSQL (Opción A)

1. Descarga PostgreSQL para Windows: https://www.postgresql.org/download/windows/
2. Instala (incluye pgAdmin). Durante la instalación define:
   - Usuario: `postgres` (por defecto)
   - Contraseña: la que tú elijas (guárdala)
   - Puerto: `5432`
3. Abre **pgAdmin** o `psql` y crea la base de datos:

```sql
CREATE DATABASE tutoria_unap;
```

Si prefieres por terminal `psql`:

```bash
psql -U postgres
CREATE DATABASE tutoria_unap;
\q
```

## 3) Habilitar extensiones PostgreSQL en PHP (XAMPP)

Tu PHP ya tiene los DLL en `C:\xampp\php\ext\` (`php_pdo_pgsql.dll`, `php_pgsql.dll`), pero **no están habilitadas**.

1. Abre `C:\xampp\php\php.ini`.
2. Busca estas líneas (pueden tener `;` al inicio):

```ini
;extension=pdo_pgsql
;extension=pgsql
```

3. Quita el `;`:

```ini
extension=pdo_pgsql
extension=pgsql
```

4. Guarda y reinicia Apache desde XAMPP Control Panel.
5. Verifica en terminal:

```powershell
php -m | findstr /i pgsql
```

Debe mostrar `pdo_pgsql` y `pgsql`.

## 4) Configurar `.env`

Ya dejé una base en `.env`. Revisa estos valores:

```env
APP_NAME="Tutoria UNAP"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=tutoria_unap
DB_USERNAME=postgres
DB_PASSWORD=TU_PASSWORD_POSTGRES

INSTITUTION_EMAIL_DOMAIN=unap.edu.pe

# Prototipo: no envía correos reales
MAIL_MAILER=log
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_FROM_ADDRESS="no-reply@unap.edu.pe"
MAIL_FROM_NAME="Tutoria UNAP"
```

Importante:
- Cambia `DB_PASSWORD` por tu contraseña real de PostgreSQL.
- Si usas Mailpit, cambia `MAIL_MAILER=smtp`. Si no, deja `log`.

## 5) Instalar dependencias y preparar Laravel

En la carpeta del proyecto:

```powershell
composer install
npm install
php artisan key:generate
```

Si ya hay `APP_KEY`, no pasa nada. Luego limpia cachés:

```powershell
php artisan optimize:clear
```

## 6) Ejecutar migraciones y seeders

Con PostgreSQL encendido y `.env` correcto:

```powershell
php artisan migrate:fresh --seed
```

Esto crea tablas y usuarios demo.

### Usuarios seed (demo)

Todos con contraseña: `Unap2026*`

- Bienestar/admin: `bienestar@unap.edu.pe`
- Tutor académico: `tutor@unap.edu.pe` (`rol=tutor`, `tipo_especialista=academico`)
- Psicólogo: `psicologo@unap.edu.pe` (`rol=tutor`, `tipo_especialista=psicologo`)
- Estudiante en riesgo: `202089@unap.edu.pe`
- Autoridad: `autoridad@unap.edu.pe`

## 7) Configurar correo para demo (sin enviar correos reales)

### Opción recomendada: Mailpit

Mailpit captura OTP/activación en local. No llega correo a nadie real.

1. Instala Mailpit (Windows): https://github.com/axllent/mailpit/releases
2. Ejecuta `mailpit.exe`.
3. Abre la bandeja: http://127.0.0.1:8025
4. En `.env`:

```env
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
```

### Opción simple: log

En `.env` usa `MAIL_MAILER=log`. Los correos se escriben en:

```text
storage/logs/laravel.log
```

## 8) Levantar el backend

```powershell
php artisan serve
```

API base: `http://127.0.0.1:8000/api`

Prueba rápida:

```http
GET /api/health
```

(Actualmente el proyecto tiene endpoints bajo `/api/...`; si agregas `/api/health`, responde. Si no, prueba login.)

## 9) Probar con Postman

Usa `Authorization: Bearer <token>` para endpoints protegidos.

### Flujo recomendado

1. **Login Bienestar**
   - `POST /api/auth/login`
   - body: `{ "email":"bienestar@unap.edu.pe", "password":"Unap2026*" }`
   - Obtienes `token_temporal`.
2. **Ver OTP**
   - Revisa Mailpit o `laravel.log`.
   - `POST /api/auth/verificar-otp`
   - body: `{ "token_temporal":"...", "codigo_otp":"123456" }`
   - Obtienes `access_token`.
3. **Crear tutor/psicólogo** (Bienestar)
   - `POST /api/admin/tutores`
4. **Cargar RF01**
   - `POST /api/riesgo/cargas`
   - Enviar CSV texto con `codigo_estudiante` de 6 dígitos y emails `@unap.edu.pe`.
5. **Simulador público**
   - `POST /api/simulador/calcular` sin token.
6. **Citas / sesiones / reportes** según rol.

## 10) Datos y reglas importantes

- Dominio permitido: `@unap.edu.pe` (configurable por `INSTITUTION_EMAIL_DOMAIN`).
- No hay registro público.
- RF01 crea cuenta solo para riesgo **medio/alto**. Bajo/aprobado se omite.
- Psicólogo = `rol=tutor` + `tipo_especialista=psicologo`.
- Usa solo datos ficticios en demos; no CSV reales.

## 11) Errores comunes

- **could not find driver (pgsql/pdo_pgsql):** habilita extensiones en `php.ini` y reinicia.
- **SQLSTATE connection refused / password authentication failed:** revisa PostgreSQL encendido, puerto, usuario, password y DB.
- **Class "Laravel\Sanctum..." o rutas API no funcionan:** ejecuta `composer install` y `php artisan optimize:clear`.
- **No llega OTP:** revisa Mailpit en 8025 o `storage/logs/laravel.log`.
- **419/CSRF en Postman API:** usa rutas `/api/*` con Bearer token, no cookies CSRF.
- **422 validación:** revisa formato JSON, dominio `@unap.edu.pe`, código 6 dígitos, notas 0-20, asistencia 0-100.

## 12) Comandos útiles

```powershell
php artisan optimize:clear
php artisan migrate:fresh --seed
php artisan route:list --path=api
php artisan test
php artisan queue:listen   # si usas colas con driver database
```

## 13) Lo que queda fuera del entorno

- Instalar/configurar PostgreSQL.
- Habilitar `pdo_pgsql`/`pgsql` en PHP.
- Ejecutar migraciones/seeders en la BD real.
- Configurar Mailpit si quieres demo visual de correos.
- Probar flujos completos en Postman con la BD activa.
