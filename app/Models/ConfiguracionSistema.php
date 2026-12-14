<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfiguracionSistema extends Model
{
    protected $table = 'configuraciones_sistema';

    protected $fillable = ['clave', 'valor', 'descripcion', 'actualizado_por_user_id'];
}
