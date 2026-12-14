@extends('layouts.guest', ['titulo' => 'Simulador'])

@section('contenido')
    <div class="mb-6 max-w-2xl">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-sky-800">Herramienta pública</p>
        <h1 class="mt-1 font-serif text-3xl font-bold tracking-tight text-slate-950">Simulador de promedio</h1>
        <p class="mt-2 text-sm leading-relaxed text-slate-600">Calcula qué nota necesitas en tus evaluaciones restantes para alcanzar la nota mínima aprobatoria (11). No se guarda ningún dato personal ni calificación.</p>
    </div>

    @include('partials.simulador', ['autenticado' => false])
@endsection
