# Sistema Web de Tutoría y Alerta de Riesgo Académico — UNAP

**Curso:** Ingeniería de Software (Grupo 5)  
**Institución:** Universidad Nacional del Altiplano (UNAP)  
**Stack Oficial:** PHP 8.2+ / Laravel 12 (Backend) · PostgreSQL (Base de Datos) · Laravel Blade + Tailwind CSS + Alpine.js (Frontend) · Chart.js (Reportes) · Sanctum (API tokens para Postman/integraciones) · Mailpit/Log (captura de correos en prototipo)

---

## 1. ¿De qué trata el proyecto?

El proyecto consiste en desarrollar un **sistema web centralizado** orientado a la **Oficina de Bienestar Universitario** y a las coordinaciones de tutoría de las escuelas profesionales de la UNAP. Su propósito es pasar de un modelo de tutoría reactivo y manual a un **modelo preventivo e interactivo** que permita:

1. **Detectar tempranamente** a estudiantes en riesgo académico (por bajas calificaciones o inasistencias críticas) mediante carga masiva de archivos (CSV/Excel) y un semáforo de 3 niveles (`bajo`, `medio`, `alto`).
2. **Asignar automáticamente y de forma equitativa** un tutor académico disponible según la escuela profesional y la carga actual de casos.
3. **Centralizar el agendamiento y seguimiento de citas** de acompañamiento académico y psicológico, evitando cruces de horarios y pérdida de historiales.
4. **Ofrecer herramientas de apoyo y analítica**, como un simulador de escenarios académicos público para cualquier visitante y reportes estadísticos consolidados para autoridades.
5. **Brindar una capa pública informativa** con contenidos de cuidado emocional, hábitos de estudio y acceso al simulador, mientras que el inicio de sesión queda reservado para usuarios autorizados/provisionados por el sistema.

---

## 2. ¿Qué cosas debe tener el sistema?

### A. Roles de Usuario
* **Visitante (público):** Accede a la landing informativa (cuidado emocional, hábitos de estudio, canales de orientación) y usa el simulador académico en modo no autenticado; no guarda escenarios ni accede a datos privados.
* **Estudiante:** Recibe alertas, visualiza su estado de riesgo y tutor asignado, agenda/reprograma/cancela sus propias citas y usa el simulador académico. Solo accede a su propia información.
* **Tutor (rol base):** Usuario con `rol=tutor` y `tipo_especialista`. 
  * **Tutor académico (`tipo_especialista=academico`):** Visualiza únicamente a sus estudiantes asignados ordenados por nivel de riesgo y registra/consulta fichas de seguimiento académico de carácter no confidencial.
  * **Psicólogo (`tipo_especialista=psicologo`):** Atiende citas psicológicas y registra/consulta fichas psicológicas confidenciales únicamente de los casos que le corresponden. Es un tutor especializado; comparte el mismo rol base `tutor`.
* **Personal de Bienestar Universitario (Administrador):** Ejecuta cargas masivas, configura umbrales, administra tutores/psicólogos y horarios, reasigna casos y consulta métricas operativas. **No accede al contenido clínico** de expedientes psicológicos.
* **Autoridades / Dirección de Escuela:** Consulta reportes e indicadores agregados por facultad, escuela y semestre (sin acceso a expedientes privados ni datos clínicos individuales).

> **Nota:** El psicólogo se modela como `rol_usuario=tutor` + `tipo_especialista=psicologo`. No se crea un rol separado `psicologo`; las Policies y endpoints deben validar `rol=tutor` y el `tipo_especialista` cuando corresponda.

### B. Requisitos Funcionales (RF)
* **RF01 — Detección y Alerta Temprana:** Carga masiva CSV/Excel, validación de rangos (notas 0–20, asistencia 0–100%), cálculo de semáforo de riesgo configurable y envío de alertas al estudiante y al tutor (`@unap.edu.pe`).
  * **CSV mínimo**: `codigo_estudiante` (6 dígitos), `nombres`, `apellidos`, `email` (`@unap.edu.pe`), `escuela_codigo`, `promedio_nota`, `porcentaje_asistencia`. Campos opcionales: `semestre_actual`, `en_cuarta_matricula`.
  * **Regla de provisión de cuenta (acordada):** no existe registro público. La cuenta de estudiante se crea automáticamente si la evaluación resulta en riesgo **medio o alto**. 
  * **Riesgo bajo / aprobado**: se considera **bajo/aprobado** cuando no entra en riesgo medio ni alto (por defecto, promedio `>= 11` y asistencia sin caer en umbrales de riesgo). En ese caso el sistema **omite** creación de cuenta, asignación tutorial y alerta; solo se contabiliza en el resumen de carga.
  * **Primer acceso:** las cuentas creadas por sistema/admin usan **enlace de activación firmado** enviado por correo institucional para establecer contraseña; luego el usuario accede con login + MFA.
  * **Idempotencia:** si el estudiante ya existe, RF01 actualiza/registra la evaluación del semestre y no duplica cuentas.
* **RF02 — Asignación Automática de Tutores:** Asignación balanceada al tutor académico disponible con menor carga de la misma escuela profesional, con soporte para reasignación manual por Bienestar. Solo se asigna tutor a estudiantes en riesgo con cuenta activa/pendiente de activación según regla definida.
* **RF03 — Agendamiento y Gestión de Citas:** Reserva, consulta, reprogramación y cancelación lógica (sin borrar historial) de citas académicas y psicológicas, validando horarios de atención y evitando cruces.
* **RF04 — Panel y Seguimiento del Tutor:** Listado priorizado por riesgo y registro de sesiones (observaciones y compromisos) en un máximo de 3 pasos, con historial filtrable por estudiante.
  * **Confidencialidad:** las sesiones psicológicas (`tipo_atencion=psicologica` o `es_confidencial=true`) solo son visibles para el usuario con `rol=tutor` y `tipo_especialista=psicologo` autorizado, y, si se define, para auditoría/control estrictamente autorizado. **Bienestar administrativo y autoridades no ven contenido clínico**.
* **RF05 — Simulación Académica:** Calculadora proyectiva para que cualquier visitante simule sus notas restantes según pesos de evaluación y verifique qué puntaje necesita para aprobar ($\ge 11$).
  * **Modo público:** accesible sin login; calcula resultado pero **no guarda** escenarios.
  * **Modo autenticado (estudiante):** permite calcular y, si `guardar_escenario=true`, guardar el escenario en su historial personal.
  * Esto permite que cualquier visitante, incluidos estudiantes aprobados/no provisionados, usen la herramienta sin requerir cuenta.
