# Respuestas — Checklist de Verificación (Tutoria UNAP)

Basado en el análisis del proyecto y la verificación que pude ejecutar en este entorno.  
Fecha de verificación: 2026-12-01.  
**Actualizado con decisiones confirmadas por el usuario.**

---

## 1. Verificación del Entorno Local (Windows + XAMPP + PostgreSQL)

- [x] **Versión de PHP (debe ser 8.2 o superior para Laravel 12):**
  - Comando: `php -v`
  - Resultado: `PHP 8.2.12 (cli) (built: Oct 24 2023 21:15:15) (ZTS Visual C++ 2019 x64)` ✅

- [ ] **Extensiones de PostgreSQL y Excel habilitadas en `C:\xampp\php\php.ini`:**
  - Comando: `php -m | findstr /i "pgsql zip gd fileinfo"`
  - ¿Aparecen `pdo_pgsql` y `pgsql`? `[ ] Sí  [x] No`
  - ¿Aparecen `zip`, `gd` y `fileinfo` (necesarios si se sube `.xlsx`)? `[ ] Sí  [x] No (parcial)`
  - **Detalle:** aparecen `fileinfo` y `zip`; **no** aparecen `pdo_pgsql`, `pgsql` ni `gd`.
  - **Nota:** los DLL `php_pdo_pgsql.dll` y `php_pgsql.dll` sí existen en `C:\xampp\php\ext\`, pero falta descomentar `extension=pdo_pgsql` y `extension=pgsql` en `C:\xampp\php\php.ini`, reiniciar Apache/PHP y verificar. Si sigue sin cargar, revisar que `C:\xampp\php` esté en PATH por `libpq.dll`.
  - **Nota XLSX:** `gd` no aparece. Además, para procesar `.xlsx` real se debe definir/instalar paquete (ej. `maatwebsite/excel` o `phpoffice/phpspreadsheet`); actualmente la lógica implementada está orientada a CSV/texto.

- [ ] **PostgreSQL instalado y activo:**
  - ¿Servicio PostgreSQL corriendo en puerto `5432`? `[ ] Sí  [ ] No` — **No verificable desde este entorno**. Comprobar en Servicios de Windows / pgAdmin / `psql`.
  - ¿Base de datos `tutoria_unap` creada en pgAdmin / SQL Shell? `[ ] Sí  [ ] No` — **No verificable desde este entorno**.

- [ ] **Configuración de `.env`:**
  - `DB_CONNECTION=pgsql` y credenciales correctas: `[x] Parcial`
  - **Detalle:** `.env` tiene `DB_CONNECTION=pgsql`, `DB_HOST=127.0.0.1`, `DB_PORT=5432`, `DB_DATABASE=tutoria_unap`, `DB_USERNAME=postgres`; pero `DB_PASSWORD` está vacío. Debes colocar tu contraseña real de PostgreSQL.
  - Modo de colas elegido (`QUEUE_CONNECTION`):
    - [ ] `sync` (más rápido para probar sin abrir otra terminal)
    - [x] `database` (requiere correr `php artisan queue:work` en otra terminal)
  - Modo de correo para OTP/alertas (`MAIL_MAILER`):
    - [ ] `smtp` con **Mailpit** (`127.0.0.1:1025`, bandeja en `http://127.0.0.1:8025`)
    - [x] `log` (se revisa en `storage/logs/laravel.log`)

- [ ] **Estado actual del proyecto Laravel:**
  - ¿Ya corrió `composer install` y `php artisan key:generate`? `[x] Sí`
  - ¿Ya corrió `php artisan migrate:fresh --seed` sin errores? `[ ] No verificado` — pendiente hasta habilitar `pdo_pgsql`/`pgsql` y tener PostgreSQL activo con BD creada.
  - Rutas actuales (`php artisan route:list --path=api`): **19 rutas registradas**.

```text
PUT       api/admin/configuraciones
POST      api/admin/tutores
GET|HEAD  api/asignaciones
POST      api/asignaciones/{asignacion}/reasignar
POST      api/auth/activar-cuenta
POST      api/auth/login
POST      api/auth/logout
GET|HEAD  api/auth/me
POST      api/auth/verificar-otp
POST      api/citas
GET|HEAD  api/citas/disponibilidad
PATCH     api/citas/{cita}/cancelar
PATCH     api/citas/{cita}/reprogramar
GET|HEAD  api/reportes/riesgo
POST      api/riesgo/cargas
POST      api/simulador/calcular
GET|HEAD  api/tutor/estudiantes
POST      api/tutor/sesiones
GET|HEAD  api/tutor/sesiones
```

---

