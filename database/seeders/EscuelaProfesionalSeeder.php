<?php

namespace Database\Seeders;

use App\Models\EscuelaProfesional;
use Illuminate\Database\Seeder;

class EscuelaProfesionalSeeder extends Seeder
{
    /**
     * Sincroniza el catálogo de facultades y escuelas profesionales.
     * Es idempotente: se puede ejecutar varias veces sin duplicar filas.
     */
    public function run(): void
    {
        foreach (config('escuelas') as $datos) {
            $escuela = EscuelaProfesional::where('codigo_escuela', $datos['codigo_escuela'])
                ->orWhere('nombre', $datos['nombre'])
                ->first();

            if ($escuela) {
                $escuela->update([
                    'codigo_escuela' => $datos['codigo_escuela'],
                    'nombre' => $datos['nombre'],
                    'facultad' => $datos['facultad'],
                ]);
            } else {
                EscuelaProfesional::create($datos);
            }
        }
    }
}
