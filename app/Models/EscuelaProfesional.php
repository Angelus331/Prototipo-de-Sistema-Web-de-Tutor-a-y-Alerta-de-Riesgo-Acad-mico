<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EscuelaProfesional extends Model
{
    protected $table = 'escuelas_profesionales';

    protected $fillable = ['facultad', 'nombre', 'codigo_escuela'];
}
