<?php

namespace App\Contracts;

use App\Models\Cita;
use App\Models\Estudiante;
use App\Models\EvaluacionRiesgo;
use App\Models\Tutor;

interface INotificacion
{
    public function notificarRiesgo(Estudiante $estudiante, EvaluacionRiesgo $evaluacion, ?Tutor $tutor = null): array;

    public function notificarCita(Cita $cita, string $evento): void;
}
