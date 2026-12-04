# Pendientes de backend

## Tarea acordada: hacer antes del Incremento 1

Estado: **implementada**, con pruebas en `tests/Feature`.

- [x] Corregir el filtro `nivel_riesgo` en `TutorController::estudiantes` (compara texto con un objeto usando `===` y devuelve la lista vacía).
- [x] Devolver `tipo_especialista` en `GET /auth/me` y `POST /auth/verificar-otp` (`AuthController`).
- [x] No enviar `motivo_consulta` de citas psicológicas al rol Bienestar (`CitaController::index`).
- [x] Marcar la cita como `completada` al registrar una sesión con `cita_id` (`TutorController::registrarSesion`).
- [x] Validar cupo y tipo de tutor al reasignar (`TutorController::reasignar`).
- [x] No permitir reprogramar citas canceladas (`CitaController::reprogramar`).
- [x] Considerar todos los horarios del día en la disponibilidad (`CitaController::disponibilidad` y `assertDisponibilidad`).
- [x] Informar la cuenta pendiente en el login (`AuthController::login`). Hoy una cuenta sin activar no tiene contraseña, falla la comprobación de credenciales y nunca llega a "Cuenta pendiente de activación". Al corregirlo, volver a mostrar "Reenviar activación" solo en ese caso (`resources/views/auth/login.blade.php` y `resources/js/pages/auth-login.js`); hoy se muestra siempre.

- [x] Impedir que una cuenta con `estado_cuenta=inactiva` y `activo=true` inicie sesión o verifique el OTP (`AuthController`).

- [x] No permitir cancelar citas completadas o ya canceladas (`CitaController::cancelar`).
- [x] Reasignar solo asignaciones activas (`TutorController::reasignar`).

## Incremento 1

- [x] `GET /api/escuelas` (solo Bienestar).
- [x] `GET /api/tutores` devuelve horarios; `estado_cuenta` solo a Bienestar.
- [x] `POST /admin/tutores` rechaza horarios invertidos o cruzados.
- [x] `POST /citas` exige tipo de cita acorde al tutor y tutor activo.
- [x] Un estudiante no puede tener citas cruzadas, ni con tutores distintos (crear y reprogramar).
- [x] Zona horaria `America/Lima`.
- [x] Correos y mensajes de validación en español (`lang/`).

## Incremento 2

- [x] Guardar una simulación con nota mínima fuera del rango de `decimal(4,2)` la almacena como `null` (`SimuladorController`).
- [x] `GET /simulador/historial` conserva los valores en 0.
- [x] `GET /reportes/riesgo` calcula KPIs y agregados desde la carga completada más reciente de cada semestre y escuela.
- [x] La carga masiva rechaza la fila que la base no admite y se marca `fallida` ante un error general.

## Otros hallazgos, todavía sin decidir

- Dos filas idénticas dentro de un mismo CSV se cuentan dos veces.
- Una carga completada con filas rechazadas reemplaza igualmente a la anterior: los rechazados quedan fuera del reporte hasta volver a subir la escuela completa.
- Cada nueva carga agrega evaluaciones; las anteriores se conservan como historial.
- `GET /tutor/sesiones` no devuelve la cita asociada.
- `GET /simulador/historial` no devuelve las unidades: no se puede reabrir un escenario.
- No existe `GET /estudiantes`: Bienestar solo puede agendar a estudiantes con asignación activa.
- Dos solicitudes simultáneas de estudiantes distintos podrían ocupar el mismo bloque de un tutor (el cruce del tutor no usa bloqueo).
- `PATCH /citas/{cita}/reprogramar` no comprueba que el tutor siga activo.

- `POST /simulador/calcular` falla si una unidad omite la clave `nota` (por lectura del código; el frontend siempre la envía).
- `PUT /admin/configuraciones` no impide que el umbral crítico supere al de riesgo (hoy solo lo valida la interfaz).
- Si el proceso de PHP se corta (tiempo máximo o caída del servidor), la carga queda en `procesando`; los reportes la ignoran.
- Los tokens ya emitidos siguen siendo válidos si la cuenta se inactiva después.
- `POST /auth/activar-cuenta` no comprueba que la cuenta siga pendiente.
