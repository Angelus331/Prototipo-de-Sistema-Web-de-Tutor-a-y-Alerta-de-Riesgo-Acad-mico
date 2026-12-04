# Guía de construcción del Frontend — Sistema de Tutoría UNAP

**Proyecto:** Sistema Web de Tutoría y Alerta de Riesgo Académico — UNAP  
**Backend actual:** Laravel 12 + PostgreSQL + Sanctum (27 rutas API registradas)  
**Frontend objetivo:** Laravel Blade + Tailwind CSS v4 + Alpine.js + Chart.js  
**Documentos relacionados:** `resumenproyecto.md`, `respuestas.md`, `SETUP_EXTERNO.md`

---

## 1. Objetivo de esta guía

Construir el frontend por incrementos, conectándolo con el backend ya implementado, sin duplicar reglas de negocio y manteniendo estas reglas del proyecto:

- No existe registro público.
- El login es solo para usuarios provisionados/activados.
- El estudiante se crea automáticamente solo si RF01 lo detecta en riesgo **medio o alto**.
- Riesgo bajo/aprobado no crea `user/estudiante`; solo se contabiliza en la carga y en `resumen_escuelas_json`.
- Psicólogo = `rol=tutor` + `tipo_especialista=psicologo`.
- Bienestar y Autoridad no ven contenido clínico.
- El simulador es público para calcular; solo el estudiante autenticado puede guardar escenarios.
- Prototipo: correos ficticios `@unap.edu.pe` capturados con Mailpit o `MAIL_MAILER=log`.

---

## 2. Decisión de arquitectura frontend

### 2.1 Opción recomendada para el estado actual

Usar **Blade como shell de páginas** y **Alpine.js para interactividad**, consumiendo la API existente `/api/*` con `fetch` y token Bearer de Sanctum.

```text
Navegador
  └── Blade (HTML + Tailwind + Alpine)
        └── fetch /api/*  (Authorization: Bearer <token>)
              └── Laravel API + PostgreSQL
```

Ventajas:

- Aprovecha el backend que ya está probado en Postman.
- No obliga a reescribir controladores web.
- Permite construir pantallas por incrementos.
- Mantiene una sola fuente de verdad: el backend.

### 2.2 Dónde guardar el token

Para el prototipo:

- `sessionStorage` para el token y los datos básicos del usuario.
- Se pierde al cerrar la pestaña, lo cual es aceptable para demo.
- No guardar contraseñas ni datos clínicos en el navegador.

Para producción se recomienda migrar a sesión web con cookie `HttpOnly` y CSRF. La guía deja esa mejora como evolución posterior.

### 2.3 Mismo origen

Con `php artisan serve`, el frontend y la API corren en el mismo origen:

- Web: `http://127.0.0.1:8000`
- API: `http://127.0.0.1:8000/api`
- Vite: solo sirve assets/HMR.

Por eso no se necesita CORS para el prototipo. Si el frontend se separa en otro dominio/puerto, habría que configurar CORS y `SANCTUM_STATEFUL_DOMAINS`.

---

## 3. Preparación del proyecto frontend

### 3.1 Instalar dependencias

```powershell
npm install
npm install alpinejs chart.js
```

`chart.js` se puede importar de forma dinámica solo en la pantalla de reportes para no cargarlo en todas las páginas.

### 3.2 Variables de entorno del frontend

Agregar en `.env`:

```env
VITE_API_BASE_URL=/api
```

Si no existe, el cliente usará `/api` por defecto.

### 3.3 Rutas web necesarias

Actualmente `routes/web.php` solo tiene `/`. Agregar las rutas de páginas (no de negocio):

```php
<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'public.landing')->name('landing');
Route::view('/simulador', 'public.simulador')->name('simulador.publico');
Route::view('/login', 'auth.login')->name('login');
Route::view('/activar-cuenta', 'auth.activar-cuenta')->name('activacion');

Route::view('/estudiante/{any?}', 'app.estudiante')->where('any', '.*');
Route::view('/tutor/{any?}', 'app.tutor')->where('any', '.*');
Route::view('/bienestar/{any?}', 'app.bienestar')->where('any', '.*');
Route::view('/autoridad/{any?}', 'app.autoridad')->where('any', '.*');
```

> Importante: el enlace de activación que envía el backend apunta a `/activar-cuenta?token=...`. Esa ruta debe existir en el frontend.

La seguridad real la aplica la API con `auth:sanctum` y `role:*`. Las rutas web solo sirven el shell visual.

### 3.4 Estructura de carpetas sugerida

```text
resources/
  css/
    app.css
  js/
    app.js
    api.js
    stores/
      auth.js
      toast.js
    pages/
      public-simulador.js
      auth-login.js
      auth-activacion.js
      bienestar-dashboard.js
      bienestar-cargas.js
      bienestar-carga-detalle.js
      bienestar-tutores.js
      bienestar-asignaciones.js
      bienestar-configuracion.js
      citas.js
      tutor-estudiantes.js
      tutor-sesiones.js
      estudiante-dashboard.js
      estudiante-citas.js
      estudiante-simulador.js
      autoridad-reportes.js
    utils/
      format.js
      risk.js
      validation.js
  views/
    layouts/
      base.blade.php
      guest.blade.php
      app.blade.php
    partials/
      sidebar.blade.php
      topbar.blade.php
      flash.blade.php
      loading.blade.php
    components/
      badge.blade.php
      card.blade.php
      modal.blade.php
      empty-state.blade.php
      form-error.blade.php
      stat-card.blade.php
    public/
      landing.blade.php
      simulador.blade.php
    auth/
      login.blade.php
      activar-cuenta.blade.php
    app/
      estudiante.blade.php
      tutor.blade.php
      bienestar.blade.php
      autoridad.blade.php
```

---

## 4. Cliente API base

### 4.1 `resources/js/api.js`

