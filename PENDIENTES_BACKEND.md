# Pendientes de backend

## Tarea acordada: hacer antes del Incremento 1

Estado: **anotada, sin implementar**.

- [ ] Corregir el filtro `nivel_riesgo` en `TutorController::estudiantes` (compara texto con un objeto usando `===` y devuelve la lista vacía).
- [ ] Devolver `tipo_especialista` en `GET /auth/me` y `POST /auth/verificar-otp` (`AuthController`).
- [ ] No enviar `motivo_consulta` de citas psicológicas al rol Bienestar (`CitaController::index`).
- [ ] Marcar la cita como `completada` al registrar una sesión con `cita_id` (`TutorController::registrarSesion`).
- [ ] Validar cupo y tipo de tutor al reasignar (`TutorController::reasignar`).
- [ ] No permitir reprogramar citas canceladas (`CitaController::reprogramar`).
- [ ] Considerar todos los horarios del día en la disponibilidad (`CitaController::disponibilidad` y `assertDisponibilidad`).
- [ ] Informar la cuenta pendiente en el login (`AuthController::login`). Hoy una cuenta sin activar no tiene contraseña, falla la comprobación de credenciales y nunca llega a "Cuenta pendiente de activación". Al corregirlo, volver a mostrar "Reenviar activación" solo en ese caso (`resources/views/auth/login.blade.php` y `resources/js/pages/auth-login.js`); hoy se muestra siempre.

## Otros hallazgos, todavía sin decidir

- Una cuenta con `estado_cuenta=inactiva` y `activo=true` puede iniciar sesión.
- `POST /simulador/calcular` falla si una unidad omite la clave `nota` (por lectura del código; el frontend siempre la envía).
- Guardar una simulación con `nota_minima_restante` de 100 o más excede la columna `decimal(4,2)` (por lectura del código; afecta al Incremento 2).
- `PUT /admin/configuraciones` no impide que el umbral crítico supere al de riesgo (hoy solo lo valida la interfaz).
- La carga masiva no marca `fallida`: si se interrumpe, queda en `procesando`.
