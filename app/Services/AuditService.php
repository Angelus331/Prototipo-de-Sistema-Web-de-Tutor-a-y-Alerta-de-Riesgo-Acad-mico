<?php

namespace App\Services;

use App\Models\AuditoriaEvento;
use Illuminate\Http\Request;

class AuditService
{
    public function log(?int $userId, string $accion, string $entidad, ?int $entidadId = null, array $detalle = [], ?Request $request = null): void
    {
        AuditoriaEvento::create([
            'user_id' => $userId,
            'accion' => $accion,
            'entidad' => $entidad,
            'entidad_id' => $entidadId,
            'ip_origen' => $request?->ip(),
            'detalle_json' => $detalle,
        ]);
    }
}
