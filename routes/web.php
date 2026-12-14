<?php

use Illuminate\Support\Facades\Route;

// Rutas de páginas: solo sirven el contenedor visual. La API autoriza cada operación.
Route::view('/', 'public.landing')->name('landing');
Route::view('/simulador', 'public.simulador')->name('simulador.publico');
Route::view('/login', 'auth.login')->name('login');
Route::view('/activar-cuenta', 'auth.activar-cuenta')->name('activacion');

Route::view('/bienestar/dashboard', 'app.bienestar.dashboard')->name('bienestar.dashboard');
Route::view('/bienestar/cargas', 'app.bienestar.cargas')->name('bienestar.cargas');
Route::view('/bienestar/cargas/{carga}', 'app.bienestar.carga-detalle')->whereNumber('carga')->name('bienestar.cargas.detalle');
Route::view('/bienestar/configuracion', 'app.bienestar.configuracion')->name('bienestar.configuracion');
Route::view('/bienestar/auditoria', 'app.bienestar.auditoria')->name('bienestar.auditoria');

Route::view('/bienestar/tutores', 'app.bienestar.tutores')->name('bienestar.tutores');
Route::view('/bienestar/asignaciones', 'app.bienestar.asignaciones')->name('bienestar.asignaciones');
Route::view('/bienestar/citas', 'app.citas', ['rol' => 'bienestar'])->name('bienestar.citas');
Route::view('/estudiante/citas', 'app.citas', ['rol' => 'estudiante'])->name('estudiante.citas');
Route::view('/tutor/citas', 'app.citas', ['rol' => 'tutor'])->name('tutor.citas');

Route::view('/tutor/dashboard', 'app.tutor.dashboard')->name('tutor.dashboard');
Route::view('/tutor/estudiantes', 'app.tutor.estudiantes')->name('tutor.estudiantes');
Route::view('/tutor/estudiantes/{estudiante}', 'app.tutor.estudiante-detalle')->whereNumber('estudiante')->name('tutor.estudiantes.detalle');
Route::view('/tutor/sesiones', 'app.tutor.sesiones')->name('tutor.sesiones');

Route::view('/estudiante/dashboard', 'app.estudiante.dashboard')->name('estudiante.dashboard');
Route::view('/estudiante/simulador', 'app.estudiante.simulador')->name('estudiante.simulador');

Route::view('/autoridad/dashboard', 'app.autoridad.dashboard')->name('autoridad.dashboard');
Route::view('/bienestar/reportes', 'app.bienestar.reportes')->name('bienestar.reportes');
