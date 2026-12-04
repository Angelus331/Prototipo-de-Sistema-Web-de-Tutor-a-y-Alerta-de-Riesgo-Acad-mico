<?php

namespace App\Enums;

enum EstadoCuenta: string
{
    case PENDIENTE_ACTIVACION = 'pendiente_activacion';
    case ACTIVA = 'activa';
    case INACTIVA = 'inactiva';
    case BLOQUEADA = 'bloqueada';
}
