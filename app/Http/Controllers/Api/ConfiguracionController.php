<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ConfiguracionSistema;
use App\Services\AuditService;
use App\Services\RiskService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ConfiguracionController extends Controller
{
    use ApiResponse;

    public function __construct(private AuditService $audit) {}

    public function mostrar(RiskService $risk)
    {
        return $this->ok(['configuraciones' => $risk->umbrales()]);
    }

    public function actualizar(Request $request, RiskService $risk)
    {
        $data = $request->validate([
            'nota_umbral_riesgo' => ['nullable', 'numeric', 'between:0,20'],
            'nota_umbral_critico' => ['nullable', 'numeric', 'between:0,20'],
            'asistencia_umbral_riesgo' => ['nullable', 'numeric', 'between:0,100'],
            'asistencia_umbral_critico' => ['nullable', 'numeric', 'between:0,100'],
        ]);

        $actuales = $risk->umbrales();
        $notaRiesgo = (float) ($data['nota_umbral_riesgo'] ?? $actuales['nota_umbral_riesgo']);
        $notaCritico = (float) ($data['nota_umbral_critico'] ?? $actuales['nota_umbral_critico']);
        $asistenciaRiesgo = (float) ($data['asistencia_umbral_riesgo'] ?? $actuales['asistencia_umbral_riesgo']);
        $asistenciaCritico = (float) ($data['asistencia_umbral_critico'] ?? $actuales['asistencia_umbral_critico']);

        $errores = [];
        if ($notaCritico > $notaRiesgo) {
            $errores['nota_umbral_critico'] = ['El umbral crítico no puede ser mayor que el umbral de riesgo.'];
        }
        if ($asistenciaCritico > $asistenciaRiesgo) {
            $errores['asistencia_umbral_critico'] = ['El umbral crítico no puede ser mayor que el umbral de riesgo.'];
        }
        if ($errores) {
            throw ValidationException::withMessages($errores);
        }

        foreach ($data as $clave => $valor) {
            if ($valor === null) {
                continue;
            }
            ConfiguracionSistema::updateOrCreate(
                ['clave' => $clave],
                ['valor' => (string) $valor, 'descripcion' => 'Configurado por Bienestar', 'actualizado_por_user_id' => $request->user()->id]
            );
        }

        $this->audit->log($request->user()->id, 'configuracion.actualizada', 'configuraciones_sistema', null, $data, $request);

        return $this->ok(['actualizado' => true], 'Configuración actualizada.');
    }
}
