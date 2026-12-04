@extends('layouts.app', ['rol' => 'estudiante', 'titulo' => 'Simulador'])

@section('contenido')
    <h1 class="text-2xl font-bold">Simulador de promedio</h1>
    <p class="mt-1 text-slate-600">Calcula qué nota necesitas para aprobar con 11 y guarda tus escenarios.</p>

    @include('partials.simulador', ['autenticado' => true])
@endsection
