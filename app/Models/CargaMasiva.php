<?php

namespace App\Models;

use App\Enums\EstadoCargaMasiva;
use Illuminate\Database\Eloquent\Model;

class CargaMasiva extends Model
{
    protected $table = 'cargas_masivas';

    protected $fillable = ['subido_por_user_id', 'semestre', 'nombre_archivo', 'estado', 'total_filas', 'total_validos', 'total_rechazados', 'total_aprobados_omitidos', 'total_cuentas_creadas', 'resumen_escuelas_json', 'errores_json'];

    protected $casts = ['estado' => EstadoCargaMasiva::class, 'resumen_escuelas_json' => 'array', 'errores_json' => 'array'];
}