* **RF06 — Reportes Institucionales:** Tablero con KPIs y gráficos estadísticos por facultad, escuela profesional y semestre. Solo datos agregados; sin expedientes clínicos ni detalle sensible individual para autoridades.
* **RF07 (Recomendado) — Autenticación, Roles y MFA:** Inicio de sesión con correo institucional `@unap.edu.pe`, verificación en dos pasos (OTP por correo) y control de acceso por roles (RBAC). **No hay registro público**. El acceso privado es solo para usuarios provisionados por el sistema/admin.
* **RF08 (Recomendado) — Gestión de Tutores y Parámetros (Bienestar):** Administración de tutores/psicólogos, franjas horarias y umbrales configurables de riesgo. La creación de usuarios internos la realiza Bienestar/admin. Los tutores académicos y psicólogos se crean como `rol=tutor` con `tipo_especialista` correspondiente.

### C. Requisitos No Funcionales y Seguridad (RNF)
* **RNF01 (Rendimiento):** Carga de paneles y reservas en 2 a 3 segundos (índices compuestos en PostgreSQL). Cargas masivas grandes deben procesarse por **colas/jobs** (`QUEUE_CONNECTION=database`/Redis) con estado de procesamiento.
* **RNF02 (Seguridad y Confidencialidad):** RBAC, MFA por OTP, contraseñas con `Bcrypt`/`Argon2`, cifrado de observaciones sensibles (`encrypted` en Eloquent), aislamiento estricto entre expedientes académicos y psicológicos, protección CSRF, prevención de IDOR mediante Laravel Policies, sanitización de CSV contra *Formula Injection* y transporte HTTPS/TLS.
  * **Sin registro público**: solo login, activación por enlace firmado y recuperación/activación controlada.
  * **OTP**: hash, expiración corta, máximo de intentos, invalidación al usar, rate limiting por IP/correo.
  * **Activación**: token firmado de un solo uso y con expiración; invalidar tokens previos al generar uno nuevo.
  * **Correo en prototipo**: no enviar correos reales a personas/institución. Usar **Mailpit** (recomendado) o `MAIL_MAILER=log` para capturar OTP/activación/alertas localmente. Usar solo datos ficticios aunque el dominio sea `@unap.edu.pe`.
  * **Auditoría**: registrar cargas, reasignaciones, cambios de umbrales, accesos/creación de sesiones sensibles, activaciones y cancelaciones.
* **RNF03 (Usabilidad y Compatibilidad):** Registro de sesión tutorial en máximo 3 pasos; compatible con Chrome, Firefox y Edge.
* **RNF04 (Disponibilidad):** Estabilidad funcional validada en pruebas; SLA de 99.9% proyectado para entorno de producción institucional.

### D. Estrategia de Construcción
1. **Fase 1 (100% Backend + PostgreSQL):** Migraciones, Enums/constantes, Seeders, Seguridad (Auth + OTP + Activación + Policies), Servicios, FormRequests, Jobs/colas y pruebas de API.
2. **Fase 2 (Frontend en 3 Incrementos):**
   * **Incremento 0:** Landing pública (información + simulador público) + Login/MFA/Activación, Layout por rol, RF01 (Carga masiva y semáforo) y configuración de umbrales.
   * **Incremento 1:** Gestión de tutores/horarios, RF02 (Asignaciones) y RF03 (Citas y disponibilidad).
   * **Incremento 2:** RF04 (Panel del tutor en 3 pasos), RF05 (Simulador con guardado autenticado) y RF06 (Reportes con Chart.js).

### E. Decisiones Técnicas Acordadas
* **Laravel 12**: se mantiene; compatible con el alcance del proyecto.
* **PostgreSQL**: base de datos oficial. Configurar `DB_CONNECTION=pgsql` en `.env`/`.env.example`.
* **Sin registro público**: no se expone `POST /auth/register`. Las cuentas se crean por provisión administrativa o por RF01.
* **Cuenta de estudiante por RF01**: se crea solo cuando la evaluación resulte en riesgo **medio o alto**; si queda en riesgo bajo/aprobado (ej. promedio `>= 11` y sin criterios de riesgo), se omite creación de cuenta, asignación y alerta.
* **Primer acceso**: enlace de activación firmado por correo para establecer contraseña.
* **Auth para Postman y web**: **Sanctum + sesión**.  
  * `routes/web.php`: vistas Blade y flujo web con sesión/CSRF.  
  * `routes/api.php`: endpoints `/api/*` con `auth:sanctum` para Postman/integraciones.  
  * Reutilizar lógica en Services, FormRequests, Policies y Resources; evitar duplicar reglas de negocio.
* **Privacidad psicológica**: contenido clínico solo para psicólogo autorizado (`rol=tutor`, `tipo_especialista=psicologo`); Bienestar/autoridad ven métricas agregadas, no detalle clínico.
* **Dominio de correo del prototipo**: se estandariza `@unap.edu.pe` en validaciones, seeders, CSV y Postman. Es una regla del prototipo; **no se envían correos reales**.
* **Correos en demo**: usar **Mailpit** (SMTP local) o `MAIL_MAILER=log`. No configurar SMTP institucional real. Usar datos ficticios y no generar CSV con correos que puedan pertenecer a personas reales.
* **Área pública**: landing informativa + simulador público sin guardado. Login solo para usuarios autorizados/provisionados.

---

## 3. Contrato Maestro JSON (Base de Datos, Backend y Frontend)

Guarda este bloque como referencia única (`docs/contrato-api.json`). Todas las respuestas del backend siguen el formato estándar: `{ "ok": true|false, "mensaje": "...", "data": {}, "errores": {} }`.

> **Nota de implementación:** los ejemplos bajo `response_data` representan el contenido de `data`. En la respuesta HTTP real deben ir envueltos por el formato estándar. Para errores de validación usar `ok:false`, `errores` por campo y código HTTP adecuado (422/401/403/404/409).

