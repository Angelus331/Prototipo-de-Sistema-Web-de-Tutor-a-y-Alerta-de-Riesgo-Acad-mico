<?php

namespace Tests\Feature;

use App\Models\SimulacionAcademica;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreaDatosTutoria;
use Tests\TestCase;

class SimuladorTest extends TestCase
{
    use CreaDatosTutoria, RefreshDatabase;

    private function calcular(float $notaRegistrada, float $pesoPendiente)
    {
        return $this->postJson('/api/simulador/calcular', [
            'nombre_curso' => 'Curso ficticio',
            'guardar_escenario' => true,
            'unidades' => [
                ['nombre' => 'Unidad 1', 'peso' => 1 - $pesoPendiente, 'nota' => $notaRegistrada],
                ['nombre' => 'Unidad 2', 'peso' => $pesoPendiente, 'nota' => null],
            ],
        ]);
    }

    public function test_guarda_el_escenario_aunque_la_nota_minima_no_quepa_en_la_columna(): void
    {
        Sanctum::actingAs($this->estudiante()->user);

        // (11 - 0) / 0.05 = 220 y (11 - 19.8) / 0.01 = -880.
        $this->calcular(0, 0.05)->assertOk()->assertJsonPath('data.guardado', true)->assertJsonPath('data.nota_minima_restante', 220);
        $this->calcular(20, 0.01)->assertOk()->assertJsonPath('data.guardado', true)->assertJsonPath('data.nota_minima_restante', -880);

        $this->assertSame(2, SimulacionAcademica::count());
        $this->assertSame(2, SimulacionAcademica::whereNull('nota_minima_restante')->count());
    }

    public function test_el_historial_conserva_los_valores_en_cero(): void
    {
        Sanctum::actingAs($this->estudiante()->user);

        // 13.75 * 0.8 = 11: la nota mínima restante es exactamente 0.
        $this->calcular(13.75, 0.2)->assertOk();
        $this->postJson('/api/simulador/calcular', [
            'nombre_curso' => 'Curso sin puntos',
            'guardar_escenario' => true,
            'unidades' => [['nombre' => 'Unidad 1', 'peso' => 1, 'nota' => 0]],
        ])->assertOk();

        $historial = collect($this->getJson('/api/simulador/historial')->assertOk()->json('data.historial'));
        $this->assertEquals(0, $historial->firstWhere('nombre_curso', 'Curso ficticio')['nota_minima_restante']);
        $this->assertNotNull($historial->firstWhere('nombre_curso', 'Curso ficticio')['nota_minima_restante']);
        $this->assertNotNull($historial->firstWhere('nombre_curso', 'Curso sin puntos')['promedio_proyectado']);
    }

    public function test_un_visitante_calcula_pero_no_guarda(): void
    {
        $this->calcular(12, 0.5)->assertOk()->assertJsonPath('data.guardado', false);

        $this->assertSame(0, SimulacionAcademica::count());
    }
}
