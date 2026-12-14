<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditoriaEvento extends Model
{
    protected $table = 'auditoria_eventos';

    protected $fillable = ['user_id', 'accion', 'entidad', 'entidad_id', 'ip_origen', 'detalle_json'];

    protected $casts = ['detalle_json' => 'array'];
}
