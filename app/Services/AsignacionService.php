<?php

namespace App\Services;

use App\Contracts\IAsignacionTutor;
use App\Enums\EstadoAsignacion;
use App\Enums\OrigenAsignacion;
use App\Models\AsignacionTutoria;
use App\Models\Estudiante;
use App\Models\Tutor;

class AsignacionService implements IAsignacionTutor
{
    public function asignarAutomaticamente(Estudiante $estudiante, string $semestre): array
    {
        $existente = AsignacionTutoria::with('tutor.user')
            ->where('estudiante_id', $estudiante->id)
            ->where('semestre', $semestre)
            ->where('estado', EstadoAsignacion::ACTIVA)
            ->first();

        if ($existente) {
            return [
                'asignacion' => $existente,
                'creada' => false,
                'tutor_nombre' => trim($existente->tutor->user->nombres.' '.$existente->tutor->user->apellidos),
            ];
        }

        $tutor = Tutor::with('user')
            ->where('activo', true)
            ->where('tipo_especialista', 'academico')
            ->where('escuela_id', $estudiante->escuela_id)
            ->withCount(['asignaciones as carga_actual' => fn ($q) => $q->where('estado', EstadoAsignacion::ACTIVA)])
            ->get()
            ->filter(fn ($t) => $t->carga_actual < $t->capacidad_maxima)
            ->sortBy([['carga_actual', 'asc'], ['id', 'asc']])
            ->first();

        if (! $tutor) {
            return ['asignacion' => null, 'creada' => false, 'tutor_nombre' => null];
        }

        $asignacion = AsignacionTutoria::create([
            'estudiante_id' => $estudiante->id,
            'tutor_id' => $tutor->id,
            'semestre' => $semestre,
            'origen' => OrigenAsignacion::AUTOMATICA,
            'estado' => EstadoAsignacion::ACTIVA,
            'asignado_en' => now(),
        ]);
        $asignacion->setRelation('tutor', $tutor);

        return [
            'asignacion' => $asignacion,
            'creada' => true,
            'tutor_nombre' => trim($tutor->user->nombres.' '.$tutor->user->apellidos),
        ];
    }
}
