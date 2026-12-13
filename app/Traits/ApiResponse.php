<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

trait ApiResponse
{
    protected function ok(mixed $data = [], string $mensaje = 'OK', int $code = 200): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'mensaje' => $mensaje,
            'data' => $data,
            'errores' => [],
        ], $code);
    }

    protected function fail(string $mensaje = 'Error', array $errores = [], int $code = 400, mixed $data = []): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'mensaje' => $mensaje,
            'data' => $data,
            'errores' => $errores,
        ], $code);
    }
}
