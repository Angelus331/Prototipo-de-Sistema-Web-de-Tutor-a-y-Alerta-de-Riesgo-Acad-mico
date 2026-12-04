<?php
/**
 * Componente: Gestión de Tutores
 * Responsabilidad: administrar los datos de los tutores, su tipo de acompañamiento
 * (académico o psicológico) y su horario de atención (días y horas).
 */
class TutorService
{
    public const TIPOS = ['Académico', 'Psicológico'];
    private const DIAS = [1 => 'lunes', 2 => 'martes', 3 => 'miércoles', 4 => 'jueves', 5 => 'viernes', 6 => 'sábados', 7 => 'domingos'];

    // dias: 1 = lunes ... 7 = domingo
    private array $tutores = [
        1 => ['nombre' => 'Dr. Carlos Pérez',  'tipo' => 'Académico',   'dias' => [1, 2, 3, 4, 5], 'inicio' => '08:00', 'fin' => '13:00', 'correo' => 'carlos.perez@unap.edu.pe', 'asignados' => ['210001', '2021015', '2021089']],
        2 => ['nombre' => 'Dra. María Gómez',  'tipo' => 'Psicológico', 'dias' => [1, 3, 5],       'inicio' => '14:00', 'fin' => '18:00', 'correo' => 'maria.gomez@unap.edu.pe',  'asignados' => ['2021089', '2021102']],
        3 => ['nombre' => 'Ing. Luis Quispe',  'tipo' => 'Académico',   'dias' => [2, 4],          'inicio' => '09:00', 'fin' => '16:00', 'correo' => 'luis.quispe@unap.edu.pe',  'asignados' => ['2021204', '2021305']],
    ];

    public function listarTutores(): array
    {
        return $this->tutores;
    }

    public function existeTutor(int $id): bool
    {
        return isset($this->tutores[$id]);
    }

    public function obtenerNombre(int $id): ?string
    {
        return $this->tutores[$id]['nombre'] ?? null;
    }

    public function obtenerTipo(int $id): ?string
    {
        return $this->tutores[$id]['tipo'] ?? null;
    }

    public function obtenerCorreo(int $id): ?string
    {
        return $this->tutores[$id]['correo'] ?? null;
    }

    /** Códigos de los estudiantes asignados al tutor (los usan RF04 y RF05). */
    public function codigosAsignados(int $id): array
    {
        return $this->tutores[$id]['asignados'] ?? [];
    }

    /** Devuelve ['inicio', 'fin', 'dias'] o null si el tutor no existe. */
    public function obtenerHorario(int $id): ?array
    {
        $t = $this->tutores[$id] ?? null;
        return $t ? ['inicio' => $t['inicio'], 'fin' => $t['fin'], 'dias' => $t['dias']] : null;
    }

    /**
     * Servicio que consume Gestión de Citas.
     * Recibe: id del tutor, fecha (AAAA-MM-DD), hora de inicio y hora de fin (HH:MM).
     * Devuelve: ['disponible' => bool, 'motivo' => string]
     */
    public function estaEnHorarioAtencion(int $id, string $fecha, string $ini, string $fin): array
    {
        $t = $this->tutores[$id] ?? null;
        if (!$t) {
            return ['disponible' => false, 'motivo' => 'El tutor no existe.'];
        }

        $f = DateTime::createFromFormat('Y-m-d', $fecha);
        if (!$f || $f->format('Y-m-d') !== $fecha) {
            return ['disponible' => false, 'motivo' => 'La fecha no es válida.'];
        }
        if (!in_array((int) $f->format('N'), $t['dias'], true)) {
            $dias = implode(', ', array_map(fn($n) => self::DIAS[$n], $t['dias']));
            return [
                'disponible' => false,
                'motivo' => "{$t['nombre']} no atiende los " . self::DIAS[(int) $f->format('N')] . ". Días de atención: {$dias}.",
            ];
        }
        if ($ini < $t['inicio'] || $fin > $t['fin']) {
            return [
                'disponible' => false,
                'motivo' => "La cita está fuera del horario de atención de {$t['nombre']} ({$t['inicio']} - {$t['fin']}).",
            ];
        }
        return ['disponible' => true, 'motivo' => ''];
    }
}