```json
{
  "proyecto": {
    "nombre": "Sistema Web de Tutoría y Alerta de Riesgo Académico - UNAP",
    "arquitectura": "Laravel 12 (Backend API/Web) + PostgreSQL + Blade/Tailwind/Alpine.js + Chart.js",
    "convencion_claves": "snake_case",
    "autenticacion": "Sanctum Bearer para /api/* y sesión web para Blade; sin registro público"
  },
  "configuracion_sistema": {
    "dominio_institucional": "unap.edu.pe",
    "dominio_correo_permitido": "unap.edu.pe",
    "mail_modo_prototipo": "mailpit_or_log",
    "semestre_activo": "2026-II",
    "nota_umbral_aprobacion": 11.0,
    "nota_umbral_riesgo": 11.0,
    "nota_umbral_critico": 8.0,
    "asistencia_umbral_riesgo": 85.0,
    "asistencia_umbral_critico": 70.0,
    "capacidad_maxima_tutor_default": 15,
    "tamano_max_csv_kb": 2048,
    "otp_expiracion_minutos": 10,
    "otp_max_intentos": 5,
    "activacion_expiracion_horas": 24,
    "crear_cuenta_solo_riesgo_medio_alto": true,
    "simulador_publico": true
  },
  "enums": {
    "rol_usuario": ["estudiante", "tutor", "bienestar", "autoridad"],
    "tipo_especialista": ["academico", "psicologo"],
    "estado_cuenta": ["pendiente_activacion", "activa", "inactiva", "bloqueada"],
    "nivel_riesgo": ["bajo", "medio", "alto"],
    "origen_asignacion": ["automatica", "manual"],
    "estado_asignacion": ["activa", "reasignada", "cerrada"],
    "tipo_cita": ["academica", "psicologica"],
    "estado_cita": ["confirmada", "reprogramada", "cancelada", "completada"],
    "estado_proyeccion": ["aprobado", "en_riesgo", "desaprobado"],
    "estado_carga_masiva": ["pendiente", "procesando", "completada", "fallida"]
  },
  "esquema_base_datos": {
    "users": {
      "id": "bigint PK",
      "codigo_institucional": "varchar(12) UNIQUE nullable",
      "nombres": "varchar(100)",
      "apellidos": "varchar(100)",
      "email": "varchar(150) UNIQUE (@unap.edu.pe)",
      "password": "varchar(255) nullable (Bcrypt/Argon2; null hasta activación)",
      "rol": "enum(rol_usuario)",
      "estado_cuenta": "enum(estado_cuenta) default pendiente_activacion",
      "mfa_habilitado": "boolean default true",
      "otp_codigo_hash": "varchar(255) nullable",
      "otp_expira_en": "timestamp nullable",
      "otp_intentos": "smallint default 0",
      "activation_token_hash": "varchar(255) nullable",
      "activation_token_expira_en": "timestamp nullable",
      "activated_at": "timestamp nullable",
      "ultimo_acceso_at": "timestamp nullable",
      "activo": "boolean default true",
      "created_at": "timestamp",
      "updated_at": "timestamp"
    },
    "escuelas_profesionales": {
      "id": "bigint PK",
      "facultad": "varchar(120)",
      "nombre": "varchar(120) UNIQUE",
      "codigo_escuela": "varchar(20) UNIQUE"
    },
    "estudiantes": {
      "id": "bigint PK",
      "user_id": "bigint FK -> users.id UNIQUE",
      "codigo_estudiante": "char(6) UNIQUE",
      "escuela_id": "bigint FK -> escuelas_profesionales.id",
      "semestre_actual": "varchar(10)",
      "en_cuarta_matricula": "boolean default false"
    },
    "tutores": {
      "id": "bigint PK",
      "user_id": "bigint FK -> users.id UNIQUE",
      "escuela_id": "bigint FK -> escuelas_profesionales.id nullable",
      "tipo_especialista": "enum(tipo_especialista)",
      "capacidad_maxima": "smallint default 15",
      "activo": "boolean default true"
    },
    "horarios_tutores": {
      "id": "bigint PK",
      "tutor_id": "bigint FK -> tutores.id",
      "dia_semana": "smallint (1=Lun .. 6=Sab)",
      "hora_inicio": "time",
      "hora_fin": "time",
      "activo": "boolean default true"
    },
    "configuraciones_sistema": {
      "id": "bigint PK",
      "clave": "varchar(80) UNIQUE",
      "valor": "varchar(255)",
      "descripcion": "varchar(255)",
      "actualizado_por_user_id": "bigint FK -> users.id",
      "updated_at": "timestamp"
    },
    "cargas_masivas": {
      "id": "bigint PK",
      "subido_por_user_id": "bigint FK -> users.id",
      "semestre": "varchar(10)",
      "nombre_archivo": "varchar(180)",
      "estado": "enum(estado_carga_masiva) default pendiente",
      "total_filas": "int default 0",
      "total_validos": "int default 0",
      "total_rechazados": "int default 0",
      "total_aprobados_omitidos": "int default 0",
      "total_cuentas_creadas": "int default 0",
      "resumen_escuelas_json": "jsonb nullable (conteos bajo/medio/alto/total por escuela para RF06; no crea users/estudiantes para bajo)",
      "errores_json": "jsonb nullable",
      "created_at": "timestamp",
      "updated_at": "timestamp"
    },
    "evaluaciones_riesgo": {
      "id": "bigint PK",
      "carga_id": "bigint FK -> cargas_masivas.id",
      "estudiante_id": "bigint FK -> estudiantes.id",
      "semestre": "varchar(10)",
      "promedio_nota": "decimal(4,2) (0.00 - 20.00)",
      "porcentaje_asistencia": "decimal(5,2) (0.00 - 100.00)",
      "nivel_riesgo": "enum(nivel_riesgo)",
      "motivos_json": "jsonb",
      "alerta_enviada_at": "timestamp nullable",
      "created_at": "timestamp"
    },
    "asignaciones_tutoria": {
      "id": "bigint PK",
      "estudiante_id": "bigint FK -> estudiantes.id",
      "tutor_id": "bigint FK -> tutores.id",
      "semestre": "varchar(10)",
      "origen": "enum(origen_asignacion)",
      "estado": "enum(estado_asignacion)",
      "motivo_reasignacion": "varchar(255) nullable",
      "asignado_en": "timestamp"
    },
    "citas": {
      "id": "bigint PK",
      "estudiante_id": "bigint FK -> estudiantes.id",
      "tutor_id": "bigint FK -> tutores.id",
      "tipo_cita": "enum(tipo_cita)",
      "fecha": "date",
      "hora_inicio": "time",
      "hora_fin": "time",
      "estado": "enum(estado_cita)",
      "motivo_consulta": "varchar(300) nullable",
      "motivo_cancelacion": "varchar(300) nullable",
      "cancelado_por_user_id": "bigint FK -> users.id nullable",
      "created_at": "timestamp",
      "updated_at": "timestamp"
    },
    "sesiones_tutoria": {
      "id": "bigint PK",
      "asignacion_id": "bigint FK -> asignaciones_tutoria.id nullable",
      "cita_id": "bigint FK -> citas.id nullable",
      "tutor_id": "bigint FK -> tutores.id",
      "estudiante_id": "bigint FK -> estudiantes.id",
      "tipo_atencion": "enum(tipo_cita)",
      "fecha_sesion": "date",
      "observaciones": "text (CIFRADO Eloquent encrypted)",
      "compromisos": "text (CIFRADO si tipo_atencion=psicologica o es_confidencial=true)",
      "es_confidencial": "boolean default false",
      "created_at": "timestamp"
    },
    "simulaciones_academicas": {
      "id": "bigint PK",
      "estudiante_id": "bigint FK -> estudiantes.id",
      "semestre": "varchar(10)",
      "nombre_curso": "varchar(120)",
      "unidades_json": "jsonb",
      "promedio_proyectado": "decimal(4,2)",
      "nota_minima_restante": "decimal(4,2) nullable",
      "estado_proyeccion": "enum(estado_proyeccion)",
      "created_at": "timestamp"
    },
    "notificaciones_sistema": {
      "id": "uuid PK",
      "user_id": "bigint FK -> users.id",
      "tipo": "varchar(60)",
      "titulo": "varchar(150)",
      "mensaje": "text",
      "datos_json": "jsonb",
      "leida_at": "timestamp nullable",
      "created_at": "timestamp"
    },
    "auditoria_eventos": {
      "id": "bigint PK",
      "user_id": "bigint FK -> users.id nullable",
      "accion": "varchar(80)",
      "entidad": "varchar(60)",
      "entidad_id": "bigint nullable",
      "ip_origen": "varchar(45)",
      "detalle_json": "jsonb",
      "created_at": "timestamp"
    }
  },
  "contratos_endpoints": {
    "auth_y_seguridad": {
      "POST /api/auth/login": {
        "publico": true,
        "request": { "email": "2021089@unap.edu.pe", "password": "********" },
        "response_data": { "requiere_mfa": true, "token_temporal": "uuid", "destino_otp": "2021***@unap.edu.pe" }
      },
      "POST /api/auth/verificar-otp": {
        "publico": true,
        "request": { "token_temporal": "uuid", "codigo_otp": "482910" },
        "response_data": {
          "access_token": "bearer_token_sanctum",
          "token_type": "Bearer",
          "usuario": { "id": 12, "nombres": "David", "apellidos": "Mamani", "email": "2021089@unap.edu.pe", "rol": "estudiante" },
          "ruta_inicio": "/estudiante/dashboard"
        }
      },
      "POST /api/auth/activar-cuenta": {
        "publico": true,
        "request": { "token": "token_firmado_email", "password": "NuevaClaveSegura*", "password_confirmation": "NuevaClaveSegura*" },
        "response_data": { "activada": true, "mensaje": "Cuenta activada. Ya puede iniciar sesión." }
      },
      "POST /api/auth/reenviar-activacion": {
        "publico": true,
        "request": { "email": "202089@unap.edu.pe" },
        "response_data": { "enviado": true }
      },
      "POST /api/auth/logout": {
        "roles_permitidos": ["estudiante", "tutor", "bienestar", "autoridad"],
        "response_data": { "logout": true }
      },
      "GET /api/auth/me": {
        "roles_permitidos": ["estudiante", "tutor", "bienestar", "autoridad"],
        "response_data": { "id": 12, "email": "2021089@unap.edu.pe", "rol": "estudiante", "estado_cuenta": "activa" }
      }
    },
    "rf01_deteccion_riesgo": {
      "POST /api/riesgo/cargas": {
        "roles_permitidos": ["bienestar"],
        "request_multipart": { "semestre": "2026-II", "archivo_csv": "file(.csv) opcional", "csv_texto": "string CSV opcional" },
        "reglas": [
          "Prototipo: solo CSV UTF-8. Debe incluir al menos: codigo_estudiante(6), nombres, apellidos, email(@unap.edu.pe), escuela_codigo, promedio_nota, porcentaje_asistencia.",
          "Calcular semáforo con umbrales configurables. Si nivel_riesgo es medio o alto, crear/provisionar cuenta y asignar tutor según RF02.",
          "Si nivel_riesgo es bajo (aprobado/sin criterios de riesgo, ej. promedio >= 11 y asistencia adecuada), no crear cuenta, no asignar tutor y no enviar alerta; contabilizar como omitido y agregarlo a resumen_escuelas_json para RF06.",
          "Si ya existe estudiante/cuenta, reutilizarla; no duplicar. Registrar evaluación del semestre.",
          "Procesar por job/cola cuando el archivo supere el umbral definido; responder con estado de carga."
        ],
        "response_data": {
          "carga_id": 4,
          "estado": "completada",
          "resumen": { "total_filas": 47, "total_validos": 45, "total_rechazados": 2, "total_aprobados_omitidos": 25, "total_cuentas_creadas": 8, "alto": 8, "medio": 12, "bajo": 25 },
          "resumen_escuelas": [{ "facultad": "Ingeniería", "escuela": "Ingeniería de Sistemas", "codigo_escuela": "SIS", "bajo": 25, "medio": 12, "alto": 8, "total": 45 }],
          "asignaciones_automaticas_creadas": 15,
          "alertas_enviadas": 20,
          "registros_rechazados": [{ "fila": 4, "codigo_estudiante": "202102", "error": "Nota fuera de rango (0-20)" }],
          "evaluaciones": [{ "estudiante_id": 5, "codigo_estudiante": "202089", "nivel_riesgo": "alto", "cuenta_creada": true, "activacion_enviada": true }]
        }
      },
      "GET /api/riesgo/cargas": {
        "roles_permitidos": ["bienestar"],
        "query": { "semestre": "2026-II opcional" },
        "response_data": { "cargas": [{ "carga_id": 4, "semestre": "2026-II", "estado": "completada", "resumen": {}, "resumen_escuelas": [] }] }
      },
      "GET /api/riesgo/cargas/{carga_id}": {
        "roles_permitidos": ["bienestar"],
        "response_data": { "carga": { "carga_id": 4, "estado": "completada", "resumen": {}, "resumen_escuelas": [], "registros_rechazados": [] } }
      },
      "PUT /api/admin/configuraciones": {
        "roles_permitidos": ["bienestar"],
        "request": { "nota_umbral_riesgo": 11.0, "nota_umbral_critico": 8.0, "asistencia_umbral_riesgo": 85.0 },
        "response_data": { "actualizado": true }
      }
    },
    "rf02_y_gestion_tutores": {
      "GET /api/asignaciones": {
        "roles_permitidos": ["bienestar", "tutor"],
        "query": { "semestre": "2026-II", "escuela_id": 1, "estado": "activa" },
        "response_data": {
          "asignaciones": [
            {
              "asignacion_id": 10,
              "estudiante": { "id": 5, "codigo_estudiante": "2021089", "nombre_completo": "David Mamani", "nivel_riesgo": "alto" },
              "tutor": { "id": 1, "nombre_completo": "Dr. Carlos Pérez", "carga_actual": 6, "capacidad_maxima": 15 },
              "origen": "automatica",
              "estado": "activa"
            }
          ]
        }
      },
      "POST /api/asignaciones/{asignacion_id}/reasignar": {
        "roles_permitidos": ["bienestar"],
        "request": { "nuevo_tutor_id": 3, "motivo_reasignacion": "Balanceo manual por solicitud" },
        "response_data": { "asignacion_id": 11, "estado": "activa" }
      },
      "POST /api/admin/tutores": {
        "roles_permitidos": ["bienestar"],
        "request": {
          "nombres": "María",
          "apellidos": "Gómez",
          "email": "mgomez@unap.edu.pe",
          "escuela_id": null,
          "tipo_especialista": "psicologo",
          "capacidad_maxima": 20,
          "horarios": [{ "dia_semana": 1, "hora_inicio": "14:00", "hora_fin": "18:00" }]
        }
      }
    },
    "rf03_gestion_citas": {
      "GET /api/citas/disponibilidad": {
        "roles_permitidos": ["estudiante", "bienestar"],
        "query": { "tutor_id": 2, "fecha": "2026-12-10" },
        "response_data": {
          "horario_atencion": { "hora_inicio": "14:00", "hora_fin": "18:00" },
          "bloques_ocupados": [{ "hora_inicio": "15:00", "hora_fin": "16:00" }]
        }
      },
      "POST /api/citas": {
        "roles_permitidos": ["estudiante", "bienestar"],
        "request": {
          "tutor_id": 2,
          "tipo_cita": "psicologica",
          "fecha": "2026-12-10",
          "hora_inicio": "16:00",
          "hora_fin": "17:00",
          "motivo_consulta": "Estrés por exámenes parciales"
        },
        "response_data": { "cita_id": 21, "estado": "confirmada" }
      },
      "PATCH /api/citas/{cita_id}/reprogramar": {
        "roles_permitidos": ["estudiante", "bienestar"],
        "request": { "fecha": "2026-12-11", "hora_inicio": "14:00", "hora_fin": "15:00" },
        "response_data": { "cita_id": 21, "estado": "reprogramada" }
      },
      "PATCH /api/citas/{cita_id}/cancelar": {
        "roles_permitidos": ["estudiante", "bienestar"],
        "request": { "motivo_cancelacion": "Cruce con práctica calificada" },
        "response_data": { "cita_id": 21, "estado": "cancelada" }
      }
    },
    "rf04_panel_seguimiento": {
      "GET /api/tutor/estudiantes": {
        "roles_permitidos": ["tutor", "bienestar"],
        "query": { "nivel_riesgo": "alto" },
        "reglas": [
          "Tutor académico: lista estudiantes de sus asignaciones activas (`asignaciones_tutoria`).",
          "Psicólogo: lista estudiantes que tienen/tuvieron citas psicológicas con él.",
          "Bienestar ve vista operativa; no acceder a contenido clínico psicológico."
        ],
        "response_data": {
          "kpis": { "total_asignados": 6, "riesgo_alto": 2, "riesgo_medio": 3, "sesiones_mes": 9 },
          "estudiantes": [
            {
              "estudiante_id": 5,
              "codigo_estudiante": "2021089",
              "nombre_completo": "David Mamani",
              "promedio_nota": 8.0,
              "porcentaje_asistencia": 80.0,
              "nivel_riesgo": "alto",
              "ultima_sesion": "2026-11-28"
            }
          ]
        }
      },
      "POST /api/tutor/sesiones": {
        "roles_permitidos": ["tutor"],
        "request": {
          "estudiante_id": 5,
          "cita_id": null,
          "fecha_sesion": "2026-12-01",
          "observaciones": "Presenta dificultades en Cálculo II.",
          "compromisos": "Asistir a reforzamiento martes y jueves."
        },
        "reglas": [
          "El backend ignora `tipo_atencion` y `es_confidencial` del request y los deriva de `auth()->user()->tutor->tipo_especialista`.",
          "Psicólogo => tipo_atencion=psicologica, es_confidencial=true. Académico => tipo_atencion=academica, es_confidencial=false.",
          "Solo el psicólogo autorizado puede crear/ver sesiones psicológicas."
        ],
        "response_data": { "sesion_id": 14, "tipo_atencion": "academica", "es_confidencial": false }
      },
      "GET /api/tutor/sesiones": {
        "roles_permitidos": ["tutor"],
        "query": { "estudiante_id": 5 },
        "reglas": [
          "Tutor académico ve sesiones académicas propias.",
          "Psicólogo (rol tutor + tipo_especialista=psicologo) ve sesiones psicológicas propias/autorizadas.",
          "Bienestar/autoridad no consumen contenido clínico por este endpoint."
        ],
        "response_data": {
          "historial": [
            {
              "sesion_id": 14,
              "fecha_sesion": "2026-12-01",
              "codigo_estudiante": "2021089",
              "tipo_atencion": "academica",
              "observaciones": "Presenta dificultades en Cálculo II.",
              "compromisos": "Asistir a reforzamiento martes y jueves."
            }
          ]
        }
      }
    },
    "rf05_simulador_academico": {
      "POST /api/simulador/calcular": {
        "publico": true,
        "roles_permitidos": ["publico", "estudiante"],
        "reglas": [
          "Accesible sin autenticación para cálculo público; no guarda escenarios.",
          "Si el usuario autenticado es estudiante y guardar_escenario=true, guarda en simulaciones_academicas.",
          "Si guardar_escenario=true sin estudiante autenticado, ignorar guardado y devolver cálculo."
        ],
        "request": {
          "nombre_curso": "Ingeniería de Software",
          "guardar_escenario": false,
          "unidades": [
            { "nombre": "Unidad 1", "peso": 0.30, "nota": 9.5 },
            { "nombre": "Unidad 2", "peso": 0.35, "nota": 11.0 },
            { "nombre": "Unidad 3", "peso": 0.35, "nota": null }
          ]
        },
        "response_data": {
          "promedio_actual_ponderado": 6.70,
          "peso_restante": 0.35,
          "nota_minima_restante": 12.29,
          "es_posible_aprobar": true,
          "estado_proyeccion": "en_riesgo",
          "guardado": false
        }
      },
      "GET /api/simulador/historial": {
        "roles_permitidos": ["estudiante"],
        "response_data": { "historial": [{ "simulacion_id": 1, "nombre_curso": "Ingeniería de Software", "estado_proyeccion": "en_riesgo" }] }
      }
    },
    "estudiante": {
      "GET /api/estudiante/resumen": {
        "roles_permitidos": ["estudiante"],
        "response_data": { "estudiante": { "codigo_estudiante": "202089" }, "riesgo": { "nivel_riesgo": "alto" }, "tutor_asignado": { "nombre_completo": "Dr. Carlos Pérez" } }
      }
    },
    "rf06_reportes_institucionales": {
      "GET /api/reportes/riesgo": {
        "roles_permitidos": ["autoridad", "bienestar"],
        "query": { "semestre": "2026-II", "facultad": null, "escuela_id": null },
        "response_data": {
          "kpis": {
            "total_evaluados": 420,
            "total_en_riesgo": 95,
            "porcentaje_riesgo": 22.6,
            "citas_atendidas": 64,
            "tasa_cobertura_tutorial": 88.4
          },
          "notas": "total_evaluados y conteos bajo incluyen agregados de cargas_masivas.resumen_escuelas_json (Opción B); no se crean users/estudiantes para riesgo bajo.",
          "por_facultad": [
            { "facultad": "Ingeniería Estadística e Informática", "alto": 14, "medio": 22, "bajo": 110 }
          ],
          "por_escuela": [
            { "escuela": "Ingeniería de Sistemas", "alto": 10, "medio": 15, "bajo": 80 }
          ]
        }
      }
    }
  }
}
```

