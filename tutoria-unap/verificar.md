# Checklist de Verificación — Sistema Web de Tutoría UNAP

Marca cada punto y anota tu respuesta o resultado. Cuando lo tengas listo, tráelo de vuelta para dejar cerrados el entorno y el contrato final del backend.

---

## 1. Verificación del Entorno Local (Windows + XAMPP + PostgreSQL)

Ejecuta estos comandos en PowerShell dentro de la carpeta del proyecto y anota el resultado:

- [ ] **Versión de PHP (debe ser 8.2 o superior para Laravel 12):**
  - Comando: `php -v`
  - Resultado: `_______________________`

- [ ] **Extensiones de PostgreSQL y Excel habilitadas en `C:\xampp\php\php.ini`:**
  - Comando: `php -m | findstr /i "pgsql zip gd fileinfo"`
  - ¿Aparecen `pdo_pgsql` y `pgsql`? `[ ] Sí  [ ] No`
  - ¿Aparecen `zip`, `gd` y `fileinfo` (necesarios si se sube `.xlsx`)? `[ ] Sí  [ ] No`
  - *(Nota: si `pgsql` no aparece tras quitar `;` en `php.ini`, revisa si `C:\xampp\php` está en el PATH de Windows por `libpq.dll`).*

- [ ] **PostgreSQL instalado y activo:**
  - ¿Servicio PostgreSQL corriendo en puerto `5432`? `[ ] Sí  [ ] No`
  - ¿Base de datos `tutoria_unap` creada en pgAdmin / SQL Shell? `[ ] Sí  [ ] No`

- [ ] **Configuración de `.env`:**
  - `DB_CONNECTION=pgsql` y credenciales correctas: `[ ] Sí  [ ] No`
  - Modo de colas elegido (`QUEUE_CONNECTION`):
    - `[ ] sync` (más rápido para probar sin abrir otra terminal)
    - `[ ] database` (requiere correr `php artisan queue:work` en otra terminal)
  - Modo de correo para OTP/alertas (`MAIL_MAILER`):
    - `[ ] smtp` con **Mailpit** (`127.0.0.1:1025`, bandeja en `http://127.0.0.1:8025`)
    - `[ ] log` (se revisa en `storage/logs/laravel.log`)

- [ ] **Estado actual del proyecto Laravel:**
  - ¿Ya corrió `composer install` y `php artisan key:generate`? `[ ] Sí  [ ] No`
  - ¿Ya corrió `php artisan migrate:fresh --seed` sin errores? `[ ] Sí  [ ] No`
  - ¿Qué rutas muestra `php artisan route:list --path=api`? *(puedes pegar la salida o indicar si aún falta crearlas)*

---

## 2. Decisiones de Diseño y Contrato API a Confirmar

Revisa estos 6 puntos de `resumenproyecto.md` y marca con cuál opción nos quedamos:

### 2.1. Conteo de riesgo `bajo` en RF06 vs. omisión en RF01
En RF01 los alumnos en riesgo `bajo` no crean cuenta, pero RF06 muestra el conteo de `bajo` por facultad y escuela.
- [ ] **Opción A (Recomendada):** Permitir `estudiantes.user_id = nullable` para guardar la evaluación de riesgo `bajo` y alimentar RF06 sin crear usuario/login.
- [ ] **Opción B:** No guardar alumnos `bajo` en `estudiantes` y guardar el conteo por escuela en un campo `resumen_escuelas_json` dentro de `cargas_masivas`.
- [ ] **Opción C:** Quitar el conteo de `bajo` por facultad/escuela en RF06 y mostrar solo riesgo `medio` y `alto`.

### 2.2. Longitud oficial de `codigo_estudiante`
- [ ] Confirmar **6 dígitos** (`char(6)`, ej. `202089`) en absolutamente todo: migraciones, validaciones, seeders, CSV y Postman.

### 2.3. Endpoints faltantes para cerrar el flujo con el Frontend
Marca cuáles confirmas agregar al contrato y al backend:
- [ ] `GET /api/riesgo/cargas` y `GET /api/riesgo/cargas/{carga_id}` (consultar estado y resumen de cargas masivas).
- [ ] `GET /api/citas` (listar citas del estudiante, tutor o Bienestar).
- [ ] `GET /api/tutores` (listar tutores/psicólogos disponibles para el selector de RF03).
- [ ] `GET /api/estudiante/resumen` (para que el estudiante vea su semáforo de riesgo y quién es su tutor asignado).
- [ ] `GET /api/simulador/historial` (para que el estudiante autenticado vea sus escenarios guardados en RF05).
- [ ] `POST /api/auth/reenviar-activacion` (para reenviar enlace firmado si expiró tras 24 h).

### 2.4. Panel del Psicólogo (`GET /api/tutor/estudiantes`)
- [ ] Confirmar que si el usuario es `tipo_especialista=academico` lista sus alumnos de `asignaciones_tutoria`, y si es `tipo_especialista=psicologo` lista los estudiantes que tienen/tuvieron `citas` psicológicas con él.

### 2.5. Seguridad en registro de sesiones (`POST /api/tutor/sesiones`)
- [ ] Confirmar que el backend **ignora** `tipo_atencion` y `es_confidencial` del request y los deriva automáticamente desde `auth()->user()->tutor->tipo_especialista` (forzando `es_confidencial = true` para psicólogos).

### 2.6. Almacenamiento de `token_temporal` en MFA
- [ ] Confirmar que `token_temporal` (UUID del paso 1 del login) se guarda en `Cache` de Laravel por 10 minutos, sin agregar columnas extra a `users`.

---

## 3. Notas o errores que encontraste al probar

*(Pega aquí cualquier error de terminal, duda o cambio que quieras proponer)*

```text
- Error / observación 1:
- Error / observación 2:
```