```js
const BASE_URL = import.meta.env.VITE_API_BASE_URL || '/api';

export async function api(path, options = {}) {
    const {
        method = 'GET',
        body = null,
        token = sessionStorage.getItem('tutoria_token'),
        headers = {},
    } = options;

    const finalHeaders = {
        Accept: 'application/json',
        ...headers,
    };

    if (token) {
        finalHeaders.Authorization = `Bearer ${token}`;
    }

    let payload = body;

    if (body && !(body instanceof FormData)) {
        finalHeaders['Content-Type'] = 'application/json';
        payload = JSON.stringify(body);
    }

    const response = await fetch(`${BASE_URL}${path}`, {
        method,
        headers: finalHeaders,
        body: payload,
    });

    let json = null;
    try {
        json = await response.json();
    } catch {
        json = null;
    }

    if (!response.ok || json?.ok === false) {
        const error = new Error(json?.mensaje || 'No se pudo completar la operación.');
        error.status = response.status;
        error.errores = json?.errores || {};
        error.data = json?.data || null;
        throw error;
    }

    return json?.data ?? json;
}
```

Reglas:

- El backend responde siempre `{ ok, mensaje, data, errores }`.
- La UI debe leer `data` en éxito y `errores` en validación.
- Si `401`, limpiar sesión y redirigir a `/login`.
- Si `403`, mostrar vista de “No autorizado” o volver al dashboard del rol.
- Si `422`, pintar errores por campo.
- Si `429`, mostrar mensaje de “demasiados intentos” y bloquear el formulario temporalmente.

### 4.2 `resources/js/stores/auth.js`

```js
export const authStore = {
    token: sessionStorage.getItem('tutoria_token'),
    user: JSON.parse(sessionStorage.getItem('tutoria_user') || 'null'),

    isAuthenticated() {
        return Boolean(this.token);
    },

    setSession(token, user) {
        this.token = token;
        this.user = user;
        sessionStorage.setItem('tutoria_token', token);
        sessionStorage.setItem('tutoria_user', JSON.stringify(user));
    },

    clear() {
        this.token = null;
        this.user = null;
        sessionStorage.removeItem('tutoria_token');
        sessionStorage.removeItem('tutoria_user');
    },

    homePath() {
        return {
            estudiante: '/estudiante/dashboard',
            tutor: '/tutor/dashboard',
            bienestar: '/bienestar/dashboard',
            autoridad: '/autoridad/dashboard',
        }[this.user?.rol] || '/';
    },
};
```

### 4.3 `resources/js/app.js`

```js
import './bootstrap';
import Alpine from 'alpinejs';
import { authStore } from './stores/auth';
import { toastStore } from './stores/toast';

window.Alpine = Alpine;

Alpine.store('auth', authStore);
Alpine.store('toast', toastStore);

Alpine.start();
```

### 4.4 `resources/js/stores/toast.js`

```js
export const toastStore = {
    items: [],

    show(message, type = 'success') {
        const id = Date.now() + Math.random();
        this.items.push({ id, message, type });

        setTimeout(() => {
            this.items = this.items.filter((item) => item.id !== id);
        }, 4000);
    },

    success(message) {
        this.show(message, 'success');
    },

    error(message) {
        this.show(message, 'error');
    },
};
```

---

## 5. Layout base y navegación

### 5.1 Layout de aplicación

`resources/views/layouts/app.blade.php` debe incluir:

- `@vite(['resources/css/app.css', 'resources/js/app.js'])`
- Sidebar con navegación por rol.
- Topbar con nombre del usuario, rol y botón “Cerrar sesión”.
- Contenedor principal con `max-w-7xl`.
- Zona de toasts con `aria-live="polite"`.
- `x-cloak` para evitar parpadeos de Alpine.

Ejemplo mínimo:

```blade
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Tutoría UNAP' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak]{display:none!important}</style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <div x-data class="min-h-screen">
        @include('partials.sidebar')
        <main class="lg:pl-72">
            @include('partials.topbar')
            <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                @yield('content')
            </div>
        </main>
        @include('partials.toasts')
    </div>
</body>
</html>
```

### 5.2 Matriz de navegación por rol

| Rol | Inicio | Secciones |
|---|---|---|
| Visitante | `/` | Landing, simulador público, login |
| Estudiante | `/estudiante/dashboard` | Mi riesgo, mi tutor, mis citas, simulador, historial |
| Tutor académico | `/tutor/dashboard` | Mis estudiantes, citas, sesiones académicas |
| Psicólogo (`rol=tutor`, `tipo_especialista=psicologo`) | `/tutor/dashboard` | Estudiantes con citas psicológicas, citas psicológicas, sesiones confidenciales |
| Bienestar | `/bienestar/dashboard` | Cargas RF01, tutores, asignaciones, citas, configuración, reportes |
| Autoridad | `/autoridad/dashboard` | Reportes agregados por facultad/escuela/semestre |

### 5.3 Guard de rutas en el shell

Cada layout de rol debe ejecutar un guard al cargar:

1. Si no hay token: `window.location = '/login'`.
2. Si hay token: llamar `GET /api/auth/me`.
3. Si `401`: limpiar sesión y volver a `/login`.
4. Si el rol no corresponde al shell: redirigir a su dashboard real.

Esto es solo UX. La API sigue siendo la que autoriza de verdad.

---

## 6. Mapa de endpoints del backend

Base: `{{APP_URL}}/api`

### 6.1 Autenticación y activación

| Método | Endpoint | Auth | Uso en frontend |
|---|---|---|---|
| POST | `/auth/login` | Público | Login con email + password; devuelve `token_temporal`, `requiere_mfa` y `destino_otp` (correo enmascarado) |
| POST | `/auth/verificar-otp` | Público | Verifica OTP y devuelve `access_token`, `usuario`, `ruta_inicio` |
| POST | `/auth/activar-cuenta` | Público | Activa cuenta con token del correo + nueva contraseña |
| POST | `/auth/reenviar-activacion` | Público | Reenvía enlace si expiró o no llegó |
| POST | `/auth/logout` | Bearer | Cierra sesión/revoca token |
| GET | `/auth/me` | Bearer | Valida sesión y obtiene rol actual |

### 6.2 RF01 — Riesgo y carga masiva

