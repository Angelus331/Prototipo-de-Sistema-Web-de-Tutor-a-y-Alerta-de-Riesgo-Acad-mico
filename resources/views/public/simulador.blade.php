@extends('layouts.guest', ['titulo' => 'Simulador'])

@section('contenido')
    <h1 class="text-2xl font-bold">Simulador de promedio</h1>
    <p class="mt-1 text-slate-600">Calcula qué nota necesitas para aprobar con 11. No se guarda ningún dato.</p>

    @include('partials.simulador', ['autenticado' => false])
@endsection
