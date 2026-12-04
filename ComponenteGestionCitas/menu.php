<?php
/** Barra de navegación común a los módulos del sistema. */
function menuSistema(string $actual, string $base = ''): string
{
    $modulos = [
        'carga' => ['Carga académica (RF01)', 'CargaMasivaArchivosV1_1.php'],
        'citas' => ['Citas (RF03)', 'ComponenteGestionCitas/index.php'],
        'seguimiento' => ['Seguimiento (RF04)', rawurlencode('SeguimientoTutorías.php')],
        'reportes' => ['Reportes (RF05)', 'GeneracionReportesHistorialTutoria.php'],
    ];
    $html = '<nav style="display:flex;flex-wrap:wrap;gap:8px;justify-content:center;margin:0 0 16px;font:14px system-ui,sans-serif">';
    foreach ($modulos as $clave => [$texto, $ruta]) {
        $estilo = $clave === $actual ? 'background:#2563eb;color:#fff' : 'background:#fff;color:#1e3a8a';
        $html .= '<a href="' . $base . $ruta . '" style="padding:6px 12px;border:1px solid #cbd5e1;border-radius:8px;text-decoration:none;' . $estilo . '">' . $texto . '</a>';
    }
    return $html . '</nav>';
}