| Método | Endpoint | Roles | Uso |
|---|---|---|---|
| POST | `/riesgo/cargas` | Bienestar | Subir CSV / enviar CSV como texto |
| GET | `/riesgo/cargas` | Bienestar | Listar cargas y sus resúmenes |
| GET | `/riesgo/cargas/{carga}` | Bienestar | Ver detalle, escuelas y rechazados |

### 6.3 RF02 / RF08 — Tutores, asignaciones y configuración

| Método | Endpoint | Roles | Uso |
|---|---|---|---|
| GET | `/tutores` | Bienestar, Estudiante | Listar tutores/psicólogos, cupo y horarios (`estado_cuenta` solo para Bienestar) |
| GET | `/escuelas` | Bienestar | Catálogo de escuelas |
| POST | `/admin/tutores` | Bienestar | Crear tutor/psicólogo y horarios; envía activación |
| GET | `/asignaciones` | Bienestar, Tutor | Listar asignaciones activas |
| POST | `/asignaciones/{asignacion}/reasignar` | Bienestar | Reasignar tutor |
| GET | `/admin/configuraciones` | Bienestar | Leer umbrales vigentes (`data.configuraciones`) |
| PUT | `/admin/configuraciones` | Bienestar | Actualizar umbrales de riesgo |

### 6.4 RF03 — Citas

| Método | Endpoint | Roles | Uso |
|---|---|---|---|
| GET | `/citas` | Estudiante, Tutor, Bienestar | Listar citas según rol |
| GET | `/citas/disponibilidad` | Estudiante, Bienestar | Ver horario y bloques ocupados |
| POST | `/citas` | Estudiante, Bienestar | Crear cita |
| PATCH | `/citas/{cita}/reprogramar` | Estudiante, Bienestar | Reprogramar |
| PATCH | `/citas/{cita}/cancelar` | Estudiante, Bienestar | Cancelar con motivo |

Regla: si agenda Bienestar, debe enviar `estudiante_id`. Si agenda el estudiante, el backend lo infiere.

### 6.5 RF04 — Panel del tutor

| Método | Endpoint | Roles | Uso |
|---|---|---|---|
| GET | `/tutor/estudiantes` | Tutor, Bienestar | Académico: sus asignados. Psicólogo: estudiantes con citas psicológicas con él |
| POST | `/tutor/sesiones` | Tutor | Registrar sesión; el backend deriva tipo y confidencialidad |
| GET | `/tutor/sesiones` | Tutor | Historial por `estudiante_id` |

Regla: el frontend **no envía** `tipo_atencion` ni `es_confidencial`; el backend los calcula desde `tipo_especialista`.

### 6.6 RF05 — Simulador

| Método | Endpoint | Roles | Uso |
|---|---|---|---|
| POST | `/simulador/calcular` | Público | Calcular promedio proyectado |
| GET | `/simulador/historial` | Estudiante | Ver escenarios guardados |

### 6.7 RF06 — Reportes y estudiante

| Método | Endpoint | Roles | Uso |
|---|---|---|---|
| GET | `/reportes/riesgo` | Autoridad, Bienestar | KPIs y agregados por facultad/escuela |
| GET | `/estudiante/resumen` | Estudiante | Su riesgo, promedio, asistencia y tutor asignado |

---

## 7. Requisitos funcionales definidos para el frontend

### RF01 — Detección y alerta temprana

**Pantallas**

- `/bienestar/cargas` — formulario de carga y listado.
- `/bienestar/cargas/{id}` — detalle de una carga.

**Flujo**

1. Bienestar selecciona semestre y archivo CSV (o pega CSV en modo prueba).
2. Enviar `multipart/form-data` a `POST /api/riesgo/cargas`.
3. Mostrar resumen:
   - total de filas, válidos, rechazados,
   - alto, medio, bajo,
   - aprobados omitidos,
   - cuentas creadas,
   - asignaciones automáticas,
   - alertas enviadas.
4. Mostrar tabla `resumen_escuelas` (bajo/medio/alto/total por escuela).
5. Mostrar tabla de rechazados con fila, código y error.
6. Listar cargas anteriores con estado y fecha.

**Regla de las cargas**

- Cada CSV trae la lista completa de las escuelas que incluye.
- Cada carga reemplaza la anterior de esa escuela y semestre: los reportes usan la carga `completada` más reciente de cada par. La pantalla de carga muestra este aviso.
- Una fila que la base rechaza se informa en los rechazados y la carga termina. Un error general deja la carga como `fallida`, y los reportes la ignoran.

**Validaciones de UI**

- Semestre obligatorio.
- Archivo `.csv` únicamente; tamaño máximo sugerido 2 MB.
- Mostrar advertencia de que solo se crean cuentas para riesgo medio/alto.
- Mostrar advertencia de datos ficticios y no usar CSV reales en demo.

**Criterio de aceptación**

- La carga muestra el resumen sin recargar la página.
- Los aprobados se muestran como “omitidos”, no como cuentas creadas.
- Un error de validación se pinta por campo y también en un bloque general.
- La tabla de rechazados permite identificar el problema de cada fila.

### RF02 — Asignación automática de tutores

**Pantallas**

- `/bienestar/asignaciones` — listado y reasignación.
- `/tutor/estudiantes` — vista del tutor.

**Flujo**

1. Bienestar filtra por semestre/escuela.
2. Ve estudiante, tutor actual, carga del tutor, origen y estado.
3. Puede abrir modal “Reasignar”.
4. Selecciona nuevo tutor académico y escribe motivo.
5. Envía `POST /api/asignaciones/{id}/reasignar`.

**Validaciones de UI**

- Motivo obligatorio, máximo 255 caracteres.
- Solo tutores activos y con cupo disponible.
- Confirmación antes de reasignar.

**Criterio de aceptación**

- La tabla refleja la nueva asignación.
- El tutor anterior ya no ve al estudiante como activo.
- Se muestra mensaje de éxito y se registra la acción.

### RF03 — Agendamiento y gestión de citas

**Pantallas**

- `/estudiante/citas`
- `/tutor/citas`
- `/bienestar/citas`

**Flujo**