## 2. Decisiones de Diseño y Contrato API a Confirmar

> **Estado:** decisiones confirmadas por el usuario (2026-12-01). Se aplicarán al contrato y backend.

### 2.1. Conteo de riesgo `bajo` en RF06 vs. omisión en RF01

**Problema:** en `resumenproyecto.md` quedó acordado que riesgo bajo/aprobado se omite (sin cuenta/asignación/alerta) y solo se contabiliza en resumen de carga; las “métricas de aprobados sin cuenta” quedaron como idea pendiente. El checklist reabre este punto porque RF06 muestra conteos por facultad/escuela.

- [ ] **Opción A:** Permitir `estudiantes.user_id = nullable` para guardar evaluación de riesgo `bajo` y alimentar RF06 sin crear usuario/login.
- [x] **Opción B (CONFIRMADA):** No guardar alumnos `bajo` en `estudiantes`; guardar conteo por escuela en `resumen_escuelas_json` dentro de `cargas_masivas`.
  - *Implementación:* RF06 (`GET /api/reportes/riesgo`) sumará conteos `bajo` y total evaluado desde `resumen_escuelas_json` de cargas, sin crear `users/estudiantes`.
- [ ] **Opción C:** Quitar conteo de `bajo` por facultad/escuela en RF06.

**Decisión final:** `[ ] A  [x] B  [ ] C`

### 2.2. Longitud oficial de `codigo_estudiante`

- [x] **Confirmado:** 6 dígitos (`char(6)`, ej. `202089`) en todo el proyecto.
- [x] Corregir ejemplos de 7 dígitos en `resumenproyecto.md` y colección Postman.

**Decisión final:** `[x] Confirmado`

### 2.3. Endpoints faltantes para cerrar el flujo con el Frontend

**CONFIRMADO:** agregar los 6 endpoints al backend, contrato y Postman.

- [x] `GET /api/riesgo/cargas` y `GET /api/riesgo/cargas/{carga_id}` (consultar estado y resumen de cargas masivas).
- [x] `GET /api/citas` (listar citas del estudiante, tutor o Bienestar).
- [x] `GET /api/tutores` (listar tutores/psicólogos disponibles para el selector de RF03).
- [x] `GET /api/estudiante/resumen` (para que el estudiante vea su semáforo de riesgo y quién es su tutor asignado).
- [x] `GET /api/simulador/historial` (para que el estudiante autenticado vea sus escenarios guardados en RF05).
- [x] `POST /api/auth/reenviar-activacion` (para reenviar enlace firmado si expiró tras 24 h).

**Decisión final:** `[x] Todos aprobados`

### 2.4. Panel del Psicólogo (`GET /api/tutor/estudiantes`)

- [x] **Confirmado:** si el usuario es `tipo_especialista=academico` lista sus alumnos de `asignaciones_tutoria`; si es `tipo_especialista=psicologo` lista los estudiantes que tienen/tuvieron `citas` psicológicas con él.

**Decisión final:** `[x] Confirmado`

### 2.5. Seguridad en registro de sesiones (`POST /api/tutor/sesiones`)

- [x] **Confirmado:** el backend **ignora** `tipo_atencion` y `es_confidencial` del request y los deriva automáticamente desde `auth()->user()->tutor->tipo_especialista` (forzando `es_confidencial = true` para psicólogos).

**Decisión final:** `[x] Confirmado`

### 2.6. Almacenamiento de `token_temporal` en MFA

- [x] **Confirmado/ya implementado:** `token_temporal` (UUID del paso 1 del login) se guarda en `Cache` de Laravel por los minutos configurados (`config/tutoria.php` / OTP expiración), sin agregar columnas extra a `users`.

**Decisión final:** `[x] Confirmado`

---

## 3. Notas / Extras confirmados

- **RF01 formato:** oficialmente solo **CSV** para el prototipo (sin agregar librería XLSX). El endpoint puede aceptar `archivo_csv`/`csv_texto`; no se compromete soporte `.xlsx`.
- **POST /api/citas:** cuando agenda un usuario con rol `bienestar`, `estudiante_id` es **obligatorio**. Cuando agenda el estudiante autenticado, se infiere de su perfil.
- **Observaciones de entorno** (siguen pendientes fuera del código):
  - Habilitar `pdo_pgsql`/`pgsql` en `C:\xampp\php\php.ini` y reiniciar.
  - Configurar `DB_PASSWORD` real en `.env`.
  - Ejecutar `php artisan migrate:fresh --seed` con PostgreSQL activo.
  - `gd` no aparece en PHP; solo relevante si se agregan imágenes/XLSX en el futuro.
