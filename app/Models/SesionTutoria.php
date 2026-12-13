<?php

namespace App\Models;

use App\Enums\ResultadoSesion;
use App\Enums\TipoCita;
use Illuminate\Database\Eloquent\Model;

class SesionTutoria extends Model
{
    protected $table = 'sesiones_tutoria';
    protected $fillable = ['asignacion_id','cita_id','tutor_id','estudiante_id','tipo_atencion','fecha_sesion','resultado','observaciones','compromisos','es_confidencial'];
    protected $casts = ['tipo_atencion' => TipoCita::class, 'fecha_sesion' => 'date', 'resultado' => ResultadoSesion::class, 'es_confidencial' => 'boolean', 'observaciones' => 'encrypted', 'compromisos' => 'encrypted'];
    public function estudiante() { return $this->belongsTo(Estudiante::class); }
    public function tutor() { return $this->belongsTo(Tutor::class); }
}