1. Seleccionar tutor y fecha.
2. Consultar `GET /api/citas/disponibilidad?tutor_id=...&fecha=...`.
3. Mostrar horario de atención y bloques ocupados.
4. Elegir hora de inicio/fin.
5. Crear cita con `POST /api/citas`.
6. Listar citas con estado y acciones reprogramar/cancelar.

**Validaciones de UI**

- Fecha no anterior a hoy.
- Hora fin mayor que hora inicio.
- Bloque dentro del horario del tutor.
- Evitar solape en UI y mostrar el error del backend si ocurre.
- Bienestar debe elegir estudiante antes de agendar.

**Criterio de aceptación**

- No se puede crear una cita fuera de horario.
- Un cruce devuelve error claro.
- Cancelar pide motivo y no borra el historial.
- Reprogramar conserva la cita y actualiza fecha/estado.

### RF04 — Panel y seguimiento del tutor

**Pantallas**

- `/tutor/dashboard`
- `/tutor/estudiantes`
- `/tutor/sesiones`

**Flujo**

1. Listar estudiantes con KPIs: total, riesgo alto, riesgo medio, sesiones del mes.
2. Filtrar por nivel de riesgo.
3. Entrar al detalle del estudiante.
4. Registrar sesión en 3 pasos:
   - Paso 1: confirmar estudiante y cita (opcional).
   - Paso 2: fecha, observaciones, compromisos.
   - Paso 3: revisar y confirmar.
5. Ver historial de sesiones.

**Regla de confidencialidad**

- Tutor académico: sesiones académicas, no confidenciales.
- Psicólogo: sesiones psicológicas, confidenciales.
- El frontend no debe mostrar contenido clínico a Bienestar ni Autoridad.
- El backend deriva el tipo; la UI solo muestra lo que corresponde.

**Criterio de aceptación**

- El tutor académico no puede registrar sesión psicológica.
- El psicólogo no puede registrar sesión académica.
- El historial solo muestra las sesiones del tutor autenticado.
- La sesión psicológica se muestra con indicador de confidencialidad.

### RF05 — Simulación académica

**Pantallas**

- `/simulador` — pública.
- `/estudiante/simulador` — autenticada con historial.

**Flujo**

1. Ingresar nombre del curso.
2. Agregar unidades con peso y nota (nota puede quedar vacía).
3. Validar que la suma de pesos sea 1.00.
4. Calcular con `POST /api/simulador/calcular`.
5. Mostrar promedio actual, peso restante, nota mínima y si es posible aprobar.
6. Si el usuario es estudiante autenticado, permitir `guardar_escenario=true`.
7. Mostrar historial con `GET /api/simulador/historial`.

**Criterio de aceptación**

- Un visitante puede calcular sin login.
- Un visitante no puede guardar.
- Un estudiante autenticado puede guardar y ver su historial.
- Si la suma de pesos no es 1.00, se muestra error antes de enviar.

### RF06 — Reportes institucionales

**Pantallas**

- `/autoridad/dashboard`
- `/bienestar/reportes`

**Flujo**

1. Filtrar por semestre.
2. Consumir `GET /api/reportes/riesgo?semestre=...`.
3. Mostrar tarjetas KPI:
   - total evaluados,
   - total en riesgo,
   - porcentaje de riesgo,
   - citas atendidas,
   - tasa de cobertura tutorial.
4. Graficar `por_facultad` y `por_escuela` con Chart.js.
5. Mostrar nota de que el conteo `bajo` viene de agregados de cargas (Opción B).
6. Con el filtro «Todos», rotular los totales como «Evaluaciones»: un estudiante cuenta una vez por semestre.

KPIs de evaluados y riesgo y gráficos salen de los resúmenes de las cargas vigentes (ver la regla de RF01).

**Criterio de aceptación**

- Los gráficos se actualizan al cambiar el semestre.
- Se destruyen y recrean correctamente al re-renderizar.
- No se muestran datos clínicos ni individuales.
- Autoridad solo ve agregados.

### RF07 — Autenticación, roles y MFA

**Pantallas**

- `/login`
- `/activar-cuenta`
- Modal/paso OTP

**Flujo de login**

1. Email + password.
2. `POST /api/auth/login`.
3. Guardar `token_temporal` en memoria/sessionStorage temporal.
4. Mostrar pantalla de OTP de 6 dígitos.
5. `POST /api/auth/verificar-otp`.
6. Guardar `access_token` y `usuario`.
7. Redirigir según `ruta_inicio` o según rol.

**Flujo de activación**

1. El correo en Mailpit contiene un enlace `/activar-cuenta?token=...`.
2. La página lee `token` de la URL.
3. Pide contraseña y confirmación.
4. `POST /api/auth/activar-cuenta`.
5. Redirigir a `/login` con mensaje de éxito.

**Errores a mostrar**

- Credenciales inválidas.
- Cuenta pendiente de activación → ofrecer reenviar activación.
- Cuenta bloqueada/inactiva.
- OTP inválido, expirado o máximo de intentos.
- Token de activación inválido o expirado.

**Criterio de aceptación**

- No existe enlace de “Registrarse”.
- El rol no se elige en el formulario; lo devuelve el backend.
- Un usuario pendiente no puede entrar al dashboard.
- El logout limpia token y redirige a login.

### RF08 — Gestión de tutores y parámetros

**Pantallas**

- `/bienestar/tutores`
- `/bienestar/configuracion`

**Flujo de tutores**

1. Formulario: nombres, apellidos, email `@unap.edu.pe`, tipo de especialista, escuela/capacidad, horarios.
2. `POST /api/admin/tutores`.
3. Mostrar mensaje “Tutor creado; activación enviada”.
4. Listar tutores con carga y disponibilidad.

**Flujo de configuración**

1. Leer valores actuales (puede ser desde configuración local o endpoint futuro).
2. Editar umbrales de nota/asistencia.
3. `PUT /api/admin/configuraciones`.
4. Confirmar cambios.

**Criterio de aceptación**

