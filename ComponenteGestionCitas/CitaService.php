<?php
require_once __DIR__ . '/TutorService.php';
require_once __DIR__ . '/EstudianteService.php';
require_once __DIR__ . '/CitaRepository.php';
require_once __DIR__ . '/NotificacionService.php';

/**
 * Componente: Gestión de Citas
 * Responsabilidad: gestionar el ciclo de vida de las citas de acompañamiento
 * (académico o psicológico), validando la disponibilidad del tutor y
 * controlando el estado de las citas. Estados: Confirmada -> Reprogramada -> Atendida,
 * o Cancelada antes de ser atendida.
 *
 * Colabora (solo por métodos públicos) con:
 *  - Gestión de Tutores      (TutorService)
 *  - Gestión de Estudiantes  (EstudianteService)
 *  - Persistencia de Citas   (CitaRepository)
 *  - Notificaciones          (NotificacionService)
 */
class CitaService
{
    public const DURACION_MIN = 30;   // minutos
    public const DURACION_MAX = 90;   // minutos

    private TutorService $tutorService;
    private EstudianteService $estudianteService;
    private CitaRepository $repo;
    private NotificacionService $notificaciones;
    /** @var callable */
    private $reloj;

    /** $reloj (opcional) devuelve la fecha/hora actual; se inyecta en las pruebas. */
    public function __construct(
        TutorService $tutorService,
        EstudianteService $estudianteService,
        CitaRepository $repo,
        NotificacionService $notificaciones,
        ?callable $reloj = null
    ) {
        $this->tutorService = $tutorService;
        $this->estudianteService = $estudianteService;
        $this->repo = $repo;
        $this->notificaciones = $notificaciones;
        $this->reloj = $reloj ?? fn() => new DateTimeImmutable('now', new DateTimeZone('America/Lima'));
    }

    /** Recibe los datos, valida, procesa y devuelve el resultado. */
    public function agendarCita(int $estudianteId, array $datos): array
    {
        $errores = $this->validarEstudiante($estudianteId);
        if (empty($errores)) {
            $errores = $this->validarDatos($datos);
        }
        if (empty($errores)) {
            $errores = $this->verificarDisponibilidad(
                (int) $datos['tutor_id'], $datos['fecha'], $datos['hora_inicio'], $datos['hora_fin']
            );
        }
        if (empty($errores)) {
            $errores = $this->verificarCruceEstudiante(
                $estudianteId, $datos['fecha'], $datos['hora_inicio'], $datos['hora_fin']
            );
        }
        if (!empty($errores)) {
            return ['ok' => false, 'errores' => $errores];
        }

        $tutorId = (int) $datos['tutor_id'];
        $cita = [
            'id' => $this->repo->siguienteId(),
            'estudiante_id' => $estudianteId,
            'estudiante' => $this->estudianteService->obtenerNombre($estudianteId),
            'tutor_id' => $tutorId,
            'tutor' => $this->tutorService->obtenerNombre($tutorId),
            'tipo' => $datos['tipo'],
            'fecha' => $datos['fecha'],
            'hora_inicio' => $datos['hora_inicio'],
            'hora_fin' => $datos['hora_fin'],
            'estado' => 'Confirmada',
        ];
        $this->repo->guardar($cita);
        $this->notificar('Cita confirmada', $cita);

        return ['ok' => true, 'mensaje' => '¡Cita agendada y validada exitosamente!'];
    }

    /** Cancela (no borra): solo el dueño de la cita; queda "Cancelada" y libera el horario. */
    public function cancelarCita(int $estudianteId, int $id): array
    {
        $error = $this->verificarPropietario($estudianteId, $id);
        if ($error) {
            return ['ok' => false, 'errores' => [$error]];
        }
        $cita = $this->repo->buscar($id);
        if ($cita['estado'] === 'Cancelada') {
            return ['ok' => false, 'errores' => ['La cita ya está cancelada.']];
        }
        if ($cita['estado'] === 'Atendida') {
            return ['ok' => false, 'errores' => ['No se puede cancelar una cita ya atendida.']];
        }
        $cita['estado'] = 'Cancelada';
        $this->repo->guardar($cita);
        $this->notificar('Cita cancelada', $cita);

        return ['ok' => true, 'mensaje' => 'La cita ha sido cancelada correctamente.'];
    }

