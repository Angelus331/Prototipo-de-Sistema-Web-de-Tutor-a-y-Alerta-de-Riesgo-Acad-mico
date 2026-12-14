<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HorarioTutor extends Model
{
    protected $table = 'horarios_tutores';

    protected $fillable = ['tutor_id', 'dia_semana', 'hora_inicio', 'hora_fin', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public function tutor()
    {
        return $this->belongsTo(Tutor::class);
    }
}
