<?php

namespace Tests\Feature;

use App\Enums\EstadoCita;
use App\Enums\RolUsuario;
use App\Enums\TipoEspecialista;
use App\Models\Cita;
use App\Models\Tutor;
use App\Notifications\CitaReprogramadaNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreaDatosTutoria;
use Tests\TestCase;

class CitaTest extends TestCase
{
    use CreaDatosTutoria, RefreshDatabase;

    public function test_bienestar_no_recibe_el_motivo_de_citas_psicologicas(): void
    {
        $estudiante = $this->estudiante();
        $psicologo = $this->tutor(TipoEspecialista::PSICOLOGO);
        $psicologica = $this->cita($estudiante, $psicologo, ['tipo_cita' => 'psicologica', 'motivo_consulta' => 'Motivo reservado']);
        $academica = $this->cita($estudiante, $this->tutor(), ['motivo_consulta' => 'Motivo académico']);

        Sanctum::actingAs($this->usuario(RolUsuario::BIENESTAR));
        $respuesta = $this->getJson('/api/citas')->assertOk()->assertDontSee('Motivo reservado');
        $motivos = collect($respuesta->json('data.citas'))->pluck('motivo_consulta', 'cita_id');
        $this->assertNull($motivos[$psicologica->id]);
        $this->assertSame('Motivo académico', $motivos[$academica->id]);

        foreach ([$psicologo->user, $estudiante->user] as $user) {
            Sanctum::actingAs($user);
            $citas = collect($this->getJson('/api/citas')->json('data.citas'))->pluck('motivo_consulta', 'cita_id');
            $this->assertSame('Motivo reservado', $citas[$psicologica->id]);
        }
    }

    private function reprogramar(int $citaId)
    {
        return $this->patchJson("/api/citas/{$citaId}/reprogramar", [
            'fecha' => $this->proximoLunes(),
            'hora_inicio' => '10:00',
            'hora_fin' => '10:30',
        ]);
    }

    public function test_no_se_reprograma_una_cita_cancelada_ni_completada(): void
    {
        $tutor = $this->tutor();
        $this->horario($tutor, $this->proximoLunes(), '08:00', '12:00');
        $estudiante = $this->estudiante();
        Sanctum::actingAs($estudiante->user);

        foreach ([EstadoCita::CANCELADA, EstadoCita::COMPLETADA] as $estado) {
            $cita = $this->cita($estudiante, $tutor, ['estado' => $estado]);

            $this->reprogramar($cita->id)->assertUnprocessable();

            $this->assertSame($estado, $cita->refresh()->estado);
        }
    }

    public function test_se_reprograma_una_cita_confirmada(): void
    {
        $tutor = $this->tutor();
        $this->horario($tutor, $this->proximoLunes(), '08:00', '12:00');
        $estudiante = $this->estudiante();
        Sanctum::actingAs($estudiante->user);

        $this->reprogramar($this->cita($estudiante, $tutor)->id)->assertOk()->assertJsonPath('data.estado', 'reprogramada');
    }

    public function test_un_tutor_reprograma_su_cita_y_avisa_al_estudiante(): void
    {
        Notification::fake();
        $tutor = $this->tutor();
        $this->horario($tutor, $this->proximoLunes(), '08:00', '12:00');
        $estudiante = $this->estudiante();
        $cita = $this->cita($estudiante, $tutor);
        Sanctum::actingAs($tutor->user);

        $this->reprogramar($cita->id)->assertOk()->assertJsonPath('data.estado', 'reprogramada');

        Notification::assertSentTo($estudiante->user, CitaReprogramadaNotification::class);
    }

    public function test_un_tutor_no_puede_cancelar_su_cita(): void
    {
        $tutor = $this->tutor();
        $estudiante = $this->estudiante();
        $cita = $this->cita($estudiante, $tutor);
        Sanctum::actingAs($tutor->user);

        $this->cancelar($cita->id)->assertForbidden();

        $this->assertSame(EstadoCita::CONFIRMADA, $cita->refresh()->estado);
    }

