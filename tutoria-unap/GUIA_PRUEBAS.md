# Guía de pruebas — Sistema de Tutoría y Alerta de Riesgo Académico (UNAP)

Para el equipo: cómo instalar el proyecto en Windows, cómo probarlo por rol y cómo reportar fallos. No necesitas conocer el código.

**Qué hace el sistema:** Bienestar sube un CSV con notas y asistencia; el sistema detecta a los estudiantes en riesgo, les crea una cuenta y les asigna un tutor. Luego hay citas, sesiones de tutoría, un simulador de promedio y reportes.

**Reglas del prototipo:** usa solo datos ficticios. No subas CSV reales ni uses correos reales.

---

## 1. Instalación en Windows desde cero

### 1.1 Programas

| Programa | Versión | Dónde conseguirlo |
|---|---|---|
| Git | cualquiera reciente | https://git-scm.com/download/win |
| Laravel Herd (trae PHP y Composer) | PHP 8.2 o superior | https://herd.laravel.com/windows |
| Node.js (trae npm) | 20.19+ o 22.12+ | https://nodejs.org |
| PostgreSQL (incluye pgAdmin) | versión estable actual | https://www.postgresql.org/download/windows/ |
| Mailpit | `mailpit-windows-amd64.zip` | https://github.com/axllent/mailpit/releases |

- Al instalar PostgreSQL deja el usuario `postgres` y el puerto `5432`, y **anota la contraseña** que elijas.
- Mailpit no se instala: descomprime el ZIP en una carpeta, por ejemplo `C:\mailpit\`.

### 1.2 Comprobar PHP

Abre una terminal PowerShell **nueva**:

```powershell
php -v
composer --version
node --version
php -m | findstr /i "pgsql sqlite"
```

Debe salir PHP 8.2 o superior, y en la última orden `pdo_pgsql` y `pdo_sqlite` (las pruebas automáticas usan SQLite).

> **Si `php -v` muestra una versión antigua** (típico si tienes XAMPP), usa el PHP de Herd con su ruta completa. El número de carpeta depende de la versión instalada:
>
> ```powershell
> & "$env:USERPROFILE\.config\herd\bin\php84\php.exe" -v
> ```
>
> Reemplaza `php` por esa ruta en todas las órdenes de esta guía, o sube Herd por encima de XAMPP en la variable de entorno `Path`.

### 1.3 Crear la base de datos

En **pgAdmin**: clic derecho en *Databases* → *Create* → *Database* → nombre `tutoria_unap`.

### 1.4 Preparar el proyecto

Clona el repositorio (pide la dirección al equipo) o copia la carpeta, entra en ella y ejecuta:

```powershell
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
```

> `Copy-Item` reemplaza un `.env` existente. Si ya tienes uno configurado, no lo ejecutes.

Abre `.env` y escribe tu contraseña de PostgreSQL:

```env
DB_PASSWORD=la_contraseña_que_elegiste
```

El resto ya viene listo para Mailpit. El archivo `.env` es personal: **no lo subas al repositorio**.

### 1.5 Crear las tablas y los usuarios de prueba

```powershell
php artisan migrate:fresh --seed
```

> `migrate:fresh` **borra todos los datos** de la base y la vuelve a crear. Úsalo también cuando quieras repetir el guion desde cero.

### 1.6 Levantar las 3 terminales

Deja las tres abiertas mientras pruebas.

| Terminal | Carpeta | Orden | Para qué |
|---|---|---|---|
| 1 | proyecto | `php artisan serve` | La aplicación y la API |
| 2 | proyecto | `npm run dev` | Estilos y JavaScript |
| 3 | la de Mailpit | `.\mailpit.exe` | Recibe los correos de prueba |

- Aplicación: **http://127.0.0.1:8000**
- Bandeja de correo: **http://127.0.0.1:8025**

La dirección `http://localhost:5173` que muestra la terminal 2 **no** es la aplicación.

### 1.7 Solución a "Failed to listen"

Si `php artisan serve` muestra `Failed to listen on 127.0.0.1:8000`, usa en la terminal 1:

```powershell
php -S 127.0.0.1:8000 -t public
```

Si tampoco arranca, otro programa ocupa el puerto:

```powershell
netstat -ano | findstr :8000
```

El último número es el identificador del proceso (búscalo en el Administrador de tareas, pestaña *Detalles*). Ciérralo, o usa otro puerto y cambia también `APP_URL` en `.env`, porque los enlaces de activación salen de ahí.

