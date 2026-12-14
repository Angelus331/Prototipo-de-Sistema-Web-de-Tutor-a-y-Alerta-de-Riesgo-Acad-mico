<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['ok' => false, 'mensaje' => 'No autenticado.', 'data' => [], 'errores' => []], 401);
        }
        if (! in_array($user->rol?->value ?? $user->rol, $roles, true)) {
            return response()->json(['ok' => false, 'mensaje' => 'No autorizado.', 'data' => [], 'errores' => []], 403);
        }

        return $next($request);
    }
}
