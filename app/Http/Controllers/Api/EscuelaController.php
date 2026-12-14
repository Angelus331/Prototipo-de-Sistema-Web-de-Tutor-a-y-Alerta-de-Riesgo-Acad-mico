<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EscuelaProfesional;
use App\Traits\ApiResponse;

class EscuelaController extends Controller
{
    use ApiResponse;

    public function index()
    {
        $escuelas = EscuelaProfesional::orderBy('nombre')->get()->map(fn ($e) => [
            'id' => $e->id,
            'codigo' => $e->codigo_escuela,
            'nombre' => $e->nombre,
            'facultad' => $e->facultad,
        ]);

        return $this->ok(['escuelas' => $escuelas]);
    }
}
