<?php

namespace Tests\Feature;

use App\Enums\EstadoCita;
use App\Enums\NivelRiesgo;
use App\Enums\RolUsuario;
use App\Enums\TipoEspecialista;
use App\Models\AsignacionTutoria;
use App\Models\CargaMasiva;
use App\Models\Estudiante;
use App\Models\EvaluacionRiesgo;
use App\Models\SesionTutoria;
use App\Models\Tutor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreaDatosTutoria;
use Tests\TestCase;

class TutorTest extends TestCase
{
    use CreaDatosTutoria, RefreshDatabase;

    private function evaluar(Estudiante $estudiante, NivelRiesgo $nivel): void
    {
        $carga = CargaMasiva::create([
            'subido_por_user_id' => $estudiante->user_id,
            'semestre' => '2026-II',
            'nombre_archivo' => 'prueba.csv',
            'estado' => 'completada',
        ]);
        EvaluacionRiesgo::create([
            'carga_id' => $carga->id,
            'estudiante_id' => $estudiante->id,
            'semestre' => '2026-II',
            'promedio_nota' => 10,
            'porcentaje_asistencia' => 80,
            'nivel_riesgo' => $nivel,
        ]);
    }

    public function test_el_filtro_por_nivel_de_riesgo_devuelve_las_coincidencias(): void
    {
        $tutor = $this->tutor();
        $alto = $this->estudiante();
        $medio = $this->estudiante();
        foreach ([[$alto, NivelRiesgo::ALTO], [$medio, NivelRiesgo::MEDIO]] as [$estudiante, $nivel]) {
            $this->asignacion($estudiante, $tutor);
            $this->evaluar($estudiante, $nivel);
        }
        Sanctum::actingAs($tutor->user);

        $this->getJson('/api/tutor/estudiantes?nivel_riesgo=alto')
            ->assertOk()
            ->assertJsonCount(1, 'data.estudiantes')
            ->assertJsonPath('data.estudiantes.0.estudiante_id', $alto->id);

        $this->getJson('/api/tutor/estudiantes')->assertJsonCount(2, 'data.estudiantes');
    }

    private function registrarSesion(Tutor $tutor, Estudiante $estudiante, ?int $citaId)
    {
        Sanctum::actingAs($tutor->user);

        return $this->postJson('/api/tutor/sesiones', [
            'estudiante_id' => $estudiante->id,
            'cita_id' => $citaId,
            'fecha_sesion' => now()->toDateString(),
            'observaciones' => 'Observación ficticia.',
        ]);
    }

    public function test_registrar_una_sesion_completa_la_cita(): void
    {
        $tutor = $this->tutor();
        $estudiante = $this->estudiante();
        $this->asignacion($estudiante, $tutor);
        $cita = $this->cita($estudiante, $tutor, ['estado' => 'reprogramada']);

        $this->registrarSesion($tutor, $estudiante, $cita->id)->assertCreated();

        $this->assertSame(EstadoCita::COMPLETADA, $cita->refresh()->estado);
    }

    public function test_se_puede_registrar_una_sesion_sin_cita(): void
    {
        $tutor = $this->tutor();
        $estudiante = $this->estudiante();
        $this->asignacion($estudiante, $tutor);

        $this->registrarSesion($tutor, $estudiante, null)->assertCreated();
    }

    public function test_no_se_completa_una_cita_ajena_cancelada_o_ya_completada(): void
    {
        $tutor = $this->tutor();
        $estudiante = $this->estudiante();
        $this->asignacion($estudiante, $tutor);
        $citas = [
            $this->cita($estudiante, $this->tutor()),
            $this->cita($this->estudiante(), $tutor),
            $this->cita($estudiante, $tutor, ['estado' => 'cancelada']),
            $this->cita($estudiante, $tutor, ['estado' => 'completada']),
        ];

        foreach ($citas as $cita) {
            $estadoPrevio = $cita->estado;
            $this->registrarSesion($tutor, $estudiante, $cita->id)->assertUnprocessable()->assertJsonStructure(['errores' => ['cita_id']]);
            $this->assertSame($estadoPrevio, $cita->refresh()->estado);
        }

        $this->assertSame(0, SesionTutoria::count());
    }

    private function reasignar(AsignacionTutoria $asignacion, Tutor $nuevo)
    {
        Sanctum::actingAs($this->usuario(RolUsuario::BIENESTAR));

        return $this->postJson("/api/asignaciones/{$asignacion->id}/reasignar", [
            'nuevo_tutor_id' => $nuevo->id,
            'motivo_reasignacion' => 'Prueba',
        ]);
    }

    public function test_reasigna_a_un_tutor_academico_con_cupo(): void
    {
        $asignacion = $this->asignacion($this->estudiante(), $this->tutor());
        $nuevo = $this->tutor(capacidad: 1);

        $this->reasignar($asignacion, $nuevo)->assertOk();

        $this->assertSame(1, $nuevo->asignaciones()->where('estado', 'activa')->count());
    }

    public function test_solo_se_reasigna_una_asignacion_activa(): void
    {
        $estudiante = $this->estudiante();
        $asignacion = $this->asignacion($estudiante, $this->tutor());
        $this->reasignar($asignacion, $this->tutor())->assertOk();

        foreach (['reasignada', 'cerrada'] as $estado) {
            $asignacion->update(['estado' => $estado]);

            $this->reasignar($asignacion, $this->tutor())
                ->assertUnprocessable()
                ->assertJsonStructure(['errores' => ['asignacion']]);

            $this->assertSame($estado, $asignacion->refresh()->estado->value);
        }

        $this->assertSame(2, AsignacionTutoria::where('estudiante_id', $estudiante->id)->count());
        $this->assertSame(1, AsignacionTutoria::where('estudiante_id', $estudiante->id)->where('estado', 'activa')->count());
    }

    public function test_no_reasigna_a_un_tutor_sin_cupo(): void
    {
        $asignacion = $this->asignacion($this->estudiante(), $this->tutor());
        $lleno = $this->tutor(capacidad: 1);
        $this->asignacion($this->estudiante(), $lleno);

        $this->reasignar($asignacion, $lleno)->assertUnprocessable()->assertJsonStructure(['errores' => ['nuevo_tutor_id']]);

        $this->assertDatabaseHas('asignaciones_tutoria', ['id' => $asignacion->id, 'estado' => 'activa']);
    }

    public function test_no_reasigna_a_un_psicologo(): void
    {
        $asignacion = $this->asignacion($this->estudiante(), $this->tutor());

        $this->reasignar($asignacion, $this->tutor(TipoEspecialista::PSICOLOGO))
            ->assertUnprocessable()
            ->assertJsonStructure(['errores' => ['nuevo_tutor_id']]);

        $this->assertDatabaseHas('asignaciones_tutoria', ['id' => $asignacion->id, 'estado' => 'activa']);
    }
}
