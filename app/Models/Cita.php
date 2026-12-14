<?php

namespace App\Models;

use App\Enums\EstadoCita;
use App\Enums\TipoCita;
use Illuminate\Database\Eloquent\Model;

class Cita extends Model
{
    protected $table = 'citas';

    protected $fillable = ['estudiante_id', 'tutor_id', 'tipo_cita', 'fecha', 'hora_inicio', 'hora_fin', 'estado', 'motivo_consulta', 'motivo_cancelacion', 'cancelado_por_user_id'];

    protected $casts = ['tipo_cita' => TipoCita::class, 'estado' => EstadoCita::class, 'fecha' => 'date'];

    public function estudiante()
    {
        return $this->belongsTo(Estudiante::class);
    }

    public function tutor()
    {
        return $this->belongsTo(Tutor::class);
    }
}
