<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Estudiante extends Model
{
    protected $fillable = ['user_id', 'codigo_estudiante', 'escuela_id', 'semestre_actual', 'en_cuarta_matricula'];

    protected $casts = ['en_cuarta_matricula' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function escuela()
    {
        return $this->belongsTo(EscuelaProfesional::class, 'escuela_id');
    }

    public function evaluaciones()
    {
        return $this->hasMany(EvaluacionRiesgo::class);
    }

    public function ultimaEvaluacion()
    {
        return $this->hasOne(EvaluacionRiesgo::class)->latestOfMany();
    }

    public function asignaciones()
    {
        return $this->hasMany(AsignacionTutoria::class);
    }
}
