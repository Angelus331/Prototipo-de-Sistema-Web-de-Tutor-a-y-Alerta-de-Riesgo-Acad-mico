<?php

namespace App\Enums;

enum EstadoCargaMasiva: string
{
    case PENDIENTE = 'pendiente';
    case PROCESANDO = 'procesando';
    case COMPLETADA = 'completada';
    case FALLIDA = 'fallida';
}
