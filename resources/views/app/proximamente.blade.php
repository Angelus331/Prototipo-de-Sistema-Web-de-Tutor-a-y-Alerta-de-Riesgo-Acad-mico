@extends('layouts.app', ['titulo' => 'Inicio'])

@section('contenido')
    <h1 class="mb-6 text-2xl font-bold">Inicio</h1>
    <x-empty-state titulo="Tu panel estará disponible pronto">
        Tu sesión está activa. Las funciones de este rol llegan en los próximos incrementos.
    </x-empty-state>
@endsection
