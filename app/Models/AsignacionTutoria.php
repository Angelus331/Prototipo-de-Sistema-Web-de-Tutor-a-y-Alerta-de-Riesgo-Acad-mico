<?php

namespace App\Models;

use App\Enums\EstadoAsignacion;
use App\Enums\OrigenAsignacion;
use Illuminate\Database\Eloquent\Model;

class AsignacionTutoria extends Model
{
    protected $table = 'asignaciones_tutoria';

    protected $fillable = ['estudiante_id', 'tutor_id', 'semestre', 'origen', 'estado', 'motivo_reasignacion', 'asignado_en'];

    protected $casts = ['origen' => OrigenAsignacion::class, 'estado' => EstadoAsignacion::class, 'asignado_en' => 'datetime'];

    public function estudiante()
    {
        return $this->belongsTo(Estudiante::class);
    }

    public function tutor()
    {
        return $this->belongsTo(Tutor::class);
    }
}