---

## 4. Notas de Implementación y Checklist (antes de codificar)

### Ideas pendientes (no implementar ahora)
* **Tutoría voluntaria para aprobados**: permitir que un estudiante aprobado solicite tutoría desde la web pública; el sistema provisionaría cuenta y Bienestar asignaría tutor. Pendiente de definir alcance, flujo y reglas.

### Reglas clave acordadas
* **No hay registro público**. Solo login + MFA + activación por enlace firmado.
* **RF01 crea cuenta automática solo para riesgo medio/alto**. Riesgo bajo/aprobado: se omite cuenta, asignación y alerta; se contabiliza en el resumen de carga y en `cargas_masivas.resumen_escuelas_json` (agregado por escuela) para alimentar RF06 sin crear `user/estudiante`.
* **Psicólogo = `rol=tutor` + `tipo_especialista=psicologo`**. Tutor académico = `rol=tutor` + `tipo_especialista=academico`.
* **Auth**: Sanctum Bearer para Postman/`/api/*`; sesión web para Blade. Compartir lógica en Services/Policies.
* **Privacidad psicológica**: contenido clínico solo para psicólogo autorizado (rol tutor + tipo especialista psicólogo).
* **Dominio de correo prototipo**: usar `@unap.edu.pe` de forma consistente. No enviar correos reales; usar Mailpit/log y datos ficticios.
* **RF01 prototipo**: solo CSV UTF-8 (`archivo_csv` o `csv_texto`), sin librería XLSX.
* **Web pública**: landing informativa + simulador público. El login es solo para usuarios autorizados/provisionados.

