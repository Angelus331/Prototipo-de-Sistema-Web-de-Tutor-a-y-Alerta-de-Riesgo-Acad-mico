<?php

namespace App\Models;

use App\Enums\TipoEspecialista;
use Illuminate\Database\Eloquent\Model;

class Tutor extends Model
{
    protected $table = 'tutores';

    protected $fillable = ['user_id', 'escuela_id', 'tipo_especialista', 'capacidad_maxima', 'activo'];

    protected $casts = ['tipo_especialista' => TipoEspecialista::class, 'activo' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function escuela()
    {
        return $this->belongsTo(EscuelaProfesional::class, 'escuela_id');
    }

    public function horarios()
    {
        return $this->hasMany(HorarioTutor::class);
    }

    public function asignaciones()
    {
        return $this->hasMany(AsignacionTutoria::class);
    }
}
