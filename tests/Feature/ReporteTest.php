<?php

namespace Tests\Feature;

use App\Enums\EstadoCargaMasiva;
use App\Enums\RolUsuario;
use App\Models\CargaMasiva;
use App\Models\EscuelaProfesional;
use App\Services\CargaMasivaService;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\Concerns\CreaDatosTutoria;
use Tests\TestCase;

class ReporteTest extends TestCase
{
    use CreaDatosTutoria, RefreshDatabase;

    private const ALTO = '210001,Ana,Ficticia,210001@unap.edu.pe,SIS,7,90';

    private const MEDIO = '210002,Luis,Prueba,210002@unap.edu.pe,SIS,10,90';

    private const BAJO = '210003,Rosa,Demo,210003@unap.edu.pe,SIS,16,95';

    // Repite un código que ya existe, con otro correo.
    private const CONFLICTIVA = '210001,Ana,Ficticia,otro.correo@unap.edu.pe,SIS,10,90';

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->escuela();
        $this->tutor();
        Sanctum::actingAs($this->usuario(RolUsuario::BIENESTAR));
    }

    private function cargar(array $filas, string $semestre = '2026-II')
    {
        return $this->postJson('/api/riesgo/cargas', [
            'semestre' => $semestre,
            'csv_texto' => implode("\n", ['codigo_estudiante,nombres,apellidos,email,escuela_codigo,promedio_nota,porcentaje_asistencia', ...$filas]),
        ]);
    }

    private function reporte(string $semestre = '2026-II'): array
    {
        return $this->getJson('/api/reportes/riesgo?semestre='.$semestre)->assertOk()->json('data');
    }

    private function assertReporte(int $evaluados, int $enRiesgo, string $semestre = '2026-II'): array
    {
        $reporte = $this->reporte($semestre);
        $this->assertSame($evaluados, $reporte['kpis']['total_evaluados']);
        $this->assertSame($enRiesgo, $reporte['kpis']['total_en_riesgo']);

        foreach (['por_escuela', 'por_facultad'] as $grupo) {
            $filas = collect($reporte[$grupo]);
            $this->assertSame($enRiesgo, $filas->sum('alto') + $filas->sum('medio'), $grupo);
            $this->assertSame($evaluados, $filas->sum('alto') + $filas->sum('medio') + $filas->sum('bajo'), $grupo);
        }

        return $reporte;
    }

    public function test_indicadores_y_graficos_coinciden_en_los_tres_pasos(): void
    {
        $correctas = [self::ALTO, self::MEDIO, self::BAJO];

        // 1) La fila conflictiva se rechaza y la carga termina.
        $this->cargar([...$correctas, self::CONFLICTIVA])->assertOk()
            ->assertJsonPath('data.resumen.total_validos', 3)
            ->assertJsonPath('data.resumen.total_rechazados', 1)
            ->assertJsonPath('data.resumen.medio', 1)
            ->assertJsonPath('data.registros_rechazados.0.fila', 5)
            ->assertJsonPath('data.asignaciones_automaticas_creadas', 2)
            ->assertJsonPath('data.alertas_enviadas', 2);
        $this->assertReporte(3, 2);

        // 2) Archivo corregido y 3) el mismo archivo otra vez: reemplazan, no suman.
        foreach ([2, 3] as $paso) {
            $this->cargar($correctas)->assertOk();
            $reporte = $this->assertReporte(3, 2);
            $this->assertEquals(66.7, $reporte['kpis']['porcentaje_riesgo'], "paso {$paso}");
            $this->assertEquals(100, $reporte['kpis']['tasa_cobertura_tutorial'], "paso {$paso}");
        }
    }

    public function test_un_error_general_marca_la_carga_como_fallida_y_no_cambia_el_reporte(): void
    {
        $this->cargar([self::ALTO, self::BAJO])->assertOk();

        $this->mock(Dispatcher::class)->shouldReceive('send')->andThrow(new RuntimeException('Servicio no disponible'));
        $this->cargar([self::BAJO, self::MEDIO])->assertStatus(500);

        $carga = CargaMasiva::latest('id')->first();
        $this->assertSame(EstadoCargaMasiva::FALLIDA, $carga->estado);
        $this->assertSame(2, $carga->total_filas);
        $this->assertReporte(2, 1);
    }

    public function test_cada_carga_reemplaza_solo_las_escuelas_que_incluye(): void
    {
        EscuelaProfesional::create(['codigo_escuela' => 'EST', 'facultad' => 'Facultad Ficticia', 'nombre' => 'Estadística']);
        $estadistica = '220001,Eva,Ficticia,220001@unap.edu.pe,EST,7,60';

        $this->cargar([self::ALTO, self::MEDIO, $estadistica])->assertOk();
        // Sistemas ahora no tiene a nadie en riesgo; Estadística no se vuelve a subir.
        $this->cargar([self::BAJO])->assertOk();

        $reporte = $this->assertReporte(2, 1);
        $escuelas = collect($reporte['por_escuela'])->keyBy('escuela');
        $this->assertSame(0, $escuelas['Ingeniería de Sistemas']['alto']);
        $this->assertSame(1, $escuelas['Estadística']['alto']);
        // Solo cuenta el estudiante de Estadística, que no tiene tutor en su escuela.
        $this->assertEquals(0, $reporte['kpis']['tasa_cobertura_tutorial']);
    }

    public function test_sin_semestre_suma_las_evaluaciones_de_cada_semestre(): void
    {
        $this->cargar([self::ALTO, self::BAJO], '2026-I')->assertOk();
        $this->cargar([self::ALTO, self::BAJO])->assertOk();

        $this->assertReporte(2, 1, '2026-I');
        $reporte = $this->assertReporte(4, 2, '');
        $this->assertCount(1, $reporte['por_escuela']);
    }

    public function test_rechaza_formulas_csv_y_campos_fuera_de_limite(): void
    {
        $this->cargar([
            '210010,=2+2,Ficticia,210010@unap.edu.pe,SIS,10,90',
            '210011,+SUM(A1),Ficticia,210011@unap.edu.pe,SIS,10,90',
            '210012,-2+3,Ficticia,210012@unap.edu.pe,SIS,10,90',
            '210013,@cmd,Ficticia,210013@unap.edu.pe,SIS,10,90',
            '210014,'.str_repeat('A', 101).',Ficticia,210014@unap.edu.pe,SIS,10,90',
        ])
            ->assertOk()
            ->assertJsonPath('data.resumen.total_validos', 0)
            ->assertJsonPath('data.resumen.total_rechazados', 5)
            ->assertJsonPath('data.registros_rechazados.0.error', 'Valor potencialmente inseguro en CSV.')
            ->assertJsonPath('data.registros_rechazados.1.error', 'Valor potencialmente inseguro en CSV.')
            ->assertJsonPath('data.registros_rechazados.2.error', 'Valor potencialmente inseguro en CSV.')
            ->assertJsonPath('data.registros_rechazados.3.error', 'Valor potencialmente inseguro en CSV.')
            ->assertJsonPath('data.registros_rechazados.4.error', 'El campo nombres excede 100 caracteres.');

        $filaConControl = [
            'codigo_estudiante' => '210015',
            'nombres' => "Ana\x00Ficticia",
            'apellidos' => 'Ficticia',
            'email' => '210015@unap.edu.pe',
            'escuela_codigo' => 'SIS',
            'promedio_nota' => '10',
            'porcentaje_asistencia' => '90',
        ];
        $this->assertSame(
            'El campo contiene caracteres de control no permitidos.',
            app(CargaMasivaService::class)->validarFila($filaConControl)
        );
    }
}