- No se puede crear un tutor con correo fuera de `@unap.edu.pe`.
- Tutor académico requiere escuela.
- Psicólogo puede no tener escuela.
- Los horarios se muestran y se validan.

---

## 8. Plan de construcción por incrementos

### Resumen y criterios de aceptación por incremento

| Incremento | Requisitos funcionales cubiertos | Endpoints clave | Criterio de aceptación del incremento |
|---|---|---|---|
| 0 — Base, área pública y autenticación | RF07 (login, OTP, activación, reenvío, logout), RF05 (simulador público), RF01 (carga y detalle), RF08 (umbrales) | `/auth/*`, `/simulador/calcular`, `/riesgo/cargas`, `/admin/configuraciones` | Un usuario provisionado se activa desde Mailpit, inicia sesión con OTP, carga un CSV y ve el resumen; el visitante calcula en el simulador sin guardar. |
| 1 — Tutores, asignaciones y citas | RF08 (tutores y horarios), RF02 (asignación/reasignación), RF03 (citas y disponibilidad) | `/admin/tutores`, `/tutores`, `/asignaciones`, `/asignaciones/{id}/reasignar`, `/citas`, `/citas/disponibilidad` | Bienestar crea y activa tutores, reasigna estudiantes y agenda sin cruces; el estudiante agenda su propia cita sin enviar `estudiante_id`. |
| 2 — Panel del tutor, estudiante y reportes | RF04 (panel y sesiones), RF05 (historial), RF06 (reportes), RF07 (guard de sesión por rol) | `/tutor/estudiantes`, `/tutor/sesiones`, `/estudiante/resumen`, `/simulador/historial`, `/reportes/riesgo` | El tutor registra sesiones con tipo derivado por backend; el estudiante guarda simulaciones y ve su resumen; autoridad ve solo agregados con gráficos que no se duplican. |

Cada incremento se cierra solo cuando su “Definition of Done” y el checklist general de la sección 19 están cumplidos.

---

### Incremento 0 — Base, área pública y autenticación

**Objetivo:** tener una aplicación navegable, con login/OTP/activación y la primera pantalla operativa de Bienestar.

**Estado:** implementado. Probado en navegador con `MAIL_MAILER=log`; falta repetir el flujo con Mailpit.

- Las rutas de páginas son explícitas en `routes/web.php` (reemplazan las rutas `{any?}` de la sección 3.3).
- Estudiante, tutor y autoridad tienen un panel provisional.
- El detalle de carga suma alto/medio/bajo desde `resumen_escuelas`; las asignaciones automáticas solo se muestran al terminar la carga.
- CSV ficticio de prueba: `ejemplos/carga_demo.csv`.
- Pendientes de backend: `PENDIENTES_BACKEND.md`.

#### 0.1 Fundaciones

- Instalar Alpine.js y Chart.js.
- Crear `api.js`, stores `auth` y `toast`.
- Crear layouts `guest` y `app`.
- Crear componentes base: badge, card, modal, empty-state, stat-card, form-error.
- Configurar `routes/web.php` con las rutas de páginas.
- Agregar estilos de riesgo y estados.

#### 0.2 Área pública

- Landing `/` con:
  - propósito del sistema,
  - cuidado emocional,
  - hábitos de estudio,
  - canales de orientación,
  - CTA “Simulador” y “Iniciar sesión”.
- Simulador público `/simulador`:
  - formulario dinámico de unidades,
  - validación de pesos,
  - resultado,
  - sin guardado.

#### 0.3 Autenticación

- Login `/login`.
- Paso OTP.
- Activación `/activar-cuenta`.
- Reenvío de activación.
- Guard de sesión y logout.

#### 0.4 Bienestar RF01

- `/bienestar/dashboard` con KPIs simples.
- `/bienestar/cargas` con formulario CSV y listado.
- `/bienestar/cargas/{id}` con detalle, resumen por escuela y rechazados.
- `/bienestar/configuracion` con umbrales.

**Entregable:** se puede iniciar sesión con Mailpit, activar una cuenta, cargar un CSV y ver el resumen.

**Definition of Done**

- `npm run build` sin errores.
- No hay errores en consola.
- Login y OTP funcionan con Mailpit.
- La carga muestra resumen y rechazados.
- Estados de carga, vacío y error visibles.
- Responsive básico en móvil.

---

### Incremento 1 — Tutores, asignaciones y citas

**Objetivo:** cerrar el flujo operativo de Bienestar y el agendamiento.

**Estado:** implementado y recorrido en navegador con Mailpit (SMTP 1025).

- `/bienestar/citas`, `/estudiante/citas` y `/tutor/citas` comparten la vista `app/citas.blade.php` y el componente `pages/citas.js`.
- El tipo de cita se deriva del tutor; el backend lo valida.
- La disponibilidad usa la lista `horarios_atencion`.
- Bienestar agenda a estudiantes con asignación activa (no existe un listado general).
- Los textos de correo y de validación están en `lang/`. La zona horaria es `America/Lima`.

#### 1.1 Gestión de tutores

- `/bienestar/tutores`:
  - listado,
  - formulario de creación,
  - horarios,
  - estado de activación.
- `/bienestar/asignaciones`:
  - listado filtrable,
  - reasignación con modal,
  - confirmación y toast.

#### 1.2 Citas

- `/bienestar/citas`:
  - listar,
  - crear para un estudiante,
  - reprogramar,
  - cancelar.
- `/estudiante/citas`:
  - listar sus citas,
  - agendar,
  - reprogramar/cancelar.
- `/tutor/citas`:
  - ver su agenda.

#### 1.3 Disponibilidad

- Selector de tutor + fecha.
- Mostrar horario y bloques ocupados.
- Formulario de cita con validación local.

**Entregable:** Bienestar crea tutores, los activa por correo, asigna/reasigna estudiantes y agenda citas sin cruces.

**Definition of Done**

- La reasignación actualiza la tabla.
- El agendamiento respeta horario y solape.
- Bienestar envía `estudiante_id`; estudiante no lo envía.
- Los errores 422 se muestran por campo.
- No se muestra contenido clínico a Bienestar.

---

### Incremento 2 — Panel del tutor, estudiante y reportes

