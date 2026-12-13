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
use Illuminate\Support\Facades\Notification;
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
        $cita = $this->cita($estudiante, $tutor, [
            'estado' => 'reprogramada',
            'fecha' => now()->subDay()->toDateString(),
        ]);

        $this->registrarSesion($tutor, $estudiante, $cita->id)->assertCreated();

        $this->assertSame(EstadoCita::COMPLETADA, $cita->refresh()->estado);
    }

    public function test_se_registra_la_no_asistencia_sin_observaciones(): void
    {
        $tutor = $this->tutor();
        $estudiante = $this->estudiante();
        $this->asignacion($estudiante, $tutor);
        $cita = $this->cita($estudiante, $tutor, ['fecha' => now()->subDay()->toDateString()]);

        Sanctum::actingAs($tutor->user);
        $this->postJson('/api/tutor/sesiones', [
            'estudiante_id' => $estudiante->id,
            'cita_id' => $cita->id,
            'fecha_sesion' => now()->toDateString(),
            'resultado' => 'no_asistio',
        ])->assertCreated()->assertJsonPath('data.resultado', 'no_asistio');

        $this->assertSame(EstadoCita::COMPLETADA, $cita->refresh()->estado);
        $this->assertSame('no_asistio', SesionTutoria::first()->resultado->value);

        $this->getJson('/api/tutor/sesiones?estudiante_id='.$estudiante->id)
            ->assertOk()
            ->assertJsonPath('data.historial.0.resultado', 'no_asistio')
            ->assertJsonPath('data.historial.0.observaciones', null)
            ->assertJsonPath('data.historial.0.compromisos', null);

        $this->getJson('/api/citas')
            ->assertOk()
            ->assertJsonPath('data.citas.0.estado_visual', 'no_asistio');
    }

    public function test_no_se_registra_una_sesion_antes_de_la_hora_de_inicio(): void
    {
        $tutor = $this->tutor();
        $estudiante = $this->estudiante();
        $this->asignacion($estudiante, $tutor);
        $cita = $this->cita($estudiante, $tutor);

        Sanctum::actingAs($tutor->user);
        $this->postJson('/api/tutor/sesiones', [
            'estudiante_id' => $estudiante->id,
            'cita_id' => $cita->id,
            'fecha_sesion' => now()->toDateString(),
            'observaciones' => 'Observación ficticia.',
        ])->assertUnprocessable()->assertJsonStructure(['errores' => ['cita_id']]);

        $this->assertSame(EstadoCita::CONFIRMADA, $cita->refresh()->estado);
        $this->assertSame(0, SesionTutoria::count());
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

    private function crearTutor(array $horarios)
    {
        Sanctum::actingAs($this->usuario(RolUsuario::BIENESTAR));

        return $this->postJson('/api/admin/tutores', [
            'nombres' => 'Ana', 'apellidos' => 'Ficticia', 'email' => 'ana.ficticia@unap.edu.pe',
            'tipo_especialista' => 'psicologo', 'horarios' => $horarios,
        ]);
    }

    private function bloque(string $inicio, string $fin, int $dia = 1): array
    {
        return ['dia_semana' => $dia, 'hora_inicio' => $inicio, 'hora_fin' => $fin];
    }

    public function test_un_tutor_nuevo_sin_horarios_recibe_el_horario_institucional_por_defecto(): void
    {
        Notification::fake();

        Sanctum::actingAs($this->usuario(RolUsuario::BIENESTAR));

        $this->postJson('/api/admin/tutores', [
            'nombres' => 'Ana', 'apellidos' => 'Ficticia', 'email' => 'ana.ficticia@unap.edu.pe',
            'tipo_especialista' => 'psicologo',
        ])->assertCreated();

        $tutor = Tutor::whereHas('user', fn ($q) => $q->where('email', 'ana.ficticia@unap.edu.pe'))->firstOrFail();

        $this->assertCount(10, $tutor->horarios);
        $this->assertSame([1, 2, 3, 4, 5], $tutor->horarios->pluck('dia_semana')->map(fn ($d) => (int) $d)->unique()->sort()->values()->all());
        $this->assertSame(['08:30', '12:00', '14:00', '17:00'], $tutor->horarios
            ->flatMap(fn ($h) => [substr($h->hora_inicio, 0, 5), substr($h->hora_fin, 0, 5)])
            ->unique()
            ->sort()
            ->values()
            ->all());
    }

    public function test_no_se_crea_un_tutor_con_horarios_incoherentes(): void
    {
        Notification::fake();

        $this->crearTutor([$this->bloque('10:00', '09:00'), $this->bloque('11:00', '11:00', 2)])
            ->assertUnprocessable()
            ->assertJsonStructure(['errores' => ['horarios.0.hora_fin', 'horarios.1.hora_fin']]);
        $this->crearTutor([$this->bloque('08:00', '10:00'), $this->bloque('09:00', '11:00')])
            ->assertUnprocessable()
            ->assertJsonStructure(['errores' => ['horarios.1.hora_inicio']]);

        $this->assertDatabaseMissing('users', ['email' => 'ana.ficticia@unap.edu.pe']);
        Notification::assertNothingSent();
    }

    public function test_se_crea_un_tutor_con_bloques_contiguos_o_en_dias_distintos(): void
    {
        Notification::fake();

        $this->crearTutor([$this->bloque('08:00', '10:00'), $this->bloque('10:00', '12:00'), $this->bloque('08:00', '10:00', 2)])
            ->assertCreated();
    }

    public function test_el_listado_incluye_horarios_y_solo_bienestar_ve_el_estado_de_la_cuenta(): void
    {
        $tutor = $this->tutor();
        $this->horario($tutor, $this->proximoLunes(), '14:00', '18:00');
        $this->horario($tutor, $this->proximoLunes(), '08:00', '10:00');

        Sanctum::actingAs($this->usuario(RolUsuario::BIENESTAR));
        $this->getJson('/api/tutores')->assertOk()
            ->assertJsonPath('data.tutores.0.horarios.0', $this->bloque('08:00', '10:00'))
            ->assertJsonPath('data.tutores.0.estado_cuenta', 'activa');

        Sanctum::actingAs($this->estudiante()->user);
        $this->getJson('/api/tutores')->assertOk()
            ->assertJsonCount(2, 'data.tutores.0.horarios')
            ->assertJsonMissingPath('data.tutores.0.estado_cuenta');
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
