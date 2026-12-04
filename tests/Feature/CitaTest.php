<?php

namespace Tests\Feature;

use App\Enums\EstadoCita;
use App\Enums\RolUsuario;
use App\Enums\TipoEspecialista;
use App\Models\Tutor;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
