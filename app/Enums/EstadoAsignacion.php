<?php

namespace App\Enums;

enum EstadoAsignacion: string
{
    case ACTIVA = 'activa';
    case REASIGNADA = 'reasignada';
    case CERRADA = 'cerrada';
}
