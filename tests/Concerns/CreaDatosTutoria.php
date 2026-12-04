<?php

namespace Tests\Concerns;

use App\Enums\RolUsuario;
use App\Enums\TipoEspecialista;
use App\Models\AsignacionTutoria;
use App\Models\Cita;
use App\Models\EscuelaProfesional;
use App\Models\Estudiante;
use App\Models\HorarioTutor;
use App\Models\Tutor;
use App\Models\User;

trait CreaDatosTutoria
{
    private function usuario(RolUsuario $rol, array $atributos = []): User
    {
        return User::factory()->create(['rol' => $rol, ...$atributos]);
    }

    private function escuela(): EscuelaProfesional
    {
        return EscuelaProfesional::firstOrCreate(
            ['codigo_escuela' => 'SIS'],
            ['facultad' => 'Facultad Ficticia', 'nombre' => 'Ingeniería de Sistemas']
        );
    }

    private function tutor(TipoEspecialista $tipo = TipoEspecialista::ACADEMICO, int $capacidad = 15): Tutor
    {
        return Tutor::create([
            'user_id' => $this->usuario(RolUsuario::TUTOR)->id,
            'escuela_id' => $this->escuela()->id,
            'tipo_especialista' => $tipo,
            'capacidad_maxima' => $capacidad,
            'activo' => true,
        ]);
    }

    private function estudiante(): Estudiante
    {
        $user = $this->usuario(RolUsuario::ESTUDIANTE);

        return Estudiante::create([
            'user_id' => $user->id,
            'codigo_estudiante' => str_pad((string) $user->id, 6, '0', STR_PAD_LEFT),
            'escuela_id' => $this->escuela()->id,
        ]);
    }

    private function asignacion(Estudiante $estudiante, Tutor $tutor): AsignacionTutoria
    {
        return AsignacionTutoria::create([
            'estudiante_id' => $estudiante->id,
            'tutor_id' => $tutor->id,
            'semestre' => '2026-II',
            'origen' => 'manual',
            'estado' => 'activa',
            'asignado_en' => now(),
        ]);
    }

    private function horario(Tutor $tutor, string $fecha, string $inicio, string $fin): HorarioTutor
    {
        return HorarioTutor::create([
            'tutor_id' => $tutor->id,
            'dia_semana' => (int) date('N', strtotime($fecha)),
            'hora_inicio' => $inicio,
            'hora_fin' => $fin,
            'activo' => true,
        ]);
    }

    private function cita(Estudiante $estudiante, Tutor $tutor, array $atributos = []): Cita
    {
        return Cita::create([
            'estudiante_id' => $estudiante->id,
            'tutor_id' => $tutor->id,
            'tipo_cita' => 'academica',
            'fecha' => $this->proximoLunes(),
            'hora_inicio' => '09:00',
            'hora_fin' => '09:30',
            'estado' => 'confirmada',
            ...$atributos,
        ]);
    }

    private function proximoLunes(): string
    {
        return now()->next('Monday')->toDateString();
    }
}
