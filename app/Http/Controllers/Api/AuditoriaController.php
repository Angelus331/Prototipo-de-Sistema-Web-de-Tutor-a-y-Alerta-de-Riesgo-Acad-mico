<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditoriaEvento;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class AuditoriaController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $query = AuditoriaEvento::query()->latest();

        if ($request->filled('accion')) {
            $query->where('accion', 'like', '%'.$request->string('accion').'%');
        }
        if ($request->filled('entidad')) {
            $query->where('entidad', $request->string('entidad'));
        }

        $eventos = $query->limit(100)->get();
        $usuarios = User::whereIn('id', $eventos->pluck('user_id')->filter()->unique())
            ->get(['id', 'nombres', 'apellidos', 'email', 'rol'])
            ->keyBy('id');

        $items = $eventos->map(function ($e) use ($usuarios) {
            $u = $e->user_id ? $usuarios->get($e->user_id) : null;

            return [
                'id' => $e->id,
                'usuario' => $u ? trim($u->nombres.' '.$u->apellidos) : 'Sistema',
                'email' => $u?->email,
                'rol' => $u?->rol?->value ?? $u?->rol,
                'accion' => $e->accion,
                'entidad' => $e->entidad,
                'entidad_id' => $e->entidad_id,
                'ip_origen' => $e->ip_origen,
                'created_at' => $e->created_at,
            ];
        })->values();

        return $this->ok(['eventos' => $items]);
    }
}
