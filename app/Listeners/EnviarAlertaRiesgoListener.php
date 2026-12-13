<?php

namespace App\Listeners;

use App\Contracts\INotificacion;
use App\Events\RiesgoCriticoDetectado;

class EnviarAlertaRiesgoListener
{
    public function __construct(private INotificacion $notificacion) {}

    public function handle(RiesgoCriticoDetectado $event): void
    {
        $this->notificacion->notificarRiesgo($event->estudiante, $event->evaluacion, $event->tutor);
    }
}
