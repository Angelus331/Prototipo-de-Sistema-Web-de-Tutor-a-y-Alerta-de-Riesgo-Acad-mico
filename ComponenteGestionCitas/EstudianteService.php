<?php
/**
 * Componente: Gestión de Estudiantes
 * Responsabilidad: administrar los datos del estudiante, su identificación
 * (inicio de sesión) y su condición de matrícula.
 */
class EstudianteService
{
    // Datos de prueba del prototipo (en producción vendrán de la base de datos,
    // y el código se guardaría como hash).
    private array $estudiantes = [
        1 => ['nombre' => 'David Mamani', 'correo' => 'david.mamani@est.unap.edu.pe', 'codigo' => '210001', 'escuela' => 'Ingeniería de Sistemas', 'matriculado' => true],
        2 => ['nombre' => 'Rosa Condori', 'correo' => 'rosa.condori@est.unap.edu.pe', 'codigo' => '2021102', 'escuela' => 'Ingeniería de Sistemas', 'matriculado' => true],
        3 => ['nombre' => 'Pedro Huanca', 'correo' => 'pedro.huanca@est.unap.edu.pe', 'codigo' => '210003', 'escuela' => 'Ingeniería de Sistemas', 'matriculado' => false],
        4 => ['nombre' => 'Ana Torres Quispe',  'correo' => 'ana.torres@est.unap.edu.pe',   'codigo' => '2021015', 'escuela' => 'Ingeniería de Sistemas', 'matriculado' => true],
        5 => ['nombre' => 'Luis Mamani Flores', 'correo' => 'luis.mamani@est.unap.edu.pe',  'codigo' => '2021089', 'escuela' => 'Ingeniería de Sistemas', 'matriculado' => true],
        6 => ['nombre' => 'Jorge Huanca Ramos', 'correo' => 'jorge.huanca@est.unap.edu.pe', 'codigo' => '2021204', 'escuela' => 'Ingeniería de Sistemas', 'matriculado' => true],
        7 => ['nombre' => 'María Chura Lima',   'correo' => 'maria.chura@est.unap.edu.pe',  'codigo' => '2021305', 'escuela' => 'Ingeniería de Sistemas', 'matriculado' => true],
    ];

    public function listarEstudiantes(): array
    {
        return $this->estudiantes;
    }

    public function existeEstudiante(int $id): bool
    {
        return isset($this->estudiantes[$id]);
    }

    public function obtenerNombre(int $id): ?string
    {
        return $this->estudiantes[$id]['nombre'] ?? null;
    }

    public function obtenerCorreo(int $id): ?string
    {
        return $this->estudiantes[$id]['correo'] ?? null;
    }

    public function obtenerCodigo(int $id): ?string
    {
        return $this->estudiantes[$id]['codigo'] ?? null;
    }

    /** Id del estudiante con ese código académico, o null. */
    public function buscarPorCodigo(string $codigo): ?int
    {
        foreach ($this->estudiantes as $id => $e) {
            if ($e['codigo'] === $codigo) {
                return $id;
            }
        }
        return null;
    }

    /** Identifica al estudiante por correo y código. Devuelve su id o null. */
    public function autenticar(string $correo, string $codigo): ?int
    {
        foreach ($this->estudiantes as $id => $e) {
            if (strcasecmp($e['correo'], trim($correo)) === 0 && hash_equals($e['codigo'], trim($codigo))) {
                return $id;
            }
        }
        return null;
    }

    /**
     * Servicio que consume Gestión de Citas.
     * Recibe: id del estudiante.
     * Devuelve: ['habilitado' => bool, 'motivo' => string]
     */
    public function puedeSolicitarCita(int $id): array
    {
        $e = $this->estudiantes[$id] ?? null;

        if (!$e) {
            return ['habilitado' => false, 'motivo' => 'El estudiante no existe.'];
        }
        if (!$e['matriculado']) {
            return ['habilitado' => false, 'motivo' => "{$e['nombre']} no tiene matrícula vigente en el semestre."];
        }
        return ['habilitado' => true, 'motivo' => ''];
    }
}
