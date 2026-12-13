<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Corrige la facultad de las escuelas ya registradas y actualiza el
     * resumen histórico de las cargas para que las métricas por facultad
     * usen el catálogo vigente.
     */
    public function up(): void
    {
        $catalogo = collect(config('escuelas'))->keyBy('codigo_escuela');

        foreach ($catalogo as $datos) {
            DB::table('escuelas_profesionales')
                ->where('codigo_escuela', $datos['codigo_escuela'])
                ->orWhere('nombre', $datos['nombre'])
                ->update([
                    'codigo_escuela' => $datos['codigo_escuela'],
                    'nombre' => $datos['nombre'],
                    'facultad' => $datos['facultad'],
                    'updated_at' => now(),
                ]);
        }

        DB::table('cargas_masivas')->orderBy('id')->chunkById(100, function ($cargas) use ($catalogo) {
            foreach ($cargas as $carga) {
                $resumen = json_decode($carga->resumen_escuelas_json ?? '[]', true);
                if (! is_array($resumen)) {
                    continue;
                }

                $cambio = false;

                foreach ($resumen as &$fila) {
                    $datos = $catalogo->get($fila['codigo_escuela'] ?? null)
                        ?? $catalogo->firstWhere('nombre', $fila['escuela'] ?? null);

                    if (! $datos) {
                        continue;
                    }

                    if (($fila['facultad'] ?? null) !== $datos['facultad'] || ($fila['escuela'] ?? null) !== $datos['nombre']) {
                        $fila['facultad'] = $datos['facultad'];
                        $fila['escuela'] = $datos['nombre'];
                        $cambio = true;
                    }
                }
                unset($fila);

                if ($cambio) {
                    DB::table('cargas_masivas')->where('id', $carga->id)->update([
                        'resumen_escuelas_json' => json_encode($resumen, JSON_UNESCAPED_UNICODE),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        // Es una corrección de datos; no se revierte.
    }
};