### Ajustes técnicos recomendados
* **PostgreSQL desde inicio**: configurar `.env`, `.env.example`, `DB_CONNECTION=pgsql`; habilitar `pdo_pgsql`.
* **Sanctum**: instalar/configurar, agregar `routes/api.php`, exponer `api` en `bootstrap/app.php`, `auth:sanctum` y abilities/roles según diseño.
* **Mail en prototipo**: configurar `MAIL_MAILER=smtp`, `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025` para Mailpit, o `MAIL_MAILER=log`. No usar SMTP institucional real. Estandarizar `MAIL_FROM_ADDRESS=no-reply@unap.edu.pe`.
* **Dominio configurable**: agregar `INSTITUTION_EMAIL_DOMAIN=unap.edu.pe` y validar correos/CSV contra ese dominio. En prototipo mantener solo `unap.edu.pe` para evitar confusión.
* **Dependencias frontend**: agregar Alpine.js y Chart.js; mantener Tailwind v4.
* **Índices mínimos**:  
  `evaluaciones_riesgo(estudiante_id, semestre)`, `evaluaciones_riesgo(semestre, nivel_riesgo)`,  
  `asignaciones_tutoria(estudiante_id, semestre, estado)`, `asignaciones_tutoria(tutor_id, estado)`,  
  `citas(tutor_id, fecha, estado)`, `citas(estudiante_id, fecha, estado)`,  
  `sesiones_tutoria(estudiante_id, fecha_sesion)`, `notificaciones_sistema(user_id, leida_at)`.
