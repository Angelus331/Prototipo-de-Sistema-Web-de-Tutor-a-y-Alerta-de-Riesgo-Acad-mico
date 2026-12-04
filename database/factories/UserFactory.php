<?php

namespace Database\Factories;

use App\Enums\EstadoCuenta;
use App\Enums\RolUsuario;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'codigo_institucional' => (string) fake()->unique()->numerify('######'),
            'nombres' => fake()->firstName(),
            'apellidos' => fake()->lastName(),
            'email' => fake()->unique()->numerify('user###@unap.edu.pe'),
            'password' => static::$password ??= Hash::make('password'),
            'rol' => RolUsuario::ESTUDIANTE,
            'estado_cuenta' => EstadoCuenta::ACTIVA,
            'mfa_habilitado' => true,
            'activo' => true,
            'remember_token' => Str::random(10),
        ];
    }
}