    public function test_no_se_reprograma_una_cita_que_ya_comenzo(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 10:00', 'America/Lima'));
        $tutor = $this->tutor();
        $estudiante = $this->estudiante();
        $cita = $this->cita($estudiante, $tutor, [
            'fecha' => '2026-12-14',
            'hora_inicio' => '09:00',
            'hora_fin' => '09:30',
        ]);
        Sanctum::actingAs($estudiante->user);

        $this->patchJson("/api/citas/{$cita->id}/reprogramar", [
            'fecha' => '2026-12-15',
            'hora_inicio' => '10:00',
            'hora_fin' => '10:30',
        ])->assertUnprocessable()->assertJsonPath('mensaje', 'No se puede reprogramar una cita que ya comenzó.');

        $this->assertSame('2026-12-14', $cita->refresh()->fecha->toDateString());
    }

    public function test_el_listado_calcula_el_estado_visual_y_filtra_sesiones_pendientes(): void
    {
        $tutor = $this->tutor();
        $estudiante = $this->estudiante();
        $this->cita($estudiante, $tutor, [
            'fecha' => now()->subDay()->toDateString(),
            'hora_inicio' => '09:00',
            'hora_fin' => '09:30',
        ]);
        Sanctum::actingAs($tutor->user);

        $this->getJson('/api/citas?estado=pendiente_sesion')
            ->assertOk()
            ->assertJsonCount(1, 'data.citas')
            ->assertJsonPath('data.citas.0.estado_visual', 'finalizada_pendiente')
            ->assertJsonPath('data.citas.0.admite_sesion', true)
            ->assertJsonPath('data.citas.0.puede_reprogramar', false);
    }

    private function cancelar(int $citaId)
    {
        return $this->patchJson("/api/citas/{$citaId}/cancelar", ['motivo_cancelacion' => 'Motivo nuevo']);
    }

    public function test_no_se_cancela_una_cita_cancelada_ni_completada(): void
    {
        $estudiante = $this->estudiante();
        $tutor = $this->tutor();
        Sanctum::actingAs($estudiante->user);

        foreach ([EstadoCita::CANCELADA, EstadoCita::COMPLETADA] as $estado) {
            $cita = $this->cita($estudiante, $tutor, ['estado' => $estado, 'motivo_cancelacion' => 'Motivo original']);

            $this->cancelar($cita->id)->assertUnprocessable();

            $cita->refresh();
            $this->assertSame($estado, $cita->estado);
            $this->assertSame('Motivo original', $cita->motivo_cancelacion);
            $this->assertNull($cita->cancelado_por_user_id);
        }
    }

    public function test_se_cancela_una_cita_confirmada_o_reprogramada(): void
    {
        $estudiante = $this->estudiante();
        $tutor = $this->tutor();
        Sanctum::actingAs($estudiante->user);

        foreach ([EstadoCita::CONFIRMADA, EstadoCita::REPROGRAMADA] as $estado) {
            $cita = $this->cita($estudiante, $tutor, ['estado' => $estado]);

            $this->cancelar($cita->id)->assertOk()->assertJsonPath('data.estado', 'cancelada');

            $this->assertSame($estudiante->user_id, $cita->refresh()->cancelado_por_user_id);
        }
    }

    public function test_un_estudiante_no_puede_cruzar_citas_con_tutores_distintos(): void
    {
        $primero = $this->tutorConDosBloques();
        $segundo = $this->tutorConDosBloques();
        $estudiante = $this->estudiante();
        Sanctum::actingAs($estudiante->user);

        $this->agendar($primero, '08:00', '09:00')->assertCreated();
        $this->agendar($segundo, '08:30', '09:30')
            ->assertUnprocessable()
            ->assertJsonPath('errores.hora_inicio.0', 'El estudiante ya tiene otra cita en ese horario.');
        // Los bloques contiguos no se consideran cruce.
        $this->agendar($segundo, '09:00', '09:30')->assertCreated();

        Sanctum::actingAs($this->usuario(RolUsuario::BIENESTAR));
        $this->postJson('/api/citas', [
            'estudiante_id' => $estudiante->id,
            'tutor_id' => $this->tutorConDosBloques()->id,
            'tipo_cita' => 'academica',
            'fecha' => $this->proximoLunes(),
            'hora_inicio' => '08:15',
            'hora_fin' => '08:45',
        ])->assertUnprocessable()->assertJsonStructure(['errores' => ['hora_inicio']]);

        $this->assertSame(2, Cita::count());
    }

