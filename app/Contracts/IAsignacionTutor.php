<?php

namespace App\Contracts;

use App\Models\AsignacionTutoria;
use App\Models\Estudiante;

interface IAsignacionTutor
{
    /**
     * Asigna automáticamente un tutor académico disponible de la escuela del estudiante.
     *
     * @return array{asignacion: ?AsignacionTutoria, creada: bool, tutor_nombre: ?string}
     */
    public function asignarAutomaticamente(Estudiante $estudiante, string $semestre): array;
}
