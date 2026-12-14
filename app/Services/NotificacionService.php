<?php

namespace App\Services;

use App\Contracts\INotificacion;
use App\Models\Cita;
use App\Models\Estudiante;
use App\Models\EvaluacionRiesgo;
use App\Models\NotificacionSistema;
use App\Models\Tutor;
use App\Notifications\AlertaRiesgoNotification;
use App\Notifications\CitaConfirmadaNotification;

class NotificacionService implements INotificacion
{
    public function notificarRiesgo(Estudiante $estudiante, EvaluacionRiesgo $evaluacion, ?Tutor $tutor = null): array
    {
        $estudiante->loadMissing('user');
        $nivel = $evaluacion->nivel_riesgo?->value ?? (string) $evaluacion->nivel_riesgo;
        $motivos = implode(' · ', $evaluacion->motivos_json ?? []);
        $titulo = 'Alerta de riesgo académico ('.strtoupper($nivel).')';
        $mensaje = sprintf(
            'Semestre %s · Promedio %.2f · Asistencia %.1f%%.%s',
            $evaluacion->semestre,
            (float) $evaluacion->promedio_nota,
            (float) $evaluacion->porcentaje_asistencia,
            $motivos ? ' Motivos: '.$motivos : ''
        );

        NotificacionSistema::create([
            'user_id' => $estudiante->user_id,
            'tipo' => 'alerta_riesgo',
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'datos_json' => [
                'evaluacion_id' => $evaluacion->id,
                'nivel_riesgo' => $nivel,
                'semestre' => $evaluacion->semestre,
            ],
        ]);

        $estudiante->user->notify(new AlertaRiesgoNotification($evaluacion, 'estudiante'));

        if ($tutor?->user) {
            NotificacionSistema::create([
                'user_id' => $tutor->user_id,
                'tipo' => 'alerta_riesgo_tutorado',
                'titulo' => 'Estudiante en riesgo '.strtoupper($nivel),
                'mensaje' => trim($estudiante->user->nombres.' '.$estudiante->user->apellidos)." ({$estudiante->codigo_estudiante}): {$mensaje}",
                'datos_json' => [
                    'estudiante_id' => $estudiante->id,
                    'evaluacion_id' => $evaluacion->id,
                    'nivel_riesgo' => $nivel,
                ],
            ]);
            $tutor->user->notify(new AlertaRiesgoNotification($evaluacion, 'tutor'));
        }

        $evaluacion->update(['alerta_enviada_at' => now()]);

        return [
            'exito' => true,
            'correo_destino' => $estudiante->user->email,
            'tutor_notificado' => (bool) $tutor?->user,
        ];
    }

    public function notificarCita(Cita $cita, string $evento): void
    {
        $cita->loadMissing(['estudiante.user', 'tutor.user']);
        $etiqueta = match ($evento) {
            'reprogramada' => 'Cita reprogramada',
            'cancelada' => 'Cita cancelada',
            default => 'Cita confirmada',
        };
        $fecha = $cita->fecha?->toDateString() ?? (string) $cita->fecha;
        $detalle = sprintf(
            '%s el %s de %s a %s.',
            $etiqueta,
            $fecha,
            substr($cita->hora_inicio, 0, 5),
            substr($cita->hora_fin, 0, 5)
        );

        foreach ([$cita->estudiante?->user, $cita->tutor?->user] as $destinatario) {
            if (! $destinatario) {
                continue;
            }
            NotificacionSistema::create([
                'user_id' => $destinatario->id,
                'tipo' => 'cita_'.$evento,
                'titulo' => $etiqueta,
                'mensaje' => $detalle,
                'datos_json' => [
                    'cita_id' => $cita->id,
                    'estado' => $cita->estado?->value ?? $cita->estado,
                ],
            ]);
            $destinatario->notify(new CitaConfirmadaNotification($cita, $evento));
        }
    }
}
