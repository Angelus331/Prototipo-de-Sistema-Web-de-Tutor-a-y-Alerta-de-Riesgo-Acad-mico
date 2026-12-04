<?php

namespace App\Enums;

enum EstadoCita: string
{
    case CONFIRMADA = 'confirmada';
    case REPROGRAMADA = 'reprogramada';
    case CANCELADA = 'cancelada';
    case COMPLETADA = 'completada';
}