**Objetivo:** completar la experiencia de seguimiento y analítica.

**Estado:** implementado y recorrido en navegador con datos ficticios en una base SQLite temporal (con tokens generados, sin repetir login/OTP ni usar Mailpit).

- El detalle del estudiante se arma con `GET /tutor/estudiantes`; los filtros del tutor se aplican en el cliente.
- `/tutor/sesiones` admite `?estudiante=&cita=`; la agenda del tutor enlaza a ella.
- El simulador público y el del estudiante comparten `partials/simulador.blade.php` y `pages/simulador.js`.
- `/autoridad/dashboard` y `/bienestar/reportes` comparten `app/partials/reportes.blade.php`; Chart.js se carga solo al dibujar.
- El filtro de semestre ofrece los periodos del año actual y los dos anteriores.

#### 2.1 Panel del tutor

- `/tutor/dashboard` con KPIs.
- `/tutor/estudiantes` con filtros por riesgo.
- `/tutor/estudiantes/{id}` con detalle.
- `/tutor/sesiones` con wizard de 3 pasos.
- Historial filtrable.

#### 2.2 Estudiante

- `/estudiante/dashboard`:
  - nivel de riesgo,
  - promedio,
  - asistencia,
  - tutor asignado,
  - próximas citas.
- `/estudiante/simulador`:
  - cálculo,
  - guardar escenario,
  - historial.

#### 2.3 Reportes

- `/autoridad/dashboard`.
- `/bienestar/reportes`.
- KPIs y gráficos con Chart.js.
- Filtro por semestre.

**Entregable:** docente/tutor registra sesiones; estudiante ve su estado y guarda simulaciones; autoridad ve reportes agregados.

**Definition of Done**

- El wizard de sesión se completa en 3 pasos.
- El psicólogo ve solo sesiones psicológicas y con confidencialidad.
- El estudiante no puede guardar simulación si no está autenticado.
- Los gráficos se renderizan y actualizan sin duplicarse.
- Las vistas de autoridad no exponen datos individuales.

---

## 9. Detalle de pantallas y componentes

### 9.1 Landing pública

Secciones:

1. Hero con nombre del sistema y CTA.
2. “¿Cómo te apoyamos?” con tarjetas de cuidado emocional y hábitos de estudio.
3. “¿Cómo funciona?” con 3 pasos: detección, acompañamiento, seguimiento.
4. Canales de orientación (ficticios en prototipo).
5. CTA al simulador y login.
6. Footer con aviso de prototipo y datos ficticios.

### 9.2 Login y OTP

Componentes:

- Card central.
- Campo email con `autocomplete="email"`.
- Campo password con toggle de visibilidad.
- Botón con spinner.
- Bloque de error general.
- Enlace “Reenviar activación” solo si el backend responde cuenta pendiente.
- Pantalla OTP:
  - mostrar `destino_otp` (correo enmascarado) devuelto por el login.
  - 6 inputs o un input con `inputmode="numeric"` y `maxlength=6`.
  - contador de expiración.
  - botón reenviar código (volver a login o endpoint futuro).
  - mensaje “Revisa Mailpit en http://127.0.0.1:8025”.

### 9.3 Dashboard estudiante

Cards:

- Nivel de riesgo con color y texto.
- Promedio.
- Asistencia.
- Tutor asignado.
- Próxima cita.

Acciones:

- Ver mis citas.
- Agendar cita.
- Ir al simulador.
- Ver historial de simulaciones.

### 9.4 Dashboard tutor

Cards:

- Total asignados.
- Riesgo alto.
- Riesgo medio.
- Sesiones del mes.

Tabla:

- Código, nombre, promedio, asistencia, riesgo, última sesión.
- Acción “Ver detalle” y “Registrar sesión”.

### 9.5 Dashboard Bienestar

Cards:

- Total evaluados.
- En riesgo.
- Cuentas creadas.
- Cargas procesadas.
- Cobertura tutorial.

Accesos rápidos:

- Nueva carga.
- Tutores.
- Asignaciones.
- Citas.
- Configuración.

### 9.6 Dashboard Autoridad

Filtros:

- Semestre.

KPIs:

- Total evaluados.
- Total en riesgo.
- Porcentaje de riesgo.
- Citas atendidas.
- Cobertura tutorial.

Gráficos:

- Barras por facultad (bajo/medio/alto).
- Barras o doughnut por escuela.
- Tabla resumen.

### 9.7 Componentes visuales

| Componente | Uso |
|---|---|
| `badge` | Riesgo, estado de cita, estado de carga |
| `stat-card` | KPIs |
| `modal` | Reasignar, cancelar, confirmar |
| `empty-state` | Sin cargas, sin citas, sin estudiantes |
| `form-error` | Error por campo |
| `toast` | Éxito/error |
| `skeleton` | Carga de tablas y dashboards |
| `confirm-dialog` | Acciones destructivas o sensibles |

### 9.8 Paleta de estados

| Estado | Color sugerido |
|---|---|
| Riesgo bajo / aprobado | `emerald` |
| Riesgo medio | `amber` |
| Riesgo alto | `rose` |
| Cita confirmada | `sky` |
| Cita reprogramada | `indigo` |
| Cita cancelada | `slate` |
| Cita completada | `emerald` |
| Carga completada | `emerald` |
| Carga fallida | `rose` |

No usar solo color: acompañar con texto e ícono.

---

## 10. Reglas de integración con el backend

### 10.1 Formato de respuesta

Todas las respuestas:

```json
{
  "ok": true,
  "mensaje": "OK",
  "data": {},
  "errores": {}
}
```

Errores de validación:

```json
{
  "ok": false,
  "mensaje": "Error de validación.",
  "data": [],
  "errores": {
    "email": ["El correo debe ser @unap.edu.pe."]
  }
}
```

La UI debe:

- Mostrar `mensaje` como toast o alerta.
- Mapear `errores` a los campos.
- No asumir que `data` existe en errores.

### 10.2 Autenticación

