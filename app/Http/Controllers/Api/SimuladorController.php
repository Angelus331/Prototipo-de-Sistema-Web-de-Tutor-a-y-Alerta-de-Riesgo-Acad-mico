<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoProyeccion;
use App\Enums\RolUsuario;
use App\Http\Controllers\Controller;
use App\Models\SimulacionAcademica;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class SimuladorController extends Controller
{
    use ApiResponse;

    public function historial(Request $request)
    {
        $user = $request->user();
        if (($user->rol?->value ?? $user->rol) !== RolUsuario::ESTUDIANTE->value || ! $user->estudiante) {
            return $this->fail('Solo estudiantes pueden consultar historial.', [], 403);
        }

        $items = SimulacionAcademica::where('estudiante_id', $user->estudiante->id)
            ->latest()
            ->get()
            ->map(fn ($s) => [
                'simulacion_id' => $s->id,
                'nombre_curso' => $s->nombre_curso,
                'unidades' => $s->unidades_json ?? [],
                'promedio_proyectado' => $s->promedio_proyectado !== null ? (float) $s->promedio_proyectado : null,
                'nota_minima_restante' => $s->nota_minima_restante !== null ? (float) $s->nota_minima_restante : null,
                'estado_proyeccion' => $s->estado_proyeccion?->value ?? $s->estado_proyeccion,
                'created_at' => $s->created_at,
            ]);

        return $this->ok(['historial' => $items]);
    }

    public function calcular(Request $request)
    {
        $data = $request->validate([
            'nombre_curso' => ['required', 'string', 'max:120'],
            'guardar_escenario' => ['nullable', 'boolean'],
            'unidades' => ['required', 'array', 'min:1'],
            'unidades.*.nombre' => ['required', 'string', 'max:100'],
            'unidades.*.peso' => ['required', 'numeric', 'gt:0', 'lte:1'],
            'unidades.*.nota' => ['nullable', 'numeric', 'between:0,20'],
        ]);

        $unidades = $data['unidades'];
        $sumaPesos = round(collect($unidades)->sum('peso'), 4);
        if (abs($sumaPesos - 1.0) > 0.001) {
            return $this->fail('La suma de pesos debe ser 1.00.', ['unidades' => ['La suma de pesos debe ser 1.00.']], 422);
        }

        $umbralAprobacion = (float) config('tutoria.nota_umbral_aprobacion', 11.0);
        $actual = 0.0;
        $pesoRestante = 0.0;
        foreach ($unidades as $u) {
            if ($u['nota'] === null) {
                $pesoRestante += (float) $u['peso'];
            } else {
                $actual += (float) $u['nota'] * (float) $u['peso'];
            }
        }

        $notaMinimaRestante = null;
        $esPosible = true;
        if ($pesoRestante > 0) {
            $notaMinimaRestante = round(($umbralAprobacion - $actual) / $pesoRestante, 2);
            $esPosible = $notaMinimaRestante <= 20;
        } else {
            $esPosible = $actual >= $umbralAprobacion;
        }

        $promedioActual = round($actual, 2);
        if ($pesoRestante <= 0) {
            $estado = $actual >= $umbralAprobacion ? EstadoProyeccion::APROBADO : EstadoProyeccion::DESAPROBADO;
        } else {
            $estado = $esPosible
                ? ($notaMinimaRestante > $umbralAprobacion ? EstadoProyeccion::EN_RIESGO : EstadoProyeccion::APROBADO)
                : EstadoProyeccion::DESAPROBADO;
        }

        $guardado = false;
        $user = $request->user('sanctum');
        $guardar = (bool) ($data['guardar_escenario'] ?? false);
        if ($guardar && $user && ($user->rol?->value ?? $user->rol) === RolUsuario::ESTUDIANTE->value && $user->estudiante) {
            SimulacionAcademica::create([
                'estudiante_id' => $user->estudiante->id,
                'nombre_curso' => $data['nombre_curso'],
                'unidades_json' => $unidades,
                'promedio_proyectado' => $promedioActual,
                'nota_minima_restante' => abs($notaMinimaRestante ?? 0) < 100 ? $notaMinimaRestante : null,
                'estado_proyeccion' => $estado,
            ]);
            $guardado = true;
        }

        return $this->ok([
            'promedio_actual_ponderado' => $promedioActual,
            'peso_restante' => round($pesoRestante, 2),
            'nota_minima_restante' => $notaMinimaRestante,
            'es_posible_aprobar' => $esPosible,
            'estado_proyeccion' => $estado->value,
            'guardado' => $guardado,
        ]);
    }
}
