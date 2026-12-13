<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConfiguracionController;
use App\Http\Controllers\Api\CitaController;
use App\Http\Controllers\Api\EscuelaController;
use App\Http\Controllers\Api\ReporteController;
use App\Http\Controllers\Api\RiesgoController;
use App\Http\Controllers\Api\SimuladorController;
use App\Http\Controllers\Api\TutorController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/verificar-otp', [AuthController::class, 'verificarOtp']);
    Route::post('/activar-cuenta', [AuthController::class, 'activarCuenta']);
    Route::post('/reenviar-activacion', [AuthController::class, 'reenviarActivacion']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

Route::post('/simulador/calcular', [SimuladorController::class, 'calcular']);

Route::middleware('auth:sanctum')->group(function () {
    Route::middleware('role:bienestar')->group(function () {
        Route::post('/riesgo/cargas', [RiesgoController::class, 'cargar']);
        Route::get('/riesgo/cargas', [RiesgoController::class, 'index']);
        Route::get('/riesgo/cargas/{carga}', [RiesgoController::class, 'show']);
        Route::get('/admin/configuraciones', [ConfiguracionController::class, 'mostrar']);
        Route::put('/admin/configuraciones', [ConfiguracionController::class, 'actualizar']);
        Route::get('/escuelas', [EscuelaController::class, 'index']);
        Route::post('/admin/tutores', [TutorController::class, 'store']);
        Route::post('/asignaciones/{asignacion}/reasignar', [TutorController::class, 'reasignar']);
    });

    Route::middleware('role:bienestar,tutor,estudiante')->get('/citas', [CitaController::class, 'index']);
    Route::middleware('role:bienestar,estudiante')->get('/tutores', [TutorController::class, 'index']);

    Route::middleware('role:bienestar,tutor')->group(function () {
        Route::get('/asignaciones', [TutorController::class, 'asignaciones']);
        Route::get('/tutor/estudiantes', [TutorController::class, 'estudiantes']);
    });

    Route::middleware('role:tutor')->group(function () {
        Route::post('/tutor/sesiones', [TutorController::class, 'registrarSesion']);
        Route::get('/tutor/sesiones', [TutorController::class, 'historialSesiones']);
    });

    Route::middleware('role:estudiante,bienestar,tutor')->group(function () {
        Route::get('/citas/disponibilidad', [CitaController::class, 'disponibilidad']);
        Route::patch('/citas/{cita}/reprogramar', [CitaController::class, 'reprogramar']);
    });

    Route::middleware('role:estudiante,bienestar')->group(function () {
        Route::post('/citas', [CitaController::class, 'store']);
        Route::patch('/citas/{cita}/cancelar', [CitaController::class, 'cancelar']);
    });

    Route::middleware('role:estudiante')->group(function () {
        Route::get('/estudiante/resumen', [\App\Http\Controllers\Api\EstudianteController::class, 'resumen']);
        Route::get('/simulador/historial', [SimuladorController::class, 'historial']);
    });

    Route::middleware('role:autoridad,bienestar')->get('/reportes/riesgo', [ReporteController::class, 'riesgo']);
});
