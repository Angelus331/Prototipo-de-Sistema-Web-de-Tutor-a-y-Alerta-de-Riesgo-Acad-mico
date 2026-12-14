<?php

namespace App\Models;

use App\Enums\EstadoCuenta;
use App\Enums\RolUsuario;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'codigo_institucional', 'nombres', 'apellidos', 'email', 'password', 'rol', 'estado_cuenta',
        'mfa_habilitado', 'otp_codigo_hash', 'otp_expira_en', 'otp_intentos', 'intentos_fallidos',
        'bloqueado_hasta', 'otp_bloqueado_hasta', 'activation_token_hash',
        'activation_token_expira_en', 'activated_at', 'ultimo_acceso_at', 'activo',
    ];

    protected $hidden = ['password', 'remember_token', 'otp_codigo_hash', 'activation_token_hash'];

    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value === null ? null : strtolower(trim($value)),
        );
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'rol' => RolUsuario::class,
            'estado_cuenta' => EstadoCuenta::class,
            'mfa_habilitado' => 'boolean',
            'otp_expira_en' => 'datetime',
            'bloqueado_hasta' => 'datetime',
            'otp_bloqueado_hasta' => 'datetime',
            'activation_token_expira_en' => 'datetime',
            'activated_at' => 'datetime',
            'ultimo_acceso_at' => 'datetime',
            'activo' => 'boolean',
        ];
    }

    public function estudiante()
    {
        return $this->hasOne(Estudiante::class);
    }

    public function tutor()
    {
        return $this->hasOne(Tutor::class);
    }
}