* **Solape de citas**: validar en app + transacción/bloqueo; no permitir citas sobre `confirmada/reprogramada` activas del mismo tutor.
* **Enums en PostgreSQL**: preferir PHP backed enums + string/check constraints para facilitar cambios.
* **Jobs/colas**: carga masiva, envío de OTP/activación/alertas por cola; manejar estado de `cargas_masivas`.
* **Auditoría**: cargas, reasignaciones, cambios de umbrales, accesos/acciones sobre sesiones sensibles, activaciones.
* **Datos de demo**: usar seeders/CSV ficticios con correos `@unap.edu.pe` que no correspondan a personas reales. No importar CSV reales de la institución.
* **Seeders base**: crear Bienestar admin, tutor académico, tutor psicólogo (`rol=tutor`, `tipo_especialista=psicologo`), estudiante en riesgo, autoridad. Todos con correos ficticios `@unap.edu.pe`.
* **Pruebas**: feature tests para login OTP, activación, IDOR, solape de citas, validación CSV, creación automática solo en riesgo medio/alto, omisión de aprobados, aislamiento psicológico y simulador público sin guardado.

---

## 5. Colección de Pruebas en Formato Postman (Importable)

Puedes copiar el siguiente JSON, guardarlo como `tutoria_unap_postman.json` e importarlo directamente en **Postman** (`Import → Raw text / File`). Incluye variables de entorno (`base_url`, `token`, `token_temporal`, `cita_id`) y pruebas de los flujos principales.

