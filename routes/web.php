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

Route::view('/estudiante/dashboard', 'app.proximamente', ['rol' => 'estudiante'])->name('estudiante.dashboard');
Route::view('/tutor/dashboard', 'app.proximamente', ['rol' => 'tutor'])->name('tutor.dashboard');
Route::view('/autoridad/dashboard', 'app.proximamente', ['rol' => 'autoridad'])->name('autoridad.dashboard');
