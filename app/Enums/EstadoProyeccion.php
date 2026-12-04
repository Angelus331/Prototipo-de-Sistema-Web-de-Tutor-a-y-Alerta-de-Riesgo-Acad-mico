<?php

namespace App\Enums;

enum EstadoProyeccion: string
{
    case APROBADO = 'aprobado';
    case EN_RIESGO = 'en_riesgo';
    case DESAPROBADO = 'desaprobado';
}
