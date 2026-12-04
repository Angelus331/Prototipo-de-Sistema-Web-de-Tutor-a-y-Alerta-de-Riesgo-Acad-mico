<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AsignacionTutoria;
use App\Models\CargaMasiva;
use App\Models\Cita;
use App\Models\EvaluacionRiesgo;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class ReporteController extends Controller
{
    use ApiResponse;

    public function riesgo(Request $request)
    {
        $semestre = $request->string('semestre')->toString() ?: null;

        $evalQuery = EvaluacionRiesgo::query();
        if ($semestre) $evalQuery->where('semestre', $semestre);
        $evals = $evalQuery->get();
        $medioAlto = $evals->whereIn('nivel_riesgo.value', ['medio', 'alto']);
        $enRiesgo = $medioAlto->count();

        $cargas = CargaMasiva::query()->when($semestre, fn($q) => $q->where('semestre', $semestre))->get();
        $bajoTotal = 0;
        $escuelaAgg = [];
        foreach ($cargas as $carga) {
            foreach (($carga->resumen_escuelas_json ?? []) as $r) {
                $key = $r['codigo_escuela'] ?? ($r['escuela'] ?? 'sin-escuela');
                if (! isset($escuelaAgg[$key])) {
                    $escuelaAgg[$key] = [
                        'facultad' => $r['facultad'] ?? 'Sin facultad',
                        'escuela' => $r['escuela'] ?? 'Sin escuela',
                        'alto' => 0, 'medio' => 0, 'bajo' => 0,
                    ];
                }
                $escuelaAgg[$key]['bajo'] += (int) ($r['bajo'] ?? 0);
                $escuelaAgg[$key]['medio'] += (int) ($r['medio'] ?? 0);
                $escuelaAgg[$key]['alto'] += (int) ($r['alto'] ?? 0);
                $bajoTotal += (int) ($r['bajo'] ?? 0);
            }
        }

        $totalEvaluados = $enRiesgo + $bajoTotal;
        $citasAtendidas = Cita::where('estado', 'completada')
            ->when($semestre, fn($q) => $q->whereHas('estudiante.evaluaciones', fn($e) => $e->where('semestre', $semestre)))
            ->count();
        $estudiantesRiesgo = $medioAlto->pluck('estudiante_id')->unique();
        $conAsignacion = $estudiantesRiesgo->isEmpty() ? 0 : AsignacionTutoria::whereIn('estudiante_id', $estudiantesRiesgo)
            ->where('estado', 'activa')
            ->when($semestre, fn($q) => $q->where('semestre', $semestre))
            ->distinct('estudiante_id')->count('estudiante_id');

        $porEscuela = collect($escuelaAgg)->values();
        $porFacultad = collect($escuelaAgg)->groupBy('facultad')->map(function ($items, $facultad) {
            return [
                'facultad' => $facultad,
                'alto' => $items->sum('alto'),
                'medio' => $items->sum('medio'),
                'bajo' => $items->sum('bajo'),
            ];
        })->values();

        return $this->ok([
            'kpis' => [
                'total_evaluados' => $totalEvaluados,
                'total_en_riesgo' => $enRiesgo,
                'porcentaje_riesgo' => $totalEvaluados > 0 ? round(($enRiesgo / $totalEvaluados) * 100, 1) : 0,
                'citas_atendidas' => $citasAtendidas,
                'tasa_cobertura_tutorial' => $estudiantesRiesgo->count() > 0 ? round(($conAsignacion / $estudiantesRiesgo->count()) * 100, 1) : 0,
            ],
            'por_facultad' => $porFacultad,
            'por_escuela' => $porEscuela,
        ]);
    }
}