    /** Reprograma fecha y horas de una cita propia; el tutor y el tipo se mantienen. */
    public function reprogramarCita(int $estudianteId, int $id, array $datos): array
    {
        $error = $this->verificarPropietario($estudianteId, $id);
        if ($error) {
            return ['ok' => false, 'errores' => [$error]];
        }
        $cita = $this->repo->buscar($id);
        if ($cita['estado'] === 'Cancelada') {
            return ['ok' => false, 'errores' => ['No se puede reprogramar una cita cancelada.']];
        }
        if ($cita['estado'] === 'Atendida') {
            return ['ok' => false, 'errores' => ['No se puede reprogramar una cita ya atendida.']];
        }

        $datos['tutor_id'] = $cita['tutor_id'];
        $datos['tipo'] = $cita['tipo'];

        $errores = $this->validarDatos($datos);
        if (empty($errores)) {
            $errores = $this->verificarDisponibilidad(
                (int) $cita['tutor_id'], $datos['fecha'], $datos['hora_inicio'], $datos['hora_fin'], $id
            );
        }
        if (empty($errores)) {
            $errores = $this->verificarCruceEstudiante(
                $estudianteId, $datos['fecha'], $datos['hora_inicio'], $datos['hora_fin'], $id
            );
        }
        if (!empty($errores)) {
            return ['ok' => false, 'errores' => $errores];
        }

        $cita['fecha'] = $datos['fecha'];
        $cita['hora_inicio'] = $datos['hora_inicio'];
        $cita['hora_fin'] = $datos['hora_fin'];
        $cita['estado'] = 'Reprogramada';
        $this->repo->guardar($cita);
        $this->notificar('Cita reprogramada', $cita);

        return ['ok' => true, 'mensaje' => 'Cita reprogramada correctamente.'];
    }

    /** Motivo por el que el tutor no puede marcar la cita como atendida, o null si puede. */
    public function motivoNoAtendible(int $tutorId, int $id): ?string
    {
        $cita = $this->repo->buscar($id);
        if (!$cita) {
            return 'La cita no existe.';
        }
        if ($cita['tutor_id'] !== $tutorId) {
            return 'La cita pertenece a otro tutor.';
        }
        if ($cita['estado'] === 'Cancelada' || $cita['estado'] === 'Atendida') {
            return 'La cita ya está ' . strtolower($cita['estado']) . '.';
        }
        if (!$this->yaPaso($cita['fecha'], $cita['hora_inicio'])) {
            return 'La cita todavía no se ha realizado.';
        }
        return null;
    }

    /** Lo invoca Seguimiento de Tutorías (RF04) al registrar la sesión de una cita. */
    public function marcarAtendida(int $tutorId, int $id): array
    {
        $motivo = $this->motivoNoAtendible($tutorId, $id);
        if ($motivo !== null) {
            return ['ok' => false, 'errores' => [$motivo]];
        }
        $cita = $this->repo->buscar($id);
        $cita['estado'] = 'Atendida';
        $this->repo->guardar($cita);

        return ['ok' => true, 'mensaje' => 'Cita marcada como atendida.'];
    }

    /** Agenda de un tutor (la consume Seguimiento de Tutorías). */
    public function consultarCitasPorTutor(int $tutorId): array
    {
        return array_values(array_filter(
            $this->repo->todas(),
            fn($c) => ($c['tutor_id'] ?? null) === $tutorId
        ));
    }

    /** Todas las citas (uso administrativo / pruebas). */
    public function consultarCitas(): array
    {
        return $this->repo->todas();
    }

    /** Citas del perfil del estudiante (RF03: consultar desde su perfil). */
    public function consultarCitasPorEstudiante(int $estudianteId): array
    {
        return array_values(array_filter(
            $this->repo->todas(),
            fn($c) => ($c['estudiante_id'] ?? null) === $estudianteId
        ));
    }