- Login: público; devuelve `token_temporal`.
- OTP: público; devuelve `access_token`.
- Resto de endpoints privados: `Authorization: Bearer <token>`.
- Logout: revoca token actual.
- `me`: valida token y rol.

### 10.3 Errores HTTP esperados

| Código | Significado | Acción UI |
|---|---|---|
| 401 | No autenticado / token inválido | Limpiar sesión y login |
| 403 | Sin permiso | Vista “No autorizado” o dashboard del rol |
| 404 | Recurso no encontrado | Empty state o mensaje |
| 409 | Conflicto (si se agrega) | Mostrar conflicto |
| 422 | Validación | Errores por campo |
| 429 | Demasiados intentos | Bloquear temporalmente y avisar |
| 500 | Error del servidor | Mensaje genérico y log |

### 10.4 Ejemplos de payloads

**Login**

```json
{
  "email": "bienestar@unap.edu.pe",
  "password": "Unap2026*"
}
```

**Verificar OTP**

```json
{
  "token_temporal": "uuid",
  "codigo_otp": "123456"
}
```

**Activar cuenta**

```json
{
  "token": "token_del_correo",
  "password": "NuevaClaveSegura*",
  "password_confirmation": "NuevaClaveSegura*"
}
```

**Carga CSV (multipart)**

```text
semestre=2026-II
archivo_csv=<archivo.csv>
```

**Crear tutor**

```json
{
  "nombres": "María",
  "apellidos": "Gómez",
  "email": "mgomez@unap.edu.pe",
  "escuela_id": null,
  "tipo_especialista": "psicologo",
  "capacidad_maxima": 20,
  "horarios": [
    { "dia_semana": 1, "hora_inicio": "14:00", "hora_fin": "18:00" }
  ]
}
```

**Crear cita (Bienestar)**

```json
{
  "estudiante_id": 5,
  "tutor_id": 2,
  "tipo_cita": "psicologica",
  "fecha": "2026-12-10",
  "hora_inicio": "16:00",
  "hora_fin": "17:00",
  "motivo_consulta": "Estrés por exámenes parciales"
}
```

**Registrar sesión**

```json
{
  "estudiante_id": 5,
  "cita_id": null,
  "fecha_sesion": "2026-12-01",
  "observaciones": "Presenta dificultades en Cálculo II.",
  "compromisos": "Asistir a reforzamiento martes y jueves."
}
```

> No enviar `tipo_atencion` ni `es_confidencial`: el backend los deriva.

**Simulador**

```json
{
  "nombre_curso": "Ingeniería de Software",
  "guardar_escenario": false,
  "unidades": [
    { "nombre": "Unidad 1", "peso": 0.30, "nota": 9.5 },
    { "nombre": "Unidad 2", "peso": 0.35, "nota": 11.0 },
    { "nombre": "Unidad 3", "peso": 0.35, "nota": null }
  ]
}
```

---

## 11. Seguridad y privacidad en el frontend

- No crear pantalla de registro.
- No permitir elegir rol manualmente.
- No mostrar contenido psicológico a Bienestar/Autoridad.
- No guardar observaciones clínicas en `localStorage`.
- Limpiar token y datos de usuario al cerrar sesión o recibir 401.
- No confiar en el guard de rutas del cliente; la API siempre valida.
- No exponer errores internos del servidor en producción.
- No usar correos reales en demos.
- No subir CSV reales de la institución.
- Sanitizar cualquier dato mostrado con interpolación de Blade (`{{ }}`) y evitar `{!! !!}` con datos de usuario.
- Para producción, migrar a cookies `HttpOnly` + CSRF y considerar expiración de tokens.

---

## 12. Accesibilidad y UX

- Todos los inputs con `<label>`.
- Errores asociados con `aria-describedby`.
- Foco visible en botones y enlaces.
- Contraste suficiente en badges de riesgo.
- Tablas con `<caption>` o título visible.
- Toasts con `aria-live="polite"`.
- Modales con foco atrapado y cierre con `Escape`.
- No usar solo color para indicar riesgo.
- Textos en español, fechas `es-PE`.
- Responsive: sidebar colapsable, tablas con `overflow-x-auto`, cards en grid.

---

## 13. Chart.js

### 13.1 Carga dinámica

Para no cargar Chart.js en todas las páginas:

```js
async function renderChart(canvasId, config) {
    const { default: Chart } = await import('chart.js/auto');
    const canvas = document.getElementById(canvasId);
    if (!canvas) return null;

    const existing = Chart.getChart(canvas);
    if (existing) existing.destroy();

    return new Chart(canvas, config);
}
```

### 13.2 Datos de reportes

`GET /api/reportes/riesgo` devuelve:

```json
{
  "kpis": {},
  "por_facultad": [
    { "facultad": "Ingeniería Estadística e Informática", "alto": 14, "medio": 22, "bajo": 110 }
  ],
  "por_escuela": [
    { "escuela": "Ingeniería de Sistemas", "alto": 10, "medio": 15, "bajo": 80 }
  ]
}
```

Sugerencia:

- Gráfico de barras apiladas por facultad.
- Gráfico de barras o doughnut por escuela.
- Colores consistentes con la paleta de riesgo.

---

## 14. Pruebas y QA del frontend

### 14.1 Preparación

```powershell
# Terminal 1: backend
php artisan serve

# Terminal 2: assets
npm run dev

# Terminal 3: colas (si QUEUE_CONNECTION=database)
php artisan queue:work

# Mailpit (si se usa SMTP local)
mailpit.exe
```

Si se usa `MAIL_MAILER=log`, revisar `storage/logs/laravel.log`.

### 14.2 Flujo E2E recomendado

1. Abrir `/login`.
2. Iniciar sesión como `bienestar@unap.edu.pe` / `Unap2026*`.
3. Ver OTP en Mailpit (`http://127.0.0.1:8025`) e ingresarlo.
4. Llegar al dashboard de Bienestar.
5. Crear un tutor/psicólogo.
6. Ver el correo de activación en Mailpit.
7. Abrir el enlace, activar cuenta y definir contraseña.
8. Iniciar sesión como tutor y ver su dashboard.
9. Como Bienestar, cargar un CSV ficticio.
10. Verificar resumen: medio/alto con cuentas, bajo omitido.
11. Activar un estudiante creado y ver su dashboard.
12. Agendar cita y verla en estudiante/tutor.
13. Registrar sesión como tutor.
14. Ver reportes como autoridad.
15. Probar simulador público sin login.
16. Probar simulador autenticado con guardado e historial.

