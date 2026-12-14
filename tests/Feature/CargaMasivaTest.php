<?php

namespace Tests\Feature;

use App\Services\CargaMasivaService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CargaMasivaTest extends TestCase
{
    public function test_parsea_campos_entrecomillados_con_saltos_de_linea(): void
    {
        $csv = "codigo_estudiante,nombres,apellidos,email,escuela_codigo,promedio_nota,porcentaje_asistencia\n"
            ."202101,\"Ana\nMaria\",Quispe,202101@unap.edu.pe,SIS,10,90\n";

        $rows = app(CargaMasivaService::class)->parseCsvString($csv);

        $this->assertCount(1, $rows);
        $this->assertSame("Ana\nMaria", $rows[0]['nombres']);
    }

    public function test_rechaza_cabeceras_duplicadas(): void
    {
        $this->expectException(ValidationException::class);

        app(CargaMasivaService::class)->parseCsvString(
            "codigo_estudiante,nombres,nombres,email,escuela_codigo,promedio_nota,porcentaje_asistencia\n"
            ."202101,Ana,Quispe,202101@unap.edu.pe,SIS,10,90\n"
        );
    }
}