> **Nota:** No hay registro público. Para probar creación de cuentas usa `RF01` (creación automática de estudiante en riesgo) o endpoints administrativos de Bienestar. La activación de cuenta se prueba con `POST /api/auth/activar-cuenta`.

```json
{
  "info": {
    "name": "Tutoría y Alerta Temprana UNAP - Backend API",
    "description": "Colección de pruebas funcionales y de seguridad (Auth+MFA, RF01, RF02, RF03, RF04, RF05, RF06).",
    "schema": "https://schema.getpostman.com/json/collection/v2.1.0/collection.json"
  },
  "variable": [
    { "key": "base_url", "value": "http://127.0.0.1:8000/api" },
    { "key": "token", "value": "" },
    { "key": "token_temporal", "value": "" },
    { "key": "cita_id", "value": "1" }
  ],
  "item": [
    {
      "name": "01. Auth y Seguridad (MFA)",
      "item": [
        {
          "name": "Login (Genera OTP)",
          "request": {
            "method": "POST",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Content-Type", "value": "application/json" }
            ],
            "url": "{{base_url}}/auth/login",
            "body": {
              "mode": "raw",
              "raw": "{\n  \"email\": \"bienestar@unap.edu.pe\",\n  \"password\": \"Unap2026*\"\n}"
            }
          }
        },
        {
          "name": "Verificar OTP (Obtiene Bearer Token)",
          "request": {
            "method": "POST",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Content-Type", "value": "application/json" }
            ],
            "url": "{{base_url}}/auth/verificar-otp",
            "body": {
              "mode": "raw",
              "raw": "{\n  \"token_temporal\": \"{{token_temporal}}\",\n  \"codigo_otp\": \"123456\"\n}"
            }
          }
        },
        {
          "name": "Activar cuenta (link firmado)",
          "request": {
            "method": "POST",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Content-Type", "value": "application/json" }
            ],
            "url": "{{base_url}}/auth/activar-cuenta",
            "body": {
              "mode": "raw",
              "raw": "{\n  \"token\": \"token_firmado_email\",\n  \"password\": \"NuevaClaveSegura*\",\n  \"password_confirmation\": \"NuevaClaveSegura*\"\n}"
            }
          }
        },
        {
          "name": "Reenviar Activación",
          "request": {
            "method": "POST",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Content-Type", "value": "application/json" }
            ],
            "url": "{{base_url}}/auth/reenviar-activacion",
            "body": {
              "mode": "raw",
              "raw": "{\n  \"email\": \"202089@unap.edu.pe\"\n}"
            }
          }
        }
      ]
    },
    {
      "name": "02. RF01 - Carga Masiva y Riesgo",
      "item": [
        {
          "name": "Procesar CSV en texto (Valida rangos + Semáforo + crea cuenta solo en riesgo)",
          "request": {
            "method": "POST",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Authorization", "value": "Bearer {{token}}" },
              { "key": "Content-Type", "value": "application/json" }
            ],
            "url": "{{base_url}}/riesgo/cargas",
            "body": {
              "mode": "raw",
              "raw": "{\n  \"semestre\": \"2026-II\",\n  \"csv_texto\": \"codigo_estudiante,nombres,apellidos,email,escuela_codigo,promedio_nota,porcentaje_asistencia\\n202015,Ana,Perez,202015@unap.edu.pe,SIS,14.5,90\\n202089,David,Mamani,202089@unap.edu.pe,SIS,08.0,80\\n202102,Luis,Quispe,202102@unap.edu.pe,SIS,25.0,100\\n202204,Maria,Lopez,202204@unap.edu.pe,SIS,10.5,75\"\n}"
            }
          }
        },
        {
          "name": "Listar Cargas Masivas",
          "request": {
            "method": "GET",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Authorization", "value": "Bearer {{token}}" }
            ],
            "url": "{{base_url}}/riesgo/cargas?semestre=2026-II"
          }
        },
        {
          "name": "Ver Detalle de Carga",
          "request": {
            "method": "GET",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Authorization", "value": "Bearer {{token}}" }
            ],
            "url": "{{base_url}}/riesgo/cargas/1"
          }
        },
        {
          "name": "Actualizar Umbrales de Riesgo (Bienestar)",
          "request": {
            "method": "PUT",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Authorization", "value": "Bearer {{token}}" },
              { "key": "Content-Type", "value": "application/json" }
            ],
            "url": "{{base_url}}/admin/configuraciones",
            "body": {
              "mode": "raw",
              "raw": "{\n  \"nota_umbral_riesgo\": 11.0,\n  \"nota_umbral_critico\": 8.0,\n  \"asistencia_umbral_riesgo\": 85.0\n}"
            }
          }
        }
      ]
    },
    {
      "name": "03. RF02 - Tutores y Asignaciones",
      "item": [
        {
          "name": "Registrar Tutor / Psicólogo con Horarios",
          "request": {
            "method": "POST",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Authorization", "value": "Bearer {{token}}" },
              { "key": "Content-Type", "value": "application/json" }
            ],
            "url": "{{base_url}}/admin/tutores",
            "body": {
              "mode": "raw",
              "raw": "{\n  \"nombres\": \"María\",\n  \"apellidos\": \"Gómez\",\n  \"email\": \"mgomez@unap.edu.pe\",\n  \"escuela_id\": null,\n  \"tipo_especialista\": \"psicologo\",\n  \"capacidad_maxima\": 20,\n  \"horarios\": [\n    { \"dia_semana\": 1, \"hora_inicio\": \"14:00\", \"hora_fin\": \"18:00\" },\n    { \"dia_semana\": 3, \"hora_inicio\": \"14:00\", \"hora_fin\": \"18:00\" }\n  ]\n}"
            }
          }
        },
        {
          "name": "Consultar Asignaciones Activas",
          "request": {
            "method": "GET",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Authorization", "value": "Bearer {{token}}" }
            ],
            "url": "{{base_url}}/asignaciones?semestre=2026-II&estado=activa"
          }
        },
        {
          "name": "Listar Tutores",
          "request": {
            "method": "GET",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Authorization", "value": "Bearer {{token}}" }
            ],
            "url": "{{base_url}}/tutores?tipo_especialista=academico&disponible=true"
          }
        },
        {
          "name": "Reasignar Tutor Manualmente",
          "request": {
            "method": "POST",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Authorization", "value": "Bearer {{token}}" },
              { "key": "Content-Type", "value": "application/json" }
            ],
            "url": "{{base_url}}/asignaciones/1/reasignar",
            "body": {
              "mode": "raw",
              "raw": "{\n  \"nuevo_tutor_id\": 3,\n  \"motivo_reasignacion\": \"Balanceo manual por solicitud del estudiante\"\n}"
            }
          }
        }
      ]
    },
    {
      "name": "04. RF03 - Gestión de Citas",
      "item": [
        {
          "name": "Listar Citas",
          "request": {
            "method": "GET",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Authorization", "value": "Bearer {{token}}" }
            ],
            "url": "{{base_url}}/citas"
          }
        },
        {
          "name": "Listar Tutores Disponibles",
          "request": {
            "method": "GET",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Authorization", "value": "Bearer {{token}}" }
            ],
            "url": "{{base_url}}/tutores?disponible=true"
          }
        },
        {
          "name": "Consultar Disponibilidad del Tutor",
          "request": {
            "method": "GET",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Authorization", "value": "Bearer {{token}}" }
            ],
            "url": "{{base_url}}/citas/disponibilidad?tutor_id=2&fecha=2026-12-10"
          }
        },
        {
          "name": "Agendar Cita Válida (Bienestar envía estudiante_id)",
          "request": {
            "method": "POST",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Authorization", "value": "Bearer {{token}}" },
              { "key": "Content-Type", "value": "application/json" }
            ],
            "url": "{{base_url}}/citas",
            "body": {
              "mode": "raw",
              "raw": "{\n  \"estudiante_id\": 5,\n  \"tutor_id\": 2,\n  \"tipo_cita\": \"psicologica\",\n  \"fecha\": \"2026-12-10\",\n  \"hora_inicio\": \"16:00\",\n  \"hora_fin\": \"17:00\",\n  \"motivo_consulta\": \"Estrés por exámenes parciales\"\n}"
            }
          }
        },
        {
          "name": "Reprogramar Cita",
          "request": {
            "method": "PATCH",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Authorization", "value": "Bearer {{token}}" },
              { "key": "Content-Type", "value": "application/json" }
            ],
            "url": "{{base_url}}/citas/{{cita_id}}/reprogramar",
            "body": {
              "mode": "raw",
              "raw": "{\n  \"fecha\": \"2026-12-11\",\n  \"hora_inicio\": \"14:00\",\n  \"hora_fin\": \"15:00\"\n}"
            }
          }
        },
        {
          "name": "Cancelar Cita (Borrado Lógico)",
          "request": {
            "method": "PATCH",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Authorization", "value": "Bearer {{token}}" },
              { "key": "Content-Type", "value": "application/json" }
            ],
            "url": "{{base_url}}/citas/{{cita_id}}/cancelar",
            "body": {
              "mode": "raw",
              "raw": "{\n  \"motivo_cancelacion\": \"Cruce con práctica calificada\"\n}"
            }
          }
        }
      ]
    },
    {
      "name": "05. RF04 - Panel y Seguimiento del Tutor",
      "item": [
        {
          "name": "Listar Estudiantes Asignados al Tutor",
          "request": {
            "method": "GET",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Authorization", "value": "Bearer {{token}}" }
            ],
            "url": "{{base_url}}/tutor/estudiantes?nivel_riesgo=alto"
          }
        },
        {
          "name": "Registrar Sesión de Tutoría",
          "request": {
            "method": "POST",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Authorization", "value": "Bearer {{token}}" },
              { "key": "Content-Type", "value": "application/json" }
            ],
            "url": "{{base_url}}/tutor/sesiones",
            "body": {
              "mode": "raw",
              "raw": "{\n  \"estudiante_id\": 5,\n  \"cita_id\": null,\n  \"fecha_sesion\": \"2026-12-01\",\n  \"observaciones\": \"Presenta dificultades en Cálculo II.\",\n  \"compromisos\": \"Asistir a reforzamiento martes y jueves.\"\n}"
            }
          }
        },
        {
          "name": "Consultar Historial de Sesiones",
          "request": {
            "method": "GET",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Authorization", "value": "Bearer {{token}}" }
            ],
            "url": "{{base_url}}/tutor/sesiones?estudiante_id=5"
          }
        }
      ]
    },
    {
      "name": "06. RF05 y RF06 - Simulador y Reportes",
      "item": [
        {
          "name": "Simular Escenario Académico (Público, sin guardar)",
          "request": {
            "method": "POST",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Content-Type", "value": "application/json" }
            ],
            "url": "{{base_url}}/simulador/calcular",
            "body": {
              "mode": "raw",
              "raw": "{\n  \"nombre_curso\": \"Ingeniería de Software\",\n  \"guardar_escenario\": false,\n  \"unidades\": [\n    { \"nombre\": \"Unidad 1\", \"peso\": 0.30, \"nota\": 9.5 },\n    { \"nombre\": \"Unidad 2\", \"peso\": 0.35, \"nota\": 11.0 },\n    { \"nombre\": \"Unidad 3\", \"peso\": 0.35, \"nota\": null }\n  ]\n}"
            }
          }
        },
        {
          "name": "Simular Escenario Académico (Estudiante autenticado, guardar)",
          "request": {
            "method": "POST",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Authorization", "value": "Bearer {{token}}" },
              { "key": "Content-Type", "value": "application/json" }
            ],
            "url": "{{base_url}}/simulador/calcular",
            "body": {
              "mode": "raw",
              "raw": "{\n  \"nombre_curso\": \"Ingeniería de Software\",\n  \"guardar_escenario\": true,\n  \"unidades\": [\n    { \"nombre\": \"Unidad 1\", \"peso\": 0.30, \"nota\": 9.5 },\n    { \"nombre\": \"Unidad 2\", \"peso\": 0.35, \"nota\": 11.0 },\n    { \"nombre\": \"Unidad 3\", \"peso\": 0.35, \"nota\": null }\n  ]\n}"
            }
          }
        },
        {
          "name": "Historial Simulador (Estudiante autenticado)",
          "request": {
            "method": "GET",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Authorization", "value": "Bearer {{token}}" }
            ],
            "url": "{{base_url}}/simulador/historial"
          }
        },
        {
          "name": "Resumen Estudiante",
          "request": {
            "method": "GET",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Authorization", "value": "Bearer {{token}}" }
            ],
            "url": "{{base_url}}/estudiante/resumen"
          }
        },
        {
          "name": "Reporte Institucional de Riesgo (Autoridad / Bienestar)",
          "request": {
            "method": "GET",
            "header": [
              { "key": "Accept", "value": "application/json" },
              { "key": "Authorization", "value": "Bearer {{token}}" }
            ],
            "url": "{{base_url}}/reportes/riesgo?semestre=2026-II"
          }
        }
      ]
    }
  ]
}
```