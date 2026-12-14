<?php

namespace App\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CargaMasivaService
{
    public function parseCsvString(string $content): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        if (trim($content) === '') {
            return [];
        }

        $delimitador = $this->detectarDelimitador($content);
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return [];
        }
        fwrite($stream, $content);
        rewind($stream);

        $header = fgetcsv($stream, 0, $delimitador, '"', '');
        if ($header === false || $this->filaVacia($header)) {
            fclose($stream);

            return [];
        }

        $header = array_map(
            fn ($h) => Str::snake(trim(mb_strtolower($this->limpiarTexto($h) ?? ''))),
            $header
        );

        $vistos = [];
        foreach ($header as $columna) {
            if ($columna === '') {
                continue;
            }
            if (isset($vistos[$columna])) {
                fclose($stream);
                throw ValidationException::withMessages([
                    'archivo_csv' => ["La cabecera CSV contiene la columna duplicada '{$columna}'."],
                ]);
            }
            $vistos[$columna] = true;
        }

        $rows = [];
        while (($values = fgetcsv($stream, 0, $delimitador, '"', '')) !== false) {
            if ($this->filaVacia($values)) {
                continue;
            }

            $row = [];
            foreach ($header as $i => $key) {
                if ($key === '') {
                    continue;
                }
                $row[$key] = $this->limpiarTexto($values[$i] ?? null);
            }
            $rows[] = $row;
        }
        fclose($stream);

        return $rows;
    }

    private function detectarDelimitador(string $content): string
    {
        $primeraLinea = strtok($content, "\r\n");
        if ($primeraLinea === false) {
            return ',';
        }

        return substr_count($primeraLinea, ';') > substr_count($primeraLinea, ',') ? ';' : ',';
    }

    private function filaVacia(array $valores): bool
    {
        foreach ($valores as $valor) {
            if ($valor !== null && trim((string) $valor) !== '') {
                return false;
            }
        }

        return true;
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
