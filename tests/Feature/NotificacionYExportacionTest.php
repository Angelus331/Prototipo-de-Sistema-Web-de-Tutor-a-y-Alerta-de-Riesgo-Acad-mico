<?php

namespace Tests\Feature;

use App\Enums\RolUsuario;
use App\Models\NotificacionSistema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreaDatosTutoria;
use Tests\TestCase;

class NotificacionYExportacionTest extends TestCase
{
    use CreaDatosTutoria, RefreshDatabase;

    public function test_usuario_consulta_y_marca_sus_notificaciones_como_leidas(): void
    {
        $user = $this->usuario(RolUsuario::ESTUDIANTE);
        $notif = NotificacionSistema::create([
            'user_id' => $user->id,
            'tipo' => 'alerta_riesgo',
            'titulo' => 'Alerta de prueba',
            'mensaje' => 'Detalle de alerta.',
        ]);

        Sanctum::actingAs($user);
        $this->getJson('/api/notificaciones')
            ->assertOk()
            ->assertJsonPath('data.no_leidas', 1)
            ->assertJsonCount(1, 'data.notificaciones');

        $this->patchJson("/api/notificaciones/{$notif->id}/leer")->assertOk();
        $this->getJson('/api/notificaciones')->assertOk()->assertJsonPath('data.no_leidas', 0);
    }

    public function test_autoridad_puede_exportar_reporte_en_csv(): void
    {
        Notification::fake();
        $this->escuela();
        $this->tutor();
        Sanctum::actingAs($this->usuario(RolUsuario::BIENESTAR));

        $this->postJson('/api/riesgo/cargas', [
            'semestre' => '2026-II',
            'csv_texto' => "codigo_estudiante,nombres,apellidos,email,escuela_codigo,promedio_nota,porcentaje_asistencia\n210001,Ana,Demo,210001@unap.edu.pe,SIS,07,90",
        ])->assertOk();

        Sanctum::actingAs($this->usuario(RolUsuario::AUTORIDAD));
        $response = $this->get('/api/reportes/riesgo/exportar?semestre=2026-II');
        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('Ingeniería de Sistemas', $response->streamedContent());
    }

    public function test_bienestar_consulta_auditoria_y_tutor_no_registra_sesion_futura(): void
    {
        $tutor = $this->tutor();
        $estudiante = $this->estudiante();
        $this->asignacion($estudiante, $tutor);

        Sanctum::actingAs($tutor->user);
        $this->postJson('/api/tutor/sesiones', [
            'estudiante_id' => $estudiante->id,
            'fecha_sesion' => now()->addDays(2)->toDateString(),
            'observaciones' => 'Intento de sesión futura.',
        ])->assertUnprocessable()->assertJsonStructure(['errores' => ['fecha_sesion']]);

        Sanctum::actingAs($this->usuario(RolUsuario::BIENESTAR));
        $this->getJson('/api/admin/auditoria')->assertOk()->assertJsonStructure(['data' => ['eventos']]);
    }

    public function test_simulador_historial_incluye_unidades_para_reabrir(): void
    {
        Sanctum::actingAs($this->estudiante()->user);

        $this->postJson('/api/simulador/calcular', [
            'nombre_curso' => 'Cálculo I',
            'guardar_escenario' => true,
            'unidades' => [
                ['nombre' => 'Parcial 1', 'peso' => 0.5, 'nota' => 10],
                ['nombre' => 'Parcial 2', 'peso' => 0.5, 'nota' => null],
            ],
        ])->assertOk();

        $this->getJson('/api/simulador/historial')
            ->assertOk()
            ->assertJsonCount(2, 'data.historial.0.unidades')
            ->assertJsonPath('data.historial.0.unidades.0.nombre', 'Parcial 1');
    }
}
