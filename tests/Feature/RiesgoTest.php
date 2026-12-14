<?php

namespace Tests\Feature;

use App\Enums\RolUsuario;
use App\Models\NotificacionSistema;
use App\Models\User;
use App\Notifications\AlertaRiesgoNotification;
use App\Services\RiskService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreaDatosTutoria;
use Tests\TestCase;

class RiesgoTest extends TestCase
{
    use CreaDatosTutoria, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->escuela();
        Sanctum::actingAs($this->usuario(RolUsuario::BIENESTAR));
    }

    public function test_cp01_carga_valida_asigna_tutor_y_envia_notificaciones_reales(): void
    {
        $tutor = $this->tutor();

        $csv = implode("\n", [
            'codigo_estudiante,nombres,apellidos,email,escuela_codigo,promedio_nota,porcentaje_asistencia',
            '202101,Ana,Quispe,202101@unap.edu.pe,SIS,14.5,90',
            '202102,Luis,Mamani,202102@unap.edu.pe,SIS,08.0,80',
            '202103,Rosa,Condori,202103@unap.edu.pe,SIS,10.5,75',
        ]);

        $this->postJson('/api/riesgo/cargas', ['semestre' => '2026-II', 'csv_texto' => $csv])
            ->assertOk()
            ->assertJsonPath('data.resumen.total_validos', 3)
            ->assertJsonPath('data.resumen.total_rechazados', 0)
            ->assertJsonPath('data.resumen.bajo', 1)
            ->assertJsonPath('data.resumen.medio', 2)
            ->assertJsonPath('data.asignaciones_automaticas_creadas', 2)
            ->assertJsonPath('data.alertas_enviadas', 2);

        $estRiesgo = User::where('email', '202102@unap.edu.pe')->firstOrFail();
        Notification::assertSentTo($estRiesgo, AlertaRiesgoNotification::class);
        Notification::assertSentTo($tutor->user, AlertaRiesgoNotification::class);

        // Notificaciones persistidas en BD: 2 estudiantes + 2 avisos al tutor asignado
        $this->assertSame(4, NotificacionSistema::count());
    }

    public function test_cp02_rechaza_datos_invalidos_y_soporta_separador_punto_y_coma(): void
    {
        $this->tutor();

        $csv = implode("\n", [
            'codigo_estudiante;nombres;apellidos;email;escuela_codigo;promedio_nota;porcentaje_asistencia',
            '202201;Jorge;Huanca;202201@unap.edu.pe;SIS;25.0;90',
            '202202;Elena;Chura;202202@unap.edu.pe;SIS;15.0;150',
            '202203;Pedro;Lima;202203@unap.edu.pe;SIS;ABC;90',
            'ABC12;Maria;Cruz;abc12@unap.edu.pe;SIS;09.0;70',
        ]);

        $this->postJson('/api/riesgo/cargas', ['semestre' => '2026-II', 'csv_texto' => $csv])
            ->assertOk()
            ->assertJsonPath('data.resumen.total_validos', 0)
            ->assertJsonPath('data.resumen.total_rechazados', 4)
            ->assertJsonPath('data.alertas_enviadas', 0);

        $this->assertSame(0, NotificacionSistema::count());
        Notification::assertNothingSent();
    }

    public function test_las_etiquetas_distinguen_riesgo_medio_de_critico(): void
    {
        $medio = app(RiskService::class)->calcular(10, 80);
        $this->assertSame(['Nota baja (10.00)', 'Asistencia baja (80.00%)'], $medio['motivos_json']);

        $critico = app(RiskService::class)->calcular(7, 60);
        $this->assertSame(['Nota crítica (7.00)', 'Asistencia crítica (60.00%)'], $critico['motivos_json']);
    }

    public function test_cp03_valores_limite_11_y_85_no_disparan_falsas_alertas(): void
    {
        $this->tutor();

        $csv = implode("\n", [
            'codigo_estudiante,nombres,apellidos,email,escuela_codigo,promedio_nota,porcentaje_asistencia',
            '202301,Marco,Perez,202301@unap.edu.pe,SIS,11.0,85',
        ]);

        $this->postJson('/api/riesgo/cargas', ['semestre' => '2026-II', 'csv_texto' => $csv])
            ->assertOk()
            ->assertJsonPath('data.resumen.bajo', 1)
            ->assertJsonPath('data.resumen.total_aprobados_omitidos', 1)
            ->assertJsonPath('data.alertas_enviadas', 0);

        $this->assertSame(0, NotificacionSistema::count());
        Notification::assertNothingSent();
    }
}