### 14.3 Casos negativos

- Login con contraseña incorrecta.
- Login con cuenta pendiente de activación.
- OTP incorrecto y expirado.
- Activación con token vencido.
- Carga con email fuera de `@unap.edu.pe`.
- Carga con nota > 20 o asistencia > 100.
- Cita fuera de horario.
- Cita con solape.
- Estudiante intentando ver datos de otro estudiante.
- Tutor académico intentando registrar sesión psicológica.
- Psicólogo intentando registrar sesión académica.
- Bienestar intentando acceder a contenido clínico.
- Simulador con pesos que no suman 1.00.
- Acceso a `/bienestar/*` con rol estudiante.

### 14.4 Checklist visual

- [ ] Sin errores en consola.
- [ ] Sin warnings de Alpine.
- [ ] `npm run build` exitoso.
- [ ] Layout usable en 360 px, 768 px y 1280 px.
- [ ] Loading states visibles.
- [ ] Empty states visibles.
- [ ] Errores 422 visibles por campo.
- [ ] Toasts funcionan.
- [ ] Modales cierran con `Escape`.
- [ ] Tablas no rompen el layout.
- [ ] Chart.js se destruye antes de recrearse.

---

## 15. Requisitos no funcionales aplicados al frontend

| RNF | Aplicación frontend |
|---|---|
| Rendimiento | Evitar cargar Chart.js globalmente; usar `import()` solo en reportes; debounce en filtros |
| Seguridad | Token en `sessionStorage`, limpieza en 401, no registro público, no datos clínicos a roles no autorizados |
| Usabilidad | Sesión de tutoría en 3 pasos; mensajes claros; validación antes de enviar |
| Compatibilidad | Chrome, Firefox y Edge; Tailwind responsive |
| Auditoría | Confirmaciones antes de reasignar/cancelar/configurar |
| Accesibilidad | Labels, foco, contraste, `aria-live`, no depender solo del color |

---

## 16. Brechas de backend a coordinar antes o durante el frontend

Estas no bloquean el arranque, pero conviene resolverlas:

1. **Catálogo de escuelas** (resuelto)
   - `GET /api/escuelas` (Bienestar) alimenta la creación de tutores y los filtros.

2. **Listado de estudiantes para Bienestar**
   - No existe `GET /api/estudiantes`.
   - Para agendar citas, Bienestar puede usar `GET /api/asignaciones` (estudiantes asignados).
   - Si se necesita buscar cualquier estudiante, agregar endpoint.

3. **Umbrales configurables** (resuelto)
   - `GET` y `PUT /api/admin/configuraciones` leen y guardan en `configuraciones_sistema`.
   - `RiskService` usa primero la tabla y, como respaldo, `config('tutoria.*')`.
   - Los cambios se aplican a las cargas posteriores; no recalculan evaluaciones anteriores.

4. **Carga masiva asíncrona**
   - La carga se procesa de forma síncrona.
   - Para el prototipo, usar CSV pequeños.
   - Para archivos grandes, implementar job/cola y consultar estado con `GET /api/riesgo/cargas/{id}`.

5. **Rutas web de autenticación**
   - El backend expone login por API, no sesión web.
   - Esta guía usa token en `sessionStorage`.
   - Si se quiere SSR con sesión, agregar controladores web que hagan `Auth::login($user)`.

6. **Paginación**
   - Los listados devuelven todos los registros.
   - Para demo está bien; para producción agregar paginación y filtros server-side.

---

## 17. Datos demo

Credenciales del seeder (contraseña `Unap2026*`):

| Rol | Email |
|---|---|
| Bienestar/admin | `bienestar@unap.edu.pe` |
| Tutor académico | `tutor@unap.edu.pe` |
| Psicólogo | `psicologo@unap.edu.pe` |
| Estudiante en riesgo | `202089@unap.edu.pe` |
| Autoridad | `autoridad@unap.edu.pe` |

Reglas:

- Usar solo datos ficticios.
- No enviar correos reales.
- Mailpit: `http://127.0.0.1:8025`.
- SMTP local: `127.0.0.1:1025`.

---

## 18. Orden recomendado de implementación

1. Layouts, estilos y componentes base.
2. Cliente API y store de autenticación.
3. Landing pública y simulador público.
4. Login, OTP y activación.
5. Shell por rol y guard de sesión.
6. RF01: cargas y configuración.
7. RF08: tutores y horarios.
8. RF02: asignaciones y reasignación.
9. RF03: citas y disponibilidad.
10. RF04: panel y sesiones del tutor.
11. RF05: simulador autenticado e historial.
12. RF06: reportes con Chart.js.
13. QA E2E, accesibilidad y ajustes responsive.

---

## 19. Definition of Done general

Un incremento se considera terminado cuando:

- [ ] Todas las pantallas del incremento están implementadas.
- [ ] Cada pantalla consume el endpoint correcto.
- [ ] Los estados de carga, vacío y error están resueltos.
- [ ] Las validaciones del backend se muestran por campo.
- [ ] Los roles y permisos se respetan en la UI.
- [ ] No se expone contenido clínico a roles no autorizados.
- [ ] `npm run build` pasa.
- [ ] No hay errores en consola.
- [ ] Se probó el flujo completo con Mailpit.
- [ ] Se actualizó la documentación del incremento.

---

## 20. Referencias internas

- `resumenproyecto.md` — contrato funcional, modelo de datos y endpoints.
- `respuestas.md` — decisiones confirmadas del checklist.
- `SETUP_EXTERNO.md` — PostgreSQL, PHP, Mailpit y comandos del entorno.
- `routes/api.php` — rutas reales registradas.
- `app/Http/Controllers/Api/` — comportamiento real de cada endpoint.