### 1.8 Otros problemas frecuentes

| Síntoma | Causa y solución |
|---|---|
| `could not find driver` | El PHP en uso no tiene `pdo_pgsql`. Repasa 1.2. |
| `password authentication failed` o `connection refused` | Revisa `DB_PASSWORD`, que PostgreSQL esté encendido y que exista la base `tutoria_unap`. |
| Error del servidor al iniciar sesión o al cargar un CSV | Mailpit (terminal 3) no está abierto. |
| No llega ningún correo | En `.env` deben estar `MAIL_MAILER=smtp`, `MAIL_PORT=1025` y `QUEUE_CONNECTION=sync`. Reinicia la terminal 1. |
| El enlace del correo no abre | `APP_URL` debe ser `http://127.0.0.1:8000`. |
| Página sin estilos o botones que no responden | La terminal 2 no está corriendo. Si la cerraste de golpe, borra el archivo `public\hot` y vuelve a ejecutar `npm run dev` (o `npm run build`). |
| Cambié `.env` y no hace efecto | `php artisan optimize:clear` y reinicia la terminal 1. |

### 1.9 Pruebas automáticas (opcional)

```powershell
php artisan test
npm run build
```

Ambas deben terminar sin errores. Las pruebas usan una base temporal: no tocan tus datos.

---

## 2. Usuarios de prueba y código OTP

### 2.1 Usuarios que crea el seeder

Contraseña de todos: **`Unap2026*`** (solo para pruebas locales).

| Rol | Correo | Nombre | Observación |
|---|---|---|---|
| Bienestar | `bienestar@unap.edu.pe` | Bienestar Admin | Administra el sistema |
| Tutor académico | `tutor@unap.edu.pe` | Carlos Perez | Escuela de Ingeniería de Sistemas, con horarios |
| Psicólogo | `psicologo@unap.edu.pe` | Maria Gomez | Con horarios |
| Estudiante | `202089@unap.edu.pe` | David Mamani | No tiene riesgo ni tutor hasta que se cargue un CSV con su fila |
| Autoridad | `autoridad@unap.edu.pe` | Autoridad Facultad | Solo ve reportes |

El seeder crea una sola escuela: **Ingeniería de Sistemas** (código `SIS`).

El tutor y el psicólogo atienden de **lunes a sábado, de 08:00 a 13:00 y de 14:00 a 20:00**. Si tu base se creó antes de que el seeder tuviera horarios, ejecuta `php artisan migrate:fresh --seed` (borra los datos) o `php artisan db:seed` (los conserva y restablece los usuarios de prueba).

### 2.2 Iniciar sesión (con OTP)

