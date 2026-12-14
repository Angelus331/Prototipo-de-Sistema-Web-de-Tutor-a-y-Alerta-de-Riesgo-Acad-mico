<?php

namespace App\Services;

use Illuminate\Support\Str;

class CargaMasivaService
{
    public function parseCsvString(string $content): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines = preg_split('/\r\n|\r|\n/', trim($content));
        if (! $lines || count($lines) < 2) {
            return [];
        }

        $headerLine = array_shift($lines);
        $delimitador = substr_count($headerLine, ';') > substr_count($headerLine, ',') ? ';' : ',';

        $header = str_getcsv($headerLine, $delimitador);
        $header = array_map(
            fn ($h) => Str::snake(trim(mb_strtolower($this->limpiarTexto($h) ?? ''))),
            $header
        );

        $rows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $values = str_getcsv($line, $delimitador);
            $row = [];
            foreach ($header as $i => $key) {
                $row[$key] = isset($values[$i]) ? $this->limpiarTexto($values[$i]) : null;
            }
            $rows[] = $row;
        }

        return $rows;
    }

    public function validarFila(array $row): ?string
    {
        $requeridos = [
            'codigo_estudiante', 'nombres', 'apellidos', 'email',
            'escuela_codigo', 'promedio_nota', 'porcentaje_asistencia',
        ];

        foreach ($requeridos as $campo) {
            if (! isset($row[$campo]) || trim((string) $row[$campo]) === '') {
                return "Falta campo {$campo}.";
            }
        }

        $maximos = [
            'codigo_estudiante' => 6,
            'nombres' => 100,
            'apellidos' => 100,
            'email' => 150,
            'escuela_codigo' => 10,
        ];
        foreach ($maximos as $campo => $maximo) {
            if (mb_strlen((string) $row[$campo]) > $maximo) {
                return "El campo {$campo} excede {$maximo} caracteres.";
            }
        }

        foreach ($requeridos as $campo) {
            if (preg_match('/[\x00-\x1F\x7F]/', (string) $row[$campo])) {
                return 'El campo contiene caracteres de control no permitidos.';
            }
            if (preg_match('/^[=+\-@]/', ltrim((string) $row[$campo]))) {
                return 'Valor potencialmente inseguro en CSV.';
            }
        }

        if (! preg_match('/^\d{6}$/', (string) $row['codigo_estudiante'])) {
            return 'codigo_estudiante debe tener 6 dígitos.';
        }

        $domain = config('tutoria.email_domain', 'unap.edu.pe');
        $email = strtolower((string) $row['email']);
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || ! str_ends_with($email, '@'.$domain)) {
            return "Email debe ser @{$domain}.";
        }

        $notaRaw = str_replace(',', '.', (string) $row['promedio_nota']);
        $asisRaw = str_replace(',', '.', (string) $row['porcentaje_asistencia']);

        if (! is_numeric($notaRaw) || (float) $notaRaw < 0 || (float) $notaRaw > 20) {
            return 'Nota fuera de rango (0-20).';
        }

        if (! is_numeric($asisRaw) || (float) $asisRaw < 0 || (float) $asisRaw > 100) {
            return 'Asistencia fuera de rango (0-100).';
        }

        return null;
    }

    public function normalizarDecimal(string|float|int $valor): float
    {
        return (float) str_replace(',', '.', trim((string) $valor));
    }

    private function limpiarTexto(?string $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        $valor = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $valor) ?? $valor;

        return trim($valor);
    }
}