    /** Devuelve la cita solo si pertenece al estudiante. */
    public function consultarCita(int $estudianteId, int $id): ?array
    {
        $c = $this->repo->buscar($id);
        return ($c && $c['estudiante_id'] === $estudianteId) ? $c : null;
    }

    /**
     * Horarios libres de un tutor en una fecha (RF03: "fechas y horarios disponibles").
     * Combina días y horario de atención (Gestión de Tutores) con las citas activas (propio)
     * y descarta las horas que ya pasaron. Devuelve ['inicio' => 'HH:MM', 'fin' => 'HH:MM'].
     */
    public function horariosDisponibles(int $tutorId, string $fecha, int $minutos = 60): array
    {
        $h = $this->tutorService->obtenerHorario($tutorId);
        if (!$h || !$this->fechaValida($fecha) || $fecha < $this->hoy()) {
            return [];
        }
        $libres = [];
        $t = $this->aMinutos($h['inicio']);
        $limite = $this->aMinutos($h['fin']);
        while ($t + $minutos <= $limite) {
            $ini = $this->deMinutos($t);
            $fin = $this->deMinutos($t + $minutos);
            if (
                !$this->yaPaso($fecha, $ini)
                && empty($this->verificarDisponibilidad($tutorId, $fecha, $ini, $fin))
            ) {
                $libres[] = ['inicio' => $ini, 'fin' => $fin];
            }
            $t += $minutos;
        }
        return $libres;
    }

    /**
     * Verifica disponibilidad. Devuelve lista de errores (vacía = disponible).
     * - Días y horario de atención: lo decide Gestión de Tutores.
     * - Cruce con otras citas activas: lo decide Gestión de Citas.
     */
    public function verificarDisponibilidad(int $tutorId, string $fecha, string $ini, string $fin, ?int $excluirId = null): array
    {
        $r = $this->tutorService->estaEnHorarioAtencion($tutorId, $fecha, $ini, $fin);
        if (!$r['disponible']) {
            return [$r['motivo']];
        }
        foreach ($this->repo->todas() as $c) {
            if ($c['id'] === $excluirId || $c['estado'] === 'Cancelada') {
                continue;
            }
            if (
                ($c['tutor_id'] ?? null) == $tutorId && $c['fecha'] === $fecha
                && $ini < $c['hora_fin'] && $fin > $c['hora_inicio']
            ) {
                return ["El tutor ya tiene una cita de {$c['hora_inicio']} a {$c['hora_fin']} ese día."];
            }
        }
        return [];
    }

    /** La cita debe existir y pertenecer al estudiante; devuelve el mensaje de error o null. */
    private function verificarPropietario(int $estudianteId, int $id): ?string
    {
        $cita = $this->repo->buscar($id);
        if (!$cita) {
            return 'La cita no existe.';
        }
        if ($cita['estudiante_id'] !== $estudianteId) {
            return 'No tiene permiso para modificar esta cita.';
        }
        return null;
    }

    /** Servicio de Gestión de Estudiantes: ¿puede el estudiante solicitar citas? */
    private function validarEstudiante(int $estudianteId): array
    {
        $r = $this->estudianteService->puedeSolicitarCita($estudianteId);
        return $r['habilitado'] ? [] : [$r['motivo']];
    }

    /** Un estudiante no puede tener dos citas activas que se crucen el mismo día. */
    private function verificarCruceEstudiante(int $estudianteId, string $fecha, string $ini, string $fin, ?int $excluirId = null): array
    {
        foreach ($this->repo->todas() as $c) {
            if ($c['id'] === $excluirId || $c['estado'] === 'Cancelada') {
                continue;
            }
            if (
                ($c['estudiante_id'] ?? null) == $estudianteId && $c['fecha'] === $fecha
                && $ini < $c['hora_fin'] && $fin > $c['hora_inicio']
            ) {
                return ["El estudiante ya tiene una cita de {$c['hora_inicio']} a {$c['hora_fin']} ese día."];
            }
        }
        return [];
    }

