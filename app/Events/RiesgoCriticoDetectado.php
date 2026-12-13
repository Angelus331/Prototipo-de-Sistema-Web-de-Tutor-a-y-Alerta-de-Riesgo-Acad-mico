<?php

namespace App\Events;

use App\Models\Estudiante;
use App\Models\EvaluacionRiesgo;
use App\Models\Tutor;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RiesgoCriticoDetectado
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Estudiante $estudiante,
        public EvaluacionRiesgo $evaluacion,
        public ?Tutor $tutor = null
    ) {}
}
