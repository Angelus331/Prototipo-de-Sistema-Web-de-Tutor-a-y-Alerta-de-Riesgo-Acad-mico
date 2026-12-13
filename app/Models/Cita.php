<?php

namespace App\Models;

use App\Enums\EstadoCita;
use App\Enums\ResultadoSesion;
use App\Enums\TipoCita;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Cita extends Model
{
    protected $table = 'citas';
    protected $fillable = ['estudiante_id','tutor_id','tipo_cita','fecha','hora_inicio','hora_fin','estado','motivo_consulta','motivo_cancelacion','cancelado_por_user_id'];
    protected $casts = ['tipo_cita' => TipoCita::class, 'estado' => EstadoCita::class, 'fecha' => 'date'];
    public function estudiante() { return $this->belongsTo(Estudiante::class); }
    public function tutor() { return $this->belongsTo(Tutor::class); }
    public function sesion() { return $this->hasOne(SesionTutoria::class); }

    public function inicio(): Carbon
    {
        return $this->fecha->copy()->setTimeFromTimeString($this->hora_inicio);
    }

    public function fin(): Carbon
    {
        return $this->fecha->copy()->setTimeFromTimeString($this->hora_fin);
    }

    public function estaAbierta(): bool
    {
        return in_array($this->estado, [EstadoCita::CONFIRMADA, EstadoCita::REPROGRAMADA], true);
    }

    public function puedeReprogramar(): bool
    {
        return $this->estaAbierta() && now()->lt($this->inicio());
    }

    public function admiteSesion(): bool
    {
        return $this->estaAbierta() && now()->gte($this->inicio());
    }

    // Estados calculados para la interfaz; no se guardan en la base.
    public function estadoVisual(): string
    {
        $resultado = $this->sesion?->resultado?->value ?? $this->sesion?->resultado;

        if ($this->estado === EstadoCita::COMPLETADA && $resultado === ResultadoSesion::NO_ASISTIO->value) {
            return 'no_asistio';
        }

        $estado = $this->estado?->value ?? $this->estado;
        if (! $this->estaAbierta()) return $estado;

        if (now()->lt($this->inicio())) return $estado;
        if (now()->lt($this->fin())) return 'en_proceso';

        return 'finalizada_pendiente';
    }
}
