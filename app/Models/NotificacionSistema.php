<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class NotificacionSistema extends Model
{
    use HasUuids;

    protected $table = 'notificaciones_sistema';

    protected $fillable = ['user_id', 'tipo', 'titulo', 'mensaje', 'datos_json', 'leida_at'];

    protected $casts = ['datos_json' => 'array', 'leida_at' => 'datetime'];
}
