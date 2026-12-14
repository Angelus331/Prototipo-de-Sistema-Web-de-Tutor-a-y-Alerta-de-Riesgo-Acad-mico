<?php

namespace App\Models;

use App\Enums\EstadoProyeccion;
use Illuminate\Database\Eloquent\Model;

class SimulacionAcademica extends Model
{
    protected $table = 'simulaciones_academicas';

    protected $fillable = ['estudiante_id', 'semestre', 'nombre_curso', 'unidades_json', 'promedio_proyectado', 'nota_minima_restante', 'estado_proyeccion'];

    protected $casts = ['unidades_json' => 'array', 'promedio_proyectado' => 'decimal:2', 'nota_minima_restante' => 'decimal:2', 'estado_proyeccion' => EstadoProyeccion::class];
}
