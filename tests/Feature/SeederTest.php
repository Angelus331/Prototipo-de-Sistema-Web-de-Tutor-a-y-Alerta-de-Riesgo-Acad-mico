<?php

namespace Tests\Feature;

use App\Models\EscuelaProfesional;
use App\Models\HorarioTutor;
use App\Models\Tutor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_tutores_de_prueba_atienden_de_lunes_a_sabado_en_dos_turnos(): void
    {
        $this->seed();
        // Volver a sembrar no debe duplicar horarios.
        $this->seed();

        $this->assertSame(2, Tutor::count());

        foreach (Tutor::with('horarios')->get() as $tutor) {
            $this->assertCount(12, $tutor->horarios);
            $this->assertSame([1, 2, 3, 4, 5, 6], $tutor->horarios->pluck('dia_semana')->map(fn ($d) => (int) $d)->unique()->sort()->values()->all());
        }

        $this->assertSame(24, HorarioTutor::where('activo', true)->count());
    }

    public function test_el_catalogo_incluye_todas_las_escuelas_y_actualiza_sus_facultades(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(count(config('escuelas')), EscuelaProfesional::count());

        $sis = EscuelaProfesional::where('codigo_escuela', 'SIS')->firstOrFail();
        $this->assertSame('Ingeniería de Sistemas', $sis->nombre);
        $this->assertSame('Facultad de Ingeniería Mecánica Eléctrica, Electrónica y Sistemas', $sis->facultad);
    }
}
