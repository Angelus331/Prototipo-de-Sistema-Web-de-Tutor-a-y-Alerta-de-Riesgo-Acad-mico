<?php

namespace Database\Seeders;

use App\Enums\EstadoCuenta;
use App\Enums\RolUsuario;
use App\Enums\TipoEspecialista;
use App\Models\EscuelaProfesional;
use App\Models\HorarioTutor;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TutorSistemasSeeder extends Seeder
{
    public function run(): void
    {
        $escuela = EscuelaProfesional::where('codigo_escuela', 'SIS')->first();

        if (! $escuela) {
            $this->command?->error('No existe la escuela SIS; ejecuta primero EscuelaProfesionalSeeder.');

            return;
        }

        $user = User::updateOrCreate(['email' => 'donia.ruelas@unap.edu.pe'], [
            'codigo_institucional' => 'TUT002',
            'nombres' => 'Donia Alizandra',
            'apellidos' => 'Ruelas Acero',
            'password' => Hash::make('Unap2026*'),
            'rol' => RolUsuario::TUTOR,
            'estado_cuenta' => EstadoCuenta::ACTIVA,
            'mfa_habilitado' => false,
            'activo' => true,
            'activated_at' => now(),
        ]);

        $tutor = Tutor::updateOrCreate(['user_id' => $user->id], [
            'escuela_id' => $escuela->id,
            'tipo_especialista' => TipoEspecialista::ACADEMICO,
            'capacidad_maxima' => 15,
            'activo' => true,
        ]);

        foreach (range(1, 6) as $dia) {
            foreach ([['08:00', '13:00'], ['14:00', '20:00']] as [$inicio, $fin]) {
                HorarioTutor::updateOrCreate(
                    ['tutor_id' => $tutor->id, 'dia_semana' => $dia, 'hora_inicio' => $inicio],
                    ['hora_fin' => $fin, 'activo' => true]
                );
            }
        }
    }
}
