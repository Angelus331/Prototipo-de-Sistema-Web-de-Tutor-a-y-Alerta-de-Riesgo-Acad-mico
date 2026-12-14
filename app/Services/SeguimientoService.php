<?php

namespace App\Services;

use App\Enums\EstadoCita;
use App\Enums\TipoEspecialista;
use App\Models\AsignacionTutoria;
use App\Models\Cita;
use App\Models\SesionTutoria;
use App\Models\Tutor;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SeguimientoService
{
    /**
     * Registra una sesión de seguimiento validando relación tutor-estudiante y completando la cita asociada.
     *
     * @return array{ok: bool, mensaje?: string, sesion?: SesionTutoria, tipo_atencion?: string, es_confidencial?: bool}
     */
    public function registrarSesion(Tutor $tutor, array $data): array
    {
        $tipoEspecialista = $tutor->tipo_especialista?->value ?? $tutor->tipo_especialista;
        $tipoAtencion = $tipoEspecialista === TipoEspecialista::PSICOLOGO->value ? 'psicologica' : 'academica';
        $confidencial = $tipoEspecialista === TipoEspecialista::PSICOLOGO->value;

        $asignacion = AsignacionTutoria::where('estudiante_id', $data['estudiante_id'])
            ->where('tutor_id', $tutor->id)
            ->where('estado', 'activa')
            ->first();

        if ($tipoEspecialista === TipoEspecialista::ACADEMICO->value) {
            if (! $asignacion) {
                return ['ok' => false, 'mensaje' => 'Estudiante no asignado a este tutor.'];
            }
        } else {
            $tuvoCita = Cita::where('estudiante_id', $data['estudiante_id'])
                ->where('tutor_id', $tutor->id)
                ->where('tipo_cita', 'psicologica')
                ->exists();
            if (! $asignacion && ! $tuvoCita) {
                return ['ok' => false, 'mensaje' => 'El psicólogo solo puede registrar sesiones de estudiantes con cita psicológica con él.'];
            }
        }

        $sesion = DB::transaction(function () use ($data, $tutor, $asignacion, $tipoAtencion, $confidencial) {
            $cita = empty($data['cita_id'])
                ? null
                : $this->citaPorCompletar((int) $data['cita_id'], $tutor->id, (int) $data['estudiante_id']);

            $sesion = SesionTutoria::create([
                'asignacion_id' => $asignacion?->id,
                'cita_id' => $cita?->id,
                'tutor_id' => $tutor->id,
                'estudiante_id' => $data['estudiante_id'],
                'tipo_atencion' => $tipoAtencion,
                'fecha_sesion' => $data['fecha_sesion'],
                'observaciones' => $data['observaciones'],
                'compromisos' => $data['compromisos'] ?? null,
                'es_confidencial' => $confidencial,
            ]);

            $cita?->update(['estado' => EstadoCita::COMPLETADA]);

            return $sesion;
        });

        return [
            'ok' => true,
            'sesion' => $sesion,
            'tipo_atencion' => $tipoAtencion,
            'es_confidencial' => $confidencial,
        ];
    }

    public function consultarHistorial(Tutor $tutor, int $estudianteId): Collection
    {
        $tipo = $tutor->tipo_especialista?->value ?? $tutor->tipo_especialista;
        $query = SesionTutoria::with('estudiante.user')
            ->where('estudiante_id', $estudianteId)
            ->where('tutor_id', $tutor->id)
            ->where('tipo_atencion', $tipo === TipoEspecialista::PSICOLOGO->value ? 'psicologica' : 'academica');

        return $query->orderByDesc('fecha_sesion')->get()
            ->filter(fn ($sesion) => Gate::forUser($tutor->user)->allows('view', $sesion))
            ->map(fn ($s) => [
                'sesion_id' => $s->id,
                'fecha_sesion' => $s->fecha_sesion->toDateString(),
                'codigo_estudiante' => $s->estudiante->codigo_estudiante,
                'tipo_atencion' => $s->tipo_atencion?->value ?? $s->tipo_atencion,
                'es_confidencial' => (bool) $s->es_confidencial,
                'observaciones' => $s->observaciones,
                'compromisos' => $s->compromisos,
            ])->values();
    }

    private function citaPorCompletar(int $citaId, int $tutorId, int $estudianteId): Cita
    {
        $cita = Cita::lockForUpdate()->findOrFail($citaId);
        if ($cita->tutor_id !== $tutorId || $cita->estudiante_id !== $estudianteId) {
            throw ValidationException::withMessages(['cita_id' => ['La cita no corresponde a este tutor y estudiante.']]);
        }
        if (! in_array($cita->estado, [EstadoCita::CONFIRMADA, EstadoCita::REPROGRAMADA], true)) {
            throw ValidationException::withMessages(['cita_id' => ['La cita está cancelada o ya fue completada.']]);
        }

        return $cita;
    }
}
