@extends('layouts.app', ['rol' => 'bienestar', 'titulo' => 'Reportes'])

@section('contenido')
    @include('app.partials.reportes', ['titulo' => 'Reportes de riesgo'])
@endsection
