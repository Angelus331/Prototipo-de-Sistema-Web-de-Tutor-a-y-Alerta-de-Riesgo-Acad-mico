<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ReporteService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class ReporteController extends Controller
{
    use ApiResponse;

    public function __construct(private ReporteService $reporteService) {}

    public function riesgo(Request $request)
    {
        $semestre = $request->string('semestre')->toString() ?: null;

        return $this->ok($this->reporteService->generarReporteRiesgo($semestre));
    }

    public function exportarCsv(Request $request)
    {
        $semestre = $request->string('semestre')->toString() ?: null;
        $reporte = $this->reporteService->generarReporteRiesgo($semestre);
        $sufijo = $semestre ? preg_replace('/[^A-Za-z0-9_-]/', '', $semestre) : 'todos';
        $nombre = "reporte_riesgo_unap_{$sufijo}.csv";

        return response()->streamDownload(function () use ($reporte) {
            $out = fopen('php://output', 'w');
            // BOM UTF-8 para compatibilidad directa con Excel en español.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Facultad', 'Escuela Profesional', 'Riesgo Alto', 'Riesgo Medio', 'Riesgo Bajo', 'Total']);

            foreach ($reporte['por_escuela'] as $fila) {
                $total = $fila['alto'] + $fila['medio'] + $fila['bajo'];
                fputcsv($out, [
                    $fila['facultad'],
                    $fila['escuela'],
                    $fila['alto'],
                    $fila['medio'],
                    $fila['bajo'],
                    $total,
                ]);
            }

            fclose($out);
        }, $nombre, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
