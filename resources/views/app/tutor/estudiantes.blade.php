@extends('layouts.app', ['rol' => 'tutor', 'titulo' => 'Mis estudiantes'])

@section('contenido')
    <div x-data="tutorEstudiantes" class="space-y-6">
        <h1 class="text-2xl font-bold">Mis estudiantes</h1>

        <x-skeleton x-show="cargando" />

        <div x-show="error" class="space-y-3">
            <p class="alerta-error" role="alert" x-text="error"></p>
            <button type="button" class="boton-secundario" @click="cargar()">Reintentar</button>
        </div>

        <div x-show="!cargando && !error">
            @include('app.partials.tutor.tabla-estudiantes')
        </div>
    </div>
@endsection
