<?php

namespace App\Policies;

use App\Enums\TipoEspecialista;
use App\Models\SesionTutoria;
use App\Models\User;

class SesionTutoriaPolicy
{
    public function view(User $user, SesionTutoria $sesion): bool
    {
        $tutor = $user->tutor;
        if (! $tutor || $sesion->tutor_id !== $tutor->id) {
            return false;
        }

        if ($sesion->es_confidencial) {
            return $tutor->tipo_especialista === TipoEspecialista::PSICOLOGO;
        }

        return true;
    }
}
