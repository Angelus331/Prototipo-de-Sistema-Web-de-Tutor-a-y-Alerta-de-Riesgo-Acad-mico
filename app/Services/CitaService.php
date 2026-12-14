<?php

namespace App\Services;

use App\Contracts\INotificacion;
use App\Enums\EstadoCita;
use App\Enums\TipoCita;
use App\Enums\TipoEspecialista;
use App\Models\Cita;
use App\Models\Estudiante;
use App\Models\HorarioTutor;
use App\Models\Tutor;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CitaService
{
    private const ESTADOS_QUE_OCUPAN = [
        EstadoCita::CONFIRMADA,
        EstadoCita::REPROGRAMADA,
        EstadoCita::COMPLETADA,
    ];

    public function __construct(private INotificacion $notificacion) {}

    public function disponibilidad(int $tutorId, string $fecha): array
    {
        $horarios = $this->horariosDelDia($tutorId, $fecha)
            ->map(fn ($h) => ['hora_inicio' => substr($h->hora_inicio, 0, 5), 'hora_fin' => substr($h->hora_fin, 0, 5)])
            ->values();

        $bloques = Cita::where('tutor_id', $tutorId)
            ->whereDate('fecha', $fecha)
            ->whereIn('estado', self::ESTADOS_QUE_OCUPAN)
            ->get(['hora_inicio', 'hora_fin'])
            ->map(fn ($b) => ['hora_inicio' => substr($b->hora_inicio, 0, 5), 'hora_fin' => substr($b->hora_fin, 0, 5)])
            ->values();

        return [
            'horario_atencion' => $horarios->first(),
            'horarios_atencion' => $horarios,
            'bloques_ocupados' => $bloques,
        ];
    }

    public function crear(int $estudianteId, array $data): Cita
    {
        $this->assertTutorAtiende((int) $data['tutor_id'], $data['tipo_cita']);

        $cita = DB::transaction(function () use ($data, $estudianteId) {
            $this->assertDisponibilidad((int) $data['tutor_id'], $data['fecha'], $data['hora_inicio'], $data['hora_fin']);
            $this->assertEstudianteLibre($estudianteId, $data['fecha'], $data['hora_inicio'], $data['hora_fin']);

            return Cita::create([
                'estudiante_id' => $estudianteId,
                'tutor_id' => $data['tutor_id'],
                'tipo_cita' => $data['tipo_cita'],
                'fecha' => $data['fecha'],
                'hora_inicio' => $data['hora_inicio'],
                'hora_fin' => $data['hora_fin'],
                'estado' => EstadoCita::CONFIRMADA,
                'motivo_consulta' => $data['motivo_consulta'] ?? null,
            ]);
        });

        $this->notificacion->notificarCita($cita, 'creada');

        return $cita;
    }

    public function reprogramar(Cita $cita, array $data): Cita
    {
        DB::transaction(function () use ($cita, $data) {
            $this->assertDisponibilidad($cita->tutor_id, $data['fecha'], $data['hora_inicio'], $data['hora_fin'], $cita->id);
            $this->assertEstudianteLibre($cita->estudiante_id, $data['fecha'], $data['hora_inicio'], $data['hora_fin'], $cita->id);

            $cita->update([
                'fecha' => $data['fecha'],
                'hora_inicio' => $data['hora_inicio'],
                'hora_fin' => $data['hora_fin'],
                'estado' => EstadoCita::REPROGRAMADA,
            ]);
        });

        $cita->refresh();
        $this->notificacion->notificarCita($cita, 'reprogramada');

        return $cita;
    }

    public function cancelar(Cita $cita, string $motivo, int $userId): ?Cita
    {
        $cancelada = DB::transaction(function () use ($cita, $motivo, $userId) {
            $cita = Cita::whereKey($cita->id)->lockForUpdate()->firstOrFail();
            if (in_array($cita->estado, [EstadoCita::CANCELADA, EstadoCita::COMPLETADA], true)) {
                return null;
            }
            $cita->update([
                'estado' => EstadoCita::CANCELADA,
                'motivo_cancelacion' => $motivo,
                'cancelado_por_user_id' => $userId,
            ]);

            return $cita;
        });

        if ($cancelada) {
            $this->notificacion->notificarCita($cancelada, 'cancelada');
        }

        return $cancelada;
    }

    private function horariosDelDia(int $tutorId, string $fecha): Collection
    {
        $dow = (int) date('N', strtotime($fecha));

        return HorarioTutor::where('tutor_id', $tutorId)
            ->where('dia_semana', $dow)
            ->where('activo', true)
            ->orderBy('hora_inicio')
            ->get();
    }

    private function assertDisponibilidad(int $tutorId, string $fecha, string $inicio, string $fin, ?int $ignoreId = null): void
    {
        $horarios = $this->horariosDelDia($tutorId, $fecha);
        if ($horarios->isEmpty()) {
            throw ValidationException::withMessages(['fecha' => ['El tutor no atiende ese día.']]);
        }
        if (! $horarios->contains(fn ($h) => $inicio >= substr($h->hora_inicio, 0, 5) && $fin <= substr($h->hora_fin, 0, 5))) {
            throw ValidationException::withMessages(['hora_inicio' => ['Fuera del horario de atención.']]);
        }

        if ($this->hayCruce('tutor_id', $tutorId, $fecha, $inicio, $fin, $ignoreId)) {
            throw ValidationException::withMessages(['hora_inicio' => ['Existe cruce con otra cita.']]);
        }
    }

    private function assertEstudianteLibre(int $estudianteId, string $fecha, string $inicio, string $fin, ?int $ignoreId = null): void
    {
        Estudiante::whereKey($estudianteId)->lockForUpdate()->first();
        if ($this->hayCruce('estudiante_id', $estudianteId, $fecha, $inicio, $fin, $ignoreId)) {
            throw ValidationException::withMessages(['hora_inicio' => ['El estudiante ya tiene otra cita en ese horario.']]);
        }
    }

    private function assertTutorAtiende(int $tutorId, string $tipoCita): void
    {
        $tutor = Tutor::findOrFail($tutorId);
        if (! $tutor->activo) {
            throw ValidationException::withMessages(['tutor_id' => ['El tutor está inactivo.']]);
        }

        $esperado = $tutor->tipo_especialista === TipoEspecialista::PSICOLOGO ? TipoCita::PSICOLOGICA : TipoCita::ACADEMICA;
        if ($tipoCita !== $esperado->value) {
            throw ValidationException::withMessages(['tipo_cita' => ['El tipo de cita no corresponde a este tutor.']]);
        }
    }

    private function hayCruce(string $columna, int $id, string $fecha, string $inicio, string $fin, ?int $ignoreId): bool
    {
        return Cita::where($columna, $id)
            ->whereDate('fecha', $fecha)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->whereIn('estado', self::ESTADOS_QUE_OCUPAN)
            ->where('hora_inicio', '<', $fin)
            ->where('hora_fin', '>', $inicio)
            ->exists();
    }
}
