<?php

namespace Tests\Unit;

use App\Enums\NivelRiesgo;
use App\Services\RiskService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiskServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_evalua_valores_limite_y_niveles_de_riesgo(): void
    {
        $service = new RiskService;

        // Valor límite exacto (11.0 y 85.0): riesgo bajo (regular)
        $this->assertSame(NivelRiesgo::BAJO, $service->calcular(11.0, 85.0)['nivel_riesgo']);

        // Riesgo medio por nota o por asistencia
        $this->assertSame(NivelRiesgo::MEDIO, $service->calcular(10.5, 90.0)['nivel_riesgo']);
        $this->assertSame(NivelRiesgo::MEDIO, $service->calcular(14.0, 80.0)['nivel_riesgo']);

        // Riesgo alto (crítico)
        $this->assertSame(NivelRiesgo::ALTO, $service->calcular(7.5, 90.0)['nivel_riesgo']);
        $this->assertSame(NivelRiesgo::ALTO, $service->calcular(14.0, 65.0)['nivel_riesgo']);
    }
}
