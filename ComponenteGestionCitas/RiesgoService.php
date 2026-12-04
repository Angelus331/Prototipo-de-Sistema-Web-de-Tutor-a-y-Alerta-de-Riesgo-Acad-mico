<?php
/**
 * Componente: Gestión de Riesgo Académico
 * Responsabilidad: conservar nota y asistencia que llegan de la Carga Masiva (RF01)
 * y entregar el nivel de riesgo a Citas, Seguimiento (RF04) y Reportes (RF05).
 */
interface ProveedorRiesgoAcademico
{
    public function obtenerNivelRiesgo($codigo, $periodo);
}

class RiesgoService implements ProveedorRiesgoAcademico
{
    // Mismos umbrales de la Carga Masiva.
    public const NOTA_MINIMA = 11.0;
    public const ASISTENCIA_MINIMA = 85.0;

    public const ETIQUETAS = ['verde' => 'Bajo', 'amarillo' => 'Medio', 'naranja' => 'Alto', 'sin_dato' => 'Sin dato'];

    /** Guarda los registros validados: cada uno con 'codigo', 'nota' y 'asistencia'. */
    public function registrar(array $registros): void
    {
        foreach ($registros as $r) {
            $_SESSION['riesgo_academico'][(string) $r['codigo']] = [
                'nota' => (float) $r['nota'], 'asistencia' => (float) $r['asistencia'],
            ];
        }
    }

    /**
     * 'naranja' (falla nota y asistencia), 'amarillo' (falla una), 'verde' (ninguna)
     * o null si aún no se cargaron datos del estudiante.
     * El prototipo maneja un solo periodo, por eso $periodo no filtra.
     */
    public function obtenerNivelRiesgo($codigo, $periodo = null)
    {
        $r = $_SESSION['riesgo_academico'][(string) $codigo] ?? null;
        if (!$r) {
            return null;
        }
        $fallas = (int) ($r['nota'] < self::NOTA_MINIMA) + (int) ($r['asistencia'] < self::ASISTENCIA_MINIMA);
        return ['verde', 'amarillo', 'naranja'][$fallas];
    }

    public function etiqueta($codigo): string
    {
        return self::ETIQUETAS[$this->obtenerNivelRiesgo($codigo) ?? 'sin_dato'];
    }
}
