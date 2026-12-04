@extends('layouts.app', ['titulo' => $rol === 'tutor' ? 'Mi agenda' : 'Citas'])

@section('contenido')
    <div x-data="citas('{{ $rol }}')" class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold">{{ ['bienestar' => 'Citas', 'estudiante' => 'Mis citas', 'tutor' => 'Mi agenda'][$rol] }}</h1>
            @if ($rol !== 'tutor')
                <button type="button" class="boton-primario" @click="abrirFormulario()" x-show="!formularioAbierto">Nueva cita</button>
            @endif
        </div>

        @if ($rol !== 'tutor')
            @include('app.partials.citas.formulario')
        @endif

        @include('app.partials.citas.listado')

        @if ($rol !== 'tutor')
            @include('app.partials.citas.cancelacion')
        @endif
    </div>
@endsection
