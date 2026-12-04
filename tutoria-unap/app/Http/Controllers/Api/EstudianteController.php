<?php

namespace App\Http\Controllers\Api;

use App\Enums\RolUsuario;
use App\Http\Controllers\Controller;
use App\Models\AsignacionTutoria;
use App\Models\EvaluacionRiesgo;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class EstudianteController extends Controller
{
    use ApiResponse;

    public function resumen(Request $request)
    {
        $user = $request->user();
        if (($user->rol?->value ?? $user->rol) !== RolUsuario::ESTUDIANTE->value || ! $user->estudiante) {
            return $this->fail('Solo estudiantes pueden consultar su resumen.', [], 403);
        }

        $est = $user->estudiante->load('escuela');
        $eval = EvaluacionRiesgo::where('estudiante_id', $est->id)->latest()->first();
        $asignacion = AsignacionTutoria::with('tutor.user')->where('estudiante_id', $est->id)->where('estado', 'activa')->latest()->first();

        return $this->ok([
            'estudiante' => [
                'id' => $est->id,
                'codigo_estudiante' => $est->codigo_estudiante,
                'nombre_completo' => trim($user->nombres.' '.$user->apellidos),
                'escuela' => $est->escuela?->nombre,
            ],
            'riesgo' => $eval ? [
                'semestre' => $eval->semestre,
                'promedio_nota' => (float) $eval->promedio_nota,
                'porcentaje_asistencia' => (float) $eval->porcentaje_asistencia,
                'nivel_riesgo' => $eval->nivel_riesgo?->value ?? $eval->nivel_riesgo,
                'motivos' => $eval->motivos_json ?? [],
            ] : null,
            'tutor_asignado' => $asignacion ? [
                'asignacion_id' => $asignacion->id,
                'tutor_id' => $asignacion->tutor_id,
                'nombre_completo' => trim($asignacion->tutor->user->nombres.' '.$asignacion->tutor->user->apellidos),
                'tipo_especialista' => $asignacion->tutor->tipo_especialista?->value ?? $asignacion->tutor->tipo_especialista,
            ] : null,
        ]);
    }
}
