<?php

namespace Database\Seeders;

use App\Enums\EstadoCuenta;
use App\Enums\RolUsuario;
use App\Enums\TipoEspecialista;
use App\Models\EscuelaProfesional;
use App\Models\Estudiante;
use App\Models\HorarioTutor;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(EscuelaProfesionalSeeder::class);

        $escuela = EscuelaProfesional::where('codigo_escuela', 'SIS')->firstOrFail();

        $admin = User::updateOrCreate(['email' => 'bienestar@unap.edu.pe'], [
            'codigo_institucional' => 'ADM001',
            'nombres' => 'Bienestar', 'apellidos' => 'Admin',
            'password' => Hash::make('Unap2026*'),
            'rol' => RolUsuario::BIENESTAR,
            'estado_cuenta' => EstadoCuenta::ACTIVA,
            'mfa_habilitado' => true, 'activo' => true, 'activated_at' => now(),
        ]);

        $tutorUser = User::updateOrCreate(['email' => 'tutor@unap.edu.pe'], [
            'codigo_institucional' => 'TUT001',
            'nombres' => 'Carlos', 'apellidos' => 'Perez',
            'password' => Hash::make('Unap2026*'),
            'rol' => RolUsuario::TUTOR,
            'estado_cuenta' => EstadoCuenta::ACTIVA,
            'mfa_habilitado' => true, 'activo' => true, 'activated_at' => now(),
        ]);
        $tutor = Tutor::updateOrCreate(['user_id' => $tutorUser->id], [
            'escuela_id' => $escuela->id, 'tipo_especialista' => TipoEspecialista::ACADEMICO, 'capacidad_maxima' => 15, 'activo' => true,
        ]);

        $psicoUser = User::updateOrCreate(['email' => 'psicologo@unap.edu.pe'], [
            'codigo_institucional' => 'PSI001',
            'nombres' => 'Maria', 'apellidos' => 'Gomez',
            'password' => Hash::make('Unap2026*'),
            'rol' => RolUsuario::TUTOR,
            'estado_cuenta' => EstadoCuenta::ACTIVA,
            'mfa_habilitado' => true, 'activo' => true, 'activated_at' => now(),
        ]);
        $psicologo = Tutor::updateOrCreate(['user_id' => $psicoUser->id], [
            'escuela_id' => null, 'tipo_especialista' => TipoEspecialista::PSICOLOGO, 'capacidad_maxima' => 20, 'activo' => true,
        ]);

        $this->horarios($tutor);
        $this->horarios($psicologo);

        $estUser = User::updateOrCreate(['email' => '202089@unap.edu.pe'], [
            'codigo_institucional' => '202089',
            'nombres' => 'David', 'apellidos' => 'Mamani',
            'password' => Hash::make('Unap2026*'),
            'rol' => RolUsuario::ESTUDIANTE,
            'estado_cuenta' => EstadoCuenta::ACTIVA,
            'mfa_habilitado' => true, 'activo' => true, 'activated_at' => now(),
        ]);
        Estudiante::updateOrCreate(['codigo_estudiante' => '202089'], [
            'user_id' => $estUser->id, 'escuela_id' => $escuela->id, 'semestre_actual' => '2026-II',
        ]);

        User::updateOrCreate(['email' => 'autoridad@unap.edu.pe'], [
            'codigo_institucional' => 'AUT001',
            'nombres' => 'Autoridad', 'apellidos' => 'Facultad',
            'password' => Hash::make('Unap2026*'),
            'rol' => RolUsuario::AUTORIDAD,
            'estado_cuenta' => EstadoCuenta::ACTIVA,
            'mfa_habilitado' => true, 'activo' => true, 'activated_at' => now(),
        ]);

        $this->call(EstudiantesDemoSeeder::class);
        $this->call(TutorSistemasSeeder::class);
    }

    // Lunes a sábado, en turno de mañana y de tarde, para poder agendar sin pasos previos.
    private function horarios(Tutor $tutor): void
    {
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
