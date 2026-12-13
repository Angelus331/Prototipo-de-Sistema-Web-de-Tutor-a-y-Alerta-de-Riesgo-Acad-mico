<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoCargaMasiva;
use App\Http\Controllers\Controller;
use App\Models\AsignacionTutoria;
use App\Models\CargaMasiva;
use App\Models\Cita;
use App\Models\EscuelaProfesional;
use App\Models\EvaluacionRiesgo;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ReporteController extends Controller
{
    use ApiResponse;

    public function riesgo(Request $request)
    {
        $semestre = $request->string('semestre')->toString() ?: null;

        // KPIs y gráficos salen de las mismas filas, por eso coinciden.
        $vigentes = $this->resumenesVigentes($semestre);

        $porEscuela = $vigentes->groupBy('codigo')->map(fn ($filas) => [
            'facultad' => $filas->last()['facultad'],
            'escuela' => $filas->last()['escuela'],
            'alto' => $filas->sum('alto'),
            'medio' => $filas->sum('medio'),
            'bajo' => $filas->sum('bajo'),
        ])->values();
        $porFacultad = $porEscuela->groupBy('facultad')->map(fn ($items, $facultad) => [
            'facultad' => $facultad,
            'alto' => $items->sum('alto'),
            'medio' => $items->sum('medio'),
            'bajo' => $items->sum('bajo'),
        ])->values();

        $enRiesgo = $porEscuela->sum('alto') + $porEscuela->sum('medio');
        $totalEvaluados = $enRiesgo + $porEscuela->sum('bajo');

        $citasAtendidas = Cita::where('estado', 'completada')
            ->when($semestre, fn($q) => $q->whereHas('estudiante.evaluaciones', fn($e) => $e->where('semestre', $semestre)))
            ->count();

        $estudiantesRiesgo = $this->estudiantesEnRiesgo($vigentes);
        $conAsignacion = $estudiantesRiesgo->isEmpty() ? 0 : AsignacionTutoria::whereIn('estudiante_id', $estudiantesRiesgo)
            ->where('estado', 'activa')
            ->when($semestre, fn($q) => $q->where('semestre', $semestre))
            ->distinct('estudiante_id')->count('estudiante_id');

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

    /**
     * Cada carga trae la lista completa de las escuelas que incluye: por cada
     * semestre y escuela vale la carga completada más reciente.
     */
    private function resumenesVigentes(?string $semestre): Collection
    {
        // El catálogo actual manda: si una facultad o escuela cambió de nombre,
        // las métricas históricas también deben reflejar el nombre vigente.
        $catalogo = EscuelaProfesional::get()->keyBy('codigo_escuela');

        $vigentes = [];
        $cargas = CargaMasiva::where('estado', EstadoCargaMasiva::COMPLETADA)
            ->when($semestre, fn($q) => $q->where('semestre', $semestre))
            ->orderBy('id')
            ->get();

        foreach ($cargas as $carga) {
            foreach (($carga->resumen_escuelas_json ?? []) as $r) {
                $codigo = $r['codigo_escuela'] ?? ($r['escuela'] ?? 'sin-escuela');
                $escuela = $catalogo->get($codigo);

                $vigentes[$carga->semestre.'|'.$codigo] = [
                    'carga_id' => $carga->id,
                    'codigo' => $codigo,
                    'facultad' => $escuela?->facultad ?? $r['facultad'] ?? 'Sin facultad',
                    'escuela' => $escuela?->nombre ?? $r['escuela'] ?? 'Sin escuela',
                    'alto' => (int) ($r['alto'] ?? 0),
                    'medio' => (int) ($r['medio'] ?? 0),
                    'bajo' => (int) ($r['bajo'] ?? 0),
                ];
            }
        }

        return collect($vigentes)->values();
    }

    // La asignación solo se puede cruzar con las evaluaciones de esas mismas cargas y escuelas.
    private function estudiantesEnRiesgo(Collection $vigentes): Collection
    {
        $pares = $vigentes->mapWithKeys(fn ($r) => [$r['carga_id'].'|'.$r['codigo'] => true]);

        return EvaluacionRiesgo::with('estudiante.escuela')
            ->whereIn('carga_id', $vigentes->pluck('carga_id')->unique())
            ->whereIn('nivel_riesgo', ['medio', 'alto'])
            ->get()
            ->filter(fn ($e) => $pares->has($e->carga_id.'|'.$e->estudiante?->escuela?->codigo_escuela))
            ->pluck('estudiante_id')->unique()->values();
    }
}