1. En http://127.0.0.1:8000/login escribe correo y contraseña → **Continuar**.
2. Abre Mailpit (http://127.0.0.1:8025) y busca el correo **"Código OTP - Tutoría UNAP"** más reciente.
3. Copia el código de 6 dígitos, pégalo y pulsa **Verificar**.

- El código vence en **10 minutos** y admite **5 intentos** fallidos.
- **Reenviar código** manda uno nuevo; usa siempre el último.

### 2.3 Probar varios roles a la vez

- La sesión vive en cada pestaña. Para otro rol abre una pestaña **nueva y vacía** (o una ventana privada). No uses "Duplicar pestaña".
- Si inicias sesión con el mismo usuario en otro sitio, la sesión anterior se cierra.
- Cerrar la pestaña cierra la sesión.

---

## 3. Cómo se crean las cuentas (no hay registro)

El sistema **no tiene registro público** ni selector de rol. Nadie se crea su propia cuenta.

| Cuenta | Quién la crea |
|---|---|
| Bienestar y Autoridad | Solo el seeder |
| Tutor académico y psicólogo | Bienestar, desde **Tutores** |
| Estudiante | Automáticamente, al cargar un CSV, **solo si su riesgo es medio o alto** |

### 3.1 Crear un tutor o psicólogo

1. Entra como Bienestar → menú **Tutores**.
2. Completa nombres, apellidos y correo terminado en `@unap.edu.pe`.
3. Elige el tipo: *Tutor académico* (la escuela es obligatoria) o *Psicólogo* (escuela opcional).
4. Indica la capacidad máxima de estudiantes.
5. Agrega los **horarios de atención** (lunes a sábado). Sin horarios no se le pueden agendar citas, y hoy no hay pantalla para añadirlos después.
6. **Crear tutor**. La cuenta queda "Pendiente de activación".

### 3.2 Crear estudiantes

1. Bienestar → **Cargas de riesgo**.
2. Indica el semestre (por ejemplo `2026-II`) y sube el CSV (ver sección 5).
3. Las filas en riesgo medio o alto crean una cuenta (si el correo no existía) y reciben un tutor académico de su escuela con cupo.
4. Las filas en riesgo bajo solo se cuentan para los reportes.

### 3.3 Activar la cuenta

1. En Mailpit abre el correo **"Activa tu cuenta - Tutoría UNAP"** dirigido a esa persona.
2. Pulsa **Activar cuenta**.
3. Escribe una contraseña de 8 caracteres o más, dos veces.
4. Ya puede iniciar sesión (con OTP).

El enlace vence en **24 horas**. Para pedir otro: botón **Reenviar activación** en la lista de Tutores, en la página `/activar-cuenta`, o en el login cuando avisa "Cuenta pendiente de activación".

---

## 4. Guion de pruebas

Sigue el orden: cada bloque usa datos del anterior. Empieza con `php artisan migrate:fresh --seed`; las cifras esperadas suponen esa base limpia.

> **Fechas y horas:** los horarios van de lunes a sábado (08:00–13:00 y 14:00–20:00) y no se puede agendar en una hora que ya pasó. Haz las pruebas de citas y sesiones un día entre lunes y sábado, antes de las 19:00.

### 4.1 Visitante (sin iniciar sesión)

| ID | Pasos | Resultado esperado |
|---|---|---|
| V1 | Abrir `/` | Portada con "Usar el simulador" e "Iniciar sesión". No existe ningún botón de registro. |
| V2 | `/simulador`: escribir un curso; pesos 0.30, 0.35, 0.35; notas 9.5, 11 y vacía → **Calcular** | Estado "En riesgo". Puntaje acumulado 6.7, peso pendiente 0.35, "Necesitas un promedio mínimo de 12.29 en las unidades pendientes." |
| V3 | Mirar los botones del simulador | Solo "Calcular". No se puede guardar ni hay historial. |

| ID | Caso negativo | Resultado esperado |
|---|---|---|
| V4 | Cambiar un peso para que no sumen 1.00 → Calcular | "La suma de pesos debe ser 1.00." |
| V5 | Poner una nota de 25 | "La nota debe estar entre 0 y 20." |
| V6 | Escribir `/bienestar/dashboard` en la dirección | Redirige a `/login`. |
| V7 | Login con contraseña incorrecta | "Credenciales inválidas." |
| V8 | Login correcto y código OTP equivocado | "OTP inválido." Al sexto intento vuelve al inicio: "Máximo de intentos OTP excedido…" |

### 4.2 Bienestar

Inicia sesión con `bienestar@unap.edu.pe`.

| ID | Pasos | Resultado esperado |
|---|---|---|
| B1 | **Cargas de riesgo**: leer el aviso | Dice que cada carga reemplaza la anterior de esa escuela y semestre. |
| B2 | Semestre `2026-II`, subir `ejemplos/carga_demo.csv` | Filas 8, válidas 5, rechazadas 3, alto 2, medio 1, bajo 2, cuentas creadas 3, asignaciones 3. Rechazados: 900006, 900007 y 900008. |
| B3 | Mismo semestre, *Pegar texto*: el contenido del CSV más la fila de David (sección 5.3) | Filas 9, válidas 6, rechazadas 3, alto 3, medio 1, bajo 2, cuentas creadas 0, asignaciones 1. |
| B4 | **Asignaciones** | 900002, 900003, 900004 y 202089 con Carlos Perez. |
| B5 | **Tutores**: crear *Tomás Prueba*, `tutor.prueba@unap.edu.pe`, tutor académico, Ingeniería de Sistemas, un horario por cada día de lunes a sábado (por ejemplo 08:00–13:00) | "Tutor creado; activación enviada." Aparece como pendiente, con sus horarios, y llega el correo. |
| B6 | Crear *Paula Prueba*, `psico.prueba@unap.edu.pe`, psicólogo, con horarios | Igual que B5. |
| B7 | Activar ambas cuentas (sección 3.3) | Quedan "Activa" en la lista. |
| B8 | **Asignaciones** → Reasignar 900003 a Tomás Prueba, con motivo → confirmar | "Reasignación completada." La tabla muestra el nuevo tutor. |
| B9 | **Reportes**, semestre `2026-II` | Total evaluados 6, en riesgo 4, 66.7 %, cobertura 100 %. Gráficos y tablas suman lo mismo (la carga B3 reemplazó a la B2, no se sumó). |
| B10 | Reportes, semestre "Todos" | Las etiquetas cambian a "Evaluaciones" y "Evaluaciones en riesgo". |
| B11 | Elegir un semestre sin datos (`2025-I`) y volver a `2026-II` varias veces | "Sin datos" y luego los gráficos, sin duplicarse. |
| B12 | **Citas** → Nueva cita para 900002 con Carlos Perez, otro día de lunes a sábado | "Cita creada." Luego prueba **Reprogramar** (estado "Reprogramada") y **Cancelar** con motivo (estado "Cancelada"). |
| B13 | **Configuración**: cambiar un umbral y confirmar; después **devolverlo** a 11 / 8 / 85 / 70 | Se guarda. Solo afecta a cargas posteriores. |

| ID | Caso negativo | Resultado esperado |
|---|---|---|
| B14 | Crear tutor con correo `alguien@gmail.com` | "El correo debe ser @unap.edu.pe." |
| B15 | Crear tutor académico sin escuela | "El tutor académico requiere escuela." |
| B16 | Dos horarios cruzados el mismo día, o fin anterior al inicio | Error junto al horario. |
| B17 | Crear tutor con `tutor@unap.edu.pe` | Avisa que el correo ya está registrado. |
| B18 | Carga sin semestre, o con un archivo que no sea `.csv` | "Indica el semestre." / "El archivo debe tener extensión .csv." |
| B19 | Reasignar sin motivo | "Escribe el motivo." |
| B20 | Umbral crítico mayor que el de riesgo | "El umbral crítico no puede ser mayor que el umbral de riesgo." |
| B21 | Agendar con Carlos Perez de 13:00 a 14:00 (entre turnos) | "El rango debe quedar dentro de un bloque de atención." |
| B22 | Revisar todas las pantallas de Bienestar | **Nunca** se ven observaciones de sesiones ni motivos de citas psicológicas (aparece "Reservado"; se comprueba tras E3). |

### 4.3 Estudiante

Inicia sesión con `202089@unap.edu.pe` (después de B3).

| ID | Pasos | Resultado esperado |
|---|---|---|
| E1 | **Inicio** | Riesgo alto, promedio 7.5, asistencia 65 %, motivos de nota y asistencia, tutor Carlos Perez. |
| E2 | **Mis citas** → Nueva cita con Carlos Perez, **hoy**, un tramo libre de 30 min | Muestra horario, ocupado y libre. "Cita creada." |
| E3 | Nueva cita con Maria Gomez, hoy, **otra hora**, con motivo | "Cita creada." Tipo "Psicológica". |
| E4 | Reprogramar y cancelar una cita **adicional** (conserva las de E2 y E3) | Estados "Reprogramada" y "Cancelada"; la cancelada sigue en la lista. |
| E5 | **Inicio** | Las citas aparecen en "Próximas citas" (máximo 3). |
| E6 | **Simulador**: datos de V2 → **Calcular y guardar** | "Escenario guardado." Aparece en "Escenarios guardados". |
| E7 | Pesos 0.60, 0.35, 0.05; notas 0, 0 y vacía → Calcular y guardar | "Desaprobado", se guarda sin error y la nota mínima aparece como "—". |

| ID | Caso negativo | Resultado esperado |
|---|---|---|
| E8 | Cita antes de las 08:00 o entre las 13:00 y las 14:00 | "El rango debe quedar dentro de un bloque de atención." |
| E9 | Cita hoy en una hora pasada | "Esa hora ya pasó." |
| E10 | Cita en domingo | "El tutor no atiende ese día." |
| E11 | Cita con Maria Gomez a la misma hora que la de Carlos Perez | "El estudiante ya tiene otra cita en ese horario." |
| E12 | Cancelar sin motivo | "Escribe el motivo." |
| E13 | Escribir `/bienestar/cargas` en la dirección | Redirige a su propio inicio. |
| E14 | Iniciar sesión con `900002@unap.edu.pe` sin activarlo | "Cuenta pendiente de activación." y la opción "Reenviar activación". |

### 4.4 Tutor académico

Inicia sesión con `tutor@unap.edu.pe` (después de B8, E2 y E3).

| ID | Pasos | Resultado esperado |
|---|---|---|
| T1 | **Inicio** | 3 estudiantes, 2 en riesgo alto, 1 en medio, 0 sesiones del mes. |
| T2 | Filtrar por riesgo y buscar por código | La tabla se filtra; las tarjetas no cambian. |
| T3 | **Mi agenda** → en la cita de hoy con David, **Registrar sesión** | Abre el asistente con estudiante, cita y fecha ya elegidos. |
| T4 | Completar los 3 pasos y **Confirmar y registrar** | "Sesión registrada." Aparece en el historial; en Mi agenda la cita queda "Completada". |
| T5 | Registrar otra sesión **sin cita** | Se registra. Inicio muestra 2 sesiones del mes. |
| T6 | **Mis estudiantes** → Ver detalle de David | Datos e historial; los filtros por fecha y texto funcionan. |

| ID | Caso negativo | Resultado esperado |
|---|---|---|
| T7 | Pulsar Siguiente sin elegir estudiante | "Elige el estudiante." |
| T8 | Paso 2 sin observaciones, o con fecha futura | "Escribe las observaciones." / "La fecha no puede ser posterior a hoy." |
| T9 | Abrir `/tutor/estudiantes/99999` | "Estudiante no encontrado". |
| T10 | Revisar la agenda | No aparecen la cita psicológica ni sus sesiones. |
| T11 | Entrar como `tutor.prueba@unap.edu.pe` (creado en B5) | Ve solo a 900003; no ve las sesiones registradas por Carlos. |

### 4.5 Psicólogo

Inicia sesión con `psicologo@unap.edu.pe` (después de E3).

| ID | Pasos | Resultado esperado |
|---|---|---|
| P1 | **Inicio** | "Panel de psicología" con 1 estudiante (David), por su cita psicológica. |
| P2 | **Mi agenda** | Solo sus citas, con el motivo. |
| P3 | Registrar sesión desde la cita de hoy | Distintivo "Confidencial"; la sesión queda como "Psicológica" y la cita "Completada". |
| P4 | Ver el historial | Solo sus sesiones psicológicas; ninguna académica. |

| ID | Caso negativo | Resultado esperado |
|---|---|---|
| P5 | Entrar como `psico.prueba@unap.edu.pe` (creada en B6) | No tiene estudiantes ni ve las sesiones de Maria. |
| P6 | Volver como Carlos Perez y como Bienestar | Ninguno ve el texto de la sesión psicológica. |

### 4.6 Autoridad

Inicia sesión con `autoridad@unap.edu.pe` (después de T4 y P3).

| ID | Pasos | Resultado esperado |
|---|---|---|
| A1 | **Inicio**, semestre `2026-II` | Total evaluados 6, en riesgo 4, 66.7 %, citas atendidas 2, cobertura 100 %. |
| A2 | Pasar el cursor por los gráficos y compararlos con las tablas | Las cifras coinciden. |
| A3 | Cambiar de semestre varias veces | Se actualizan sin duplicarse. |

| ID | Caso negativo | Resultado esperado |
|---|---|---|
| A4 | Revisar toda la pantalla | Solo totales: ningún nombre, código ni dato clínico. |
| A5 | Escribir `/bienestar/tutores` o `/tutor/sesiones` | Redirige a su propio inicio. |

### 4.7 Pruebas generales

| ID | Pasos | Resultado esperado |
|---|---|---|
| G1 | **Cerrar sesión** y pulsar "atrás" en el navegador | Pide iniciar sesión de nuevo. |
| G2 | Abrir un enlace de activación ya usado y enviar el formulario | "Token de activación inválido o expirado." |
| G3 | Activar con contraseña corta o confirmación distinta | Mensaje junto al campo. |
| G4 | Reducir la ventana al ancho de un celular (F12 → vista móvil, 360 px) | El menú se abre con ☰; las tablas se desplazan dentro de su recuadro. |
| G5 | Revisar la consola del navegador (F12) mientras pruebas | Sin errores en rojo. Los rechazos esperados de la API (401, 403, 422, 429) sí aparecen como peticiones fallidas. |

---

## 5. Archivo CSV de cargas

### 5.1 Formato

Primera línea con estos encabezados, separados por **comas**:

```text
codigo_estudiante,nombres,apellidos,email,escuela_codigo,promedio_nota,porcentaje_asistencia
```

| Columna | Regla |
|---|---|
| `codigo_estudiante` | Exactamente 6 dígitos |
| `nombres`, `apellidos` | Obligatorios |
| `email` | Termina en `@unap.edu.pe` |
| `escuela_codigo` | Código existente (en la base de prueba, solo `SIS`) |
| `promedio_nota` | De 0 a 20, con **punto** decimal |
| `porcentaje_asistencia` | De 0 a 100 |

- Ningún texto puede empezar con `=`, `+`, `-` o `@`.
- Máximo 2 MB, extensión `.csv`, codificación **UTF-8**.
- Excel en español suele guardar con punto y coma: usa el Bloc de notas, o revisa que el separador sea la coma.

**Importante:** cada CSV debe traer la **lista completa** de las escuelas que incluye. Cada carga reemplaza en los reportes a la anterior de esa escuela y semestre.

### 5.2 Cómo se clasifica el riesgo (umbrales iniciales)

| Nivel | Condición | ¿Crea cuenta? |
|---|---|---|
| Alto | nota menor que 8 **o** asistencia menor que 70 | Sí |
| Medio | nota menor que 11 **o** asistencia menor que 85 | Sí |
| Bajo | el resto | No |

### 5.3 `ejemplos/carga_demo.csv`

Se sube tal cual en **Cargas de riesgo** → *Archivo CSV*.

| Código | Nota / asistencia | Resultado esperado |
|---|---|---|
| 900001 | 14.5 / 95 | Bajo |
| 900002 | 10.5 / 90 | Medio |
| 900003 | 7.0 / 92 | Alto |
| 900004 | 13.0 / 65 | Alto (por asistencia) |
| 900005 | 12.0 / 90 | Bajo |
| 900006 | 25.0 / 100 | Rechazado: "Nota fuera de rango (0-20)." |
| 900007 | escuela `XXX` | Rechazado: "Escuela no encontrada." |
| 900008 | correo `@correo.test` | Rechazado: "Email debe ser @unap.edu.pe." |

Para la prueba **B3**, abre el archivo con el Bloc de notas, copia todo, pégalo en *Pegar texto* y añade al final:

```text
202089,David,Mamani,202089@unap.edu.pe,SIS,7.5,65
```

No modifiques el archivo del repositorio: haz una copia si quieres tus propios casos.

### 5.4 Otros mensajes de rechazo

| Mensaje | Motivo |
|---|---|
| "Falta campo …" | Una columna vacía o ausente |
| "codigo_estudiante debe tener 6 dígitos." | Código mal formado |
| "Asistencia fuera de rango (0-100)." | Asistencia inválida |
| "Valor potencialmente inseguro en CSV." | Un texto empieza con `=`, `+`, `-` o `@` |
| "El código o el correo ya pertenece a otro registro." | Choca con una cuenta existente |

Una carga con estado **Fallida** indica un error general (por ejemplo, el correo caído). Corrige la causa y vuelve a subir el archivo completo.

---

## 6. Reporte de fallos

### 6.1 Antes de reportar

Estas limitaciones **ya se conocen** (detalle en `PENDIENTES_BACKEND.md`):

- Dos filas idénticas en un mismo CSV se cuentan dos veces.
- Los alumnos rechazados en una carga quedan fuera del reporte hasta volver a subir la escuela completa.
- No se pueden añadir horarios a un tutor ya creado.
- Bienestar solo puede agendar a estudiantes con tutor asignado.
- Un escenario guardado del simulador no se puede volver a abrir.

### 6.2 Tabla

Un fallo por fila. Guarda las capturas con el número del fallo (`fallo-01.png`) y no incluyas datos reales.

| N° | Rol | Pasos | Esperado | Obtenido | Captura |
|----|-----|-------|----------|----------|---------|
| *Ejemplo* | Estudiante | Mis citas → Nueva cita → domingo → Agendar (E10) | "El tutor no atiende ese día." | La cita se crea | fallo-00.png |
| 1 | | | | | |
| 2 | | | | | |
| 3 | | | | | |
| 4 | | | | | |
| 5 | | | | | |
| 6 | | | | | |
| 7 | | | | | |
| 8 | | | | | |
| 9 | | | | | |
| 10 | | | | | |

Añade en cada reporte el **ID de la prueba** si corresponde, el navegador, la fecha y la hora. Si hubo "error del servidor", adjunta las últimas líneas de `storage\logs\laravel.log`, revisando antes que no incluyan contraseñas, códigos ni enlaces de activación.
