<?php

namespace App\Enums;

enum RolUsuario: string
{
    case ESTUDIANTE = 'estudiante';
    case TUTOR = 'tutor';
    case BIENESTAR = 'bienestar';
    case AUTORIDAD = 'autoridad';
}
