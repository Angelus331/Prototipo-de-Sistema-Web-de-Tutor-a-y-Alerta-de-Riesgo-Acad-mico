<?php

namespace Tests\Feature;

use App\Enums\EstadoCuenta;
use App\Enums\NivelRiesgo;
use App\Enums\RolUsuario;
use App\Models\User;
use App\Services\RiskService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ConfiguracionTest extends TestCase
{
    use RefreshDatabase;

    private function actuarComo(RolUsuario $rol): void
    {
        Sanctum::actingAs(User::create([
            'nombres' => 'Prueba',
            'apellidos' => 'Ficticia',
            'email' => $rol->value.'@unap.edu.pe',
            'password' => 'ClaveDePrueba*',
            'rol' => $rol,
            'estado_cuenta' => EstadoCuenta::ACTIVA,
            'activo' => true,
        ]));
    }

    public function test_devuelve_los_valores_de_config_si_la_tabla_esta_vacia(): void
    {
        $this->actuarComo(RolUsuario::BIENESTAR);

        $this->getJson('/api/admin/configuraciones')
            ->assertOk()
            ->assertJsonPath('data.configuraciones.nota_umbral_riesgo', 11)
            ->assertJsonPath('data.configuraciones.nota_umbral_critico', 8)
            ->assertJsonPath('data.configuraciones.asistencia_umbral_riesgo', 85)
            ->assertJsonPath('data.configuraciones.asistencia_umbral_critico', 70);
    }

    public function test_los_valores_guardados_tienen_prioridad_sobre_config(): void
    {
        $this->actuarComo(RolUsuario::BIENESTAR);

        $this->putJson('/api/admin/configuraciones', ['nota_umbral_riesgo' => 13.5])->assertOk();

        $this->getJson('/api/admin/configuraciones')
            ->assertJsonPath('data.configuraciones.nota_umbral_riesgo', 13.5)
            ->assertJsonPath('data.configuraciones.nota_umbral_critico', 8);
    }

    public function test_rechaza_umbrales_criticos_mayores_que_los_de_riesgo(): void
    {
        $this->actuarComo(RolUsuario::BIENESTAR);

        $this->putJson('/api/admin/configuraciones', [
            'nota_umbral_riesgo' => 10,
            'nota_umbral_critico' => 12,
            'asistencia_umbral_riesgo' => 80,
            'asistencia_umbral_critico' => 90,
        ])->assertUnprocessable()->assertJsonStructure([
            'errores' => ['nota_umbral_critico', 'asistencia_umbral_critico'],
        ]);

        $this->assertDatabaseMissing('configuraciones_sistema', ['clave' => 'nota_umbral_riesgo']);
        $this->assertDatabaseMissing('configuraciones_sistema', ['clave' => 'asistencia_umbral_riesgo']);
    }

    public function test_el_calculo_de_riesgo_usa_el_umbral_guardado(): void
    {
        $this->assertSame(NivelRiesgo::BAJO, app(RiskService::class)->calcular(12, 90)['nivel_riesgo']);

        $this->actuarComo(RolUsuario::BIENESTAR);
        $this->putJson('/api/admin/configuraciones', ['nota_umbral_riesgo' => 13])->assertOk();

        $this->assertSame(NivelRiesgo::MEDIO, app(RiskService::class)->calcular(12, 90)['nivel_riesgo']);
    }

    public function test_otro_rol_no_puede_leer_la_configuracion(): void
    {
        $this->actuarComo(RolUsuario::AUTORIDAD);

        $this->getJson('/api/admin/configuraciones')->assertForbidden();
    }
}
