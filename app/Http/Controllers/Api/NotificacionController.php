<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NotificacionSistema;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class NotificacionController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $items = NotificacionSistema::where('user_id', $request->user()->id)
            ->latest()
            ->limit(25)
            ->get();

        return $this->ok([
            'no_leidas' => $items->whereNull('leida_at')->count(),
            'notificaciones' => $items->map(fn ($n) => [
                'id' => $n->id,
                'tipo' => $n->tipo,
                'titulo' => $n->titulo,
                'mensaje' => $n->mensaje,
                'leida' => $n->leida_at !== null,
                'created_at' => $n->created_at,
            ])->values(),
        ]);
    }

    public function marcarLeida(Request $request, string $id)
    {
        $notificacion = NotificacionSistema::where('user_id', $request->user()->id)->findOrFail($id);
        if ($notificacion->leida_at === null) {
            $notificacion->update(['leida_at' => now()]);
        }

        return $this->ok(['leida' => true]);
    }

    public function marcarTodasLeidas(Request $request)
    {
        NotificacionSistema::where('user_id', $request->user()->id)
            ->whereNull('leida_at')
            ->update(['leida_at' => now()]);

        return $this->ok(['actualizadas' => true]);
    }
}
