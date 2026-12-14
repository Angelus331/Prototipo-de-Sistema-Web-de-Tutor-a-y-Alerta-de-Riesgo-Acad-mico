<?php

namespace App\Services;

use App\Enums\NivelRiesgo;
use App\Models\ConfiguracionSistema;

class RiskService
{
    private const UMBRALES_POR_DEFECTO = [
        'nota_umbral_riesgo' => 11,
        'nota_umbral_critico' => 8,
        'asistencia_umbral_riesgo' => 85,
        'asistencia_umbral_critico' => 70,
    ];

    private ?array $umbrales = null;

    /**
     * Umbrales vigentes: primero la tabla configuraciones_sistema y, si falta
     * una clave, el valor de config/tutoria.php. Se consulta una vez por instancia.
     */
    public function umbrales(): array
    {
        if ($this->umbrales !== null) {
            return $this->umbrales;
        }

        $guardados = ConfiguracionSistema::whereIn('clave', array_keys(self::UMBRALES_POR_DEFECTO))
            ->pluck('valor', 'clave');

        $umbrales = [];
        foreach (self::UMBRALES_POR_DEFECTO as $clave => $defecto) {
            $umbrales[$clave] = (float) ($guardados[$clave] ?? config("tutoria.{$clave}", $defecto));
        }

        return $this->umbrales = $umbrales;
    }

    public function calcular(float $nota, float $asistencia): array
    {
        [
            'nota_umbral_riesgo' => $notaRiesgo,
            'nota_umbral_critico' => $notaCritico,
            'asistencia_umbral_riesgo' => $asisRiesgo,
            'asistencia_umbral_critico' => $asisCritico,
        ] = $this->umbrales();

        $motivos = [];
        $nivel = NivelRiesgo::BAJO;

        $notaAlto = $nota < $notaCritico;
        $asisAlto = $asistencia < $asisCritico;
        $notaMedio = $nota < $notaRiesgo;
        $asisMedio = $asistencia < $asisRiesgo;

        if ($notaAlto || $asisAlto) {
            $nivel = NivelRiesgo::ALTO;
        } elseif ($notaMedio || $asisMedio) {
            $nivel = NivelRiesgo::MEDIO;
        }

        if ($notaMedio) {
            $motivos[] = sprintf($notaAlto ? 'Nota crítica (%.2f)' : 'Nota baja (%.2f)', $nota);
        }
        if ($asisMedio) {
            $motivos[] = sprintf($asisAlto ? 'Asistencia crítica (%.2f%%)' : 'Asistencia baja (%.2f%%)', $asistencia);
        }

        return ['nivel_riesgo' => $nivel, 'motivos_json' => $motivos];
    }
}
