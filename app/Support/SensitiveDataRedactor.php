<?php

namespace App\Support;

use Illuminate\Support\Str;

class SensitiveDataRedactor
{
    public function redact(mixed $value): mixed
    {
        if (is_array($value)) {
            $resultado = [];

            foreach ($value as $clave => $item) {
                if (is_string($clave) && $this->esClaveSensible($clave)) {
                    $resultado[$clave] = config('security.redaccion.mascara', '[REDACTADO]');

                    continue;
                }

                if (is_string($clave) && $this->esClaveEmail($clave) && is_string($item)) {
                    $resultado[$clave] = $this->enmascararEmail($item);

                    continue;
                }

                $resultado[$clave] = $this->redact($item);
            }

            return $resultado;
        }

        if (is_string($value)) {
            return $this->redactString($value);
        }

        return $value;
    }

    public function redactString(string $texto): string
    {
        $texto = preg_replace(
            '/(Bearer\s+)[A-Za-z0-9\-._~+\/]+=*/i',
            '$1[REDACTADO]',
            $texto
        ) ?? $texto;

        $texto = preg_replace(
            '/((?:password|contraseña|token|otp|c[oó]digo(?:\s+otp)?|secret|authorization)\s*[:=]\s*)[^\s,;]+/iu',
            '$1[REDACTADO]',
            $texto
        ) ?? $texto;

        return preg_replace_callback(
            '/\b([A-Z0-9._%+-])[A-Z0-9._%+-]*(@[A-Z0-9.-]+\.[A-Z]{2,})\b/i',
            fn (array $coincidencia) => $coincidencia[1].'***'.$coincidencia[2],
            $texto
        ) ?? $texto;
    }

    public function enmascararEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return (string) config('security.redaccion.mascara', '[REDACTADO]');
        }

        [$nombre, $dominio] = explode('@', $email, 2);

        return Str::substr($nombre, 0, 1).'***@'.$dominio;
    }

    private function esClaveSensible(string $clave): bool
    {
        $clave = Str::lower($clave);
        $sensitivas = array_map('strtolower', config('security.redaccion.claves', []));

        return in_array($clave, $sensitivas, true);
    }

    private function esClaveEmail(string $clave): bool
    {
        $clave = Str::lower($clave);
        $emails = array_map('strtolower', config('security.redaccion.claves_email', []));

        return in_array($clave, $emails, true);
    }
}
