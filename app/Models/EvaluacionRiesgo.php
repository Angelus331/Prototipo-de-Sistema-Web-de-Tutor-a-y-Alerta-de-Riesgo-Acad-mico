<?php

namespace App\Models;

use App\Enums\NivelRiesgo;
use Illuminate\Database\Eloquent\Model;

class EvaluacionRiesgo extends Model
{
    protected $table = 'evaluaciones_riesgo';

    protected $fillable = ['carga_id', 'estudiante_id', 'semestre', 'promedio_nota', 'porcentaje_asistencia', 'nivel_riesgo', 'motivos_json', 'alerta_enviada_at'];

    protected $casts = ['nivel_riesgo' => NivelRiesgo::class, 'motivos_json' => 'array', 'alerta_enviada_at' => 'datetime', 'promedio_nota' => 'decimal:2', 'porcentaje_asistencia' => 'decimal:2'];

    public function estudiante()
    {
        return $this->belongsTo(Estudiante::class);
    }
}