    /** Avisa por correo al estudiante y al tutor (Componente Notificaciones). */
    private function notificar(string $asunto, array $cita): void
    {
        $horario = "{$cita['fecha']} de {$cita['hora_inicio']} a {$cita['hora_fin']}.";
        $this->notificaciones->enviarCorreo(
            $this->estudianteService->obtenerCorreo((int) $cita['estudiante_id']),
            $asunto,
            "{$asunto}: {$cita['tutor']}, {$horario}"
        );
        $this->notificaciones->enviarCorreo(
            $this->tutorService->obtenerCorreo((int) $cita['tutor_id']),
            $asunto,
            "{$asunto}: {$cita['estudiante']}, {$horario}"
        );
    }

    /** Validaciones de formato y coherencia de los datos recibidos. */
    private function validarDatos(array $d): array
    {
        $errores = [];
        $tipo = $this->texto($d, 'tipo');
        $fecha = $this->texto($d, 'fecha');
        $ini = $this->texto($d, 'hora_inicio');
        $fin = $this->texto($d, 'hora_fin');
        $tutorId = (int) $this->texto($d, 'tutor_id');
        $tipoValido = in_array($tipo, TutorService::TIPOS, true);

        if (!$tipoValido) {
            $errores[] = 'Seleccione el tipo de acompañamiento (académico o psicológico).';
        }
        if ($tutorId === 0 || !$this->tutorService->existeTutor($tutorId)) {
            $errores[] = 'Seleccione un profesional válido.';
        } elseif ($tipoValido && $this->tutorService->obtenerTipo($tutorId) !== $tipo) {
            $errores[] = 'El profesional seleccionado no ofrece acompañamiento ' . ($tipo === 'Académico' ? 'académico' : 'psicológico') . '.';
        }

        $fechaOk = false;
        if ($fecha === '') {
            $errores[] = 'La fecha es obligatoria.';
        } elseif (!$this->fechaValida($fecha)) {
            $errores[] = 'La fecha no tiene un formato válido (AAAA-MM-DD).';
        } elseif ($fecha < $this->hoy()) {
            $errores[] = 'No se puede agendar una cita en una fecha pasada.';
        } else {
            $fechaOk = true;
        }

        if ($ini === '' || $fin === '') {
            $errores[] = 'Las horas de inicio y fin son obligatorias.';
        } elseif (!$this->horaValida($ini) || !$this->horaValida($fin)) {
            $errores[] = 'Las horas deben tener el formato HH:MM (24 horas).';
        } elseif ($ini >= $fin) {
            $errores[] = 'La hora de inicio debe ser anterior a la hora de fin.';
        } else {
            $duracion = $this->aMinutos($fin) - $this->aMinutos($ini);
            if ($duracion < self::DURACION_MIN || $duracion > self::DURACION_MAX) {
                $errores[] = 'La duración de la cita debe estar entre ' . self::DURACION_MIN . ' y ' . self::DURACION_MAX . ' minutos.';
            }
            if ($fechaOk && $this->yaPaso($fecha, $ini)) {
                $errores[] = 'La hora de inicio ya pasó; elija una hora posterior a la actual.';
            }
        }

        return $errores;
    }

    // ---------- utilidades de fecha y hora ----------

    private function texto(array $d, string $clave): string
    {
        return isset($d[$clave]) && is_scalar($d[$clave]) ? trim((string) $d[$clave]) : '';
    }

    private function ahora(): DateTimeImmutable
    {
        return ($this->reloj)();
    }

    private function hoy(): string
    {
        return $this->ahora()->format('Y-m-d');
    }

    /** ¿La fecha/hora de inicio ya quedó en el pasado respecto al reloj? */
    private function yaPaso(string $fecha, string $horaInicio): bool
    {
        $ahora = $this->ahora();
        $hoy = $ahora->format('Y-m-d');
        return $fecha < $hoy || ($fecha === $hoy && $horaInicio <= $ahora->format('H:i'));
    }

    private function fechaValida(string $f): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $f);
        return $d !== false && $d->format('Y-m-d') === $f;
    }

    private function horaValida(string $h): bool
    {
        return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $h) === 1;
    }

    private function aMinutos(string $h): int
    {
        [$hh, $mm] = explode(':', $h);
        return (int) $hh * 60 + (int) $mm;
    }

    private function deMinutos(int $m): string
    {
        return sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
    }
}