    public function test_no_se_reprograma_sobre_otra_cita_del_estudiante(): void
    {
        $primero = $this->tutorConDosBloques();
        $segundo = $this->tutorConDosBloques();
        $estudiante = $this->estudiante();
        $this->cita($estudiante, $primero, ['hora_inicio' => '15:00', 'hora_fin' => '16:00']);
        $cita = $this->cita($estudiante, $segundo);
        Sanctum::actingAs($estudiante->user);
        $reprogramar = fn (string $inicio, string $fin) => $this->patchJson("/api/citas/{$cita->id}/reprogramar", [
            'fecha' => $this->proximoLunes(), 'hora_inicio' => $inicio, 'hora_fin' => $fin,
        ]);

        $reprogramar('15:30', '16:30')->assertUnprocessable()->assertJsonStructure(['errores' => ['hora_inicio']]);
        // La propia cita no cuenta como cruce.
        $reprogramar('09:15', '09:45')->assertOk();
    }

    public function test_el_tipo_de_cita_corresponde_al_tutor_y_el_tutor_esta_activo(): void
    {
        $academico = $this->tutorConDosBloques();
        $psicologo = $this->tutor(TipoEspecialista::PSICOLOGO);
        $this->horario($psicologo, $this->proximoLunes(), '08:00', '10:00');
        Sanctum::actingAs($this->estudiante()->user);

        $this->agendar($psicologo, '08:00', '08:30')->assertUnprocessable()->assertJsonStructure(['errores' => ['tipo_cita']]);
        $academico->update(['activo' => false]);
        $this->agendar($academico, '08:00', '08:30')->assertUnprocessable()->assertJsonStructure(['errores' => ['tutor_id']]);

        $this->assertSame(0, Cita::count());
    }

    public function test_se_agenda_para_hoy_de_noche_en_hora_de_lima(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 20:00', 'America/Lima'));
        $tutor = $this->tutor();
        $this->horario($tutor, '2026-12-07', '20:00', '22:00');
        Sanctum::actingAs($this->estudiante()->user);

        $this->postJson('/api/citas', [
            'tutor_id' => $tutor->id, 'tipo_cita' => 'academica', 'fecha' => '2026-12-07',
            'hora_inicio' => '21:00', 'hora_fin' => '21:30',
        ])->assertCreated();
    }

    private function tutorConDosBloques(): Tutor
    {
        $tutor = $this->tutor();
        // Se crean en desorden para comprobar que la respuesta los ordena.
        $this->horario($tutor, $this->proximoLunes(), '14:00', '18:00');
        $this->horario($tutor, $this->proximoLunes(), '08:00', '10:00');

        return $tutor;
    }

    private function agendar(Tutor $tutor, string $inicio, string $fin)
    {
        return $this->postJson('/api/citas', [
            'tutor_id' => $tutor->id,
            'tipo_cita' => 'academica',
            'fecha' => $this->proximoLunes(),
            'hora_inicio' => $inicio,
            'hora_fin' => $fin,
        ]);
    }

    public function test_la_disponibilidad_devuelve_todos_los_horarios_del_dia(): void
    {
        $tutor = $this->tutorConDosBloques();
        Sanctum::actingAs($this->estudiante()->user);

        $this->getJson("/api/citas/disponibilidad?tutor_id={$tutor->id}&fecha={$this->proximoLunes()}")
            ->assertOk()
            ->assertJsonPath('data.horarios_atencion', [
                ['hora_inicio' => '08:00', 'hora_fin' => '10:00'],
                ['hora_inicio' => '14:00', 'hora_fin' => '18:00'],
            ])
            ->assertJsonPath('data.horario_atencion.hora_inicio', '08:00');
    }

    public function test_se_agenda_en_cualquier_bloque_pero_no_fuera_de_ellos(): void
    {
        $tutor = $this->tutorConDosBloques();
        Sanctum::actingAs($this->estudiante()->user);

        $this->agendar($tutor, '08:30', '09:00')->assertCreated();
        $this->agendar($tutor, '15:00', '15:30')->assertCreated();
        $this->agendar($tutor, '11:00', '11:30')->assertUnprocessable();
        $this->agendar($tutor, '09:30', '14:30')->assertUnprocessable();
    }

    public function test_una_cita_completada_sigue_ocupando_su_bloque(): void
    {
        $tutor = $this->tutorConDosBloques();
        $this->cita($this->estudiante(), $tutor, ['estado' => 'completada']);
        Sanctum::actingAs($this->estudiante()->user);

        $this->getJson("/api/citas/disponibilidad?tutor_id={$tutor->id}&fecha={$this->proximoLunes()}")
            ->assertJsonCount(1, 'data.bloques_ocupados');
        $this->agendar($tutor, '09:00', '09:30')->assertUnprocessable();
    }
}
