@extends('layouts.app', ['rol' => 'autoridad', 'titulo' => 'Reportes'])

@section('contenido')
    @include('app.partials.reportes', ['titulo' => 'Reportes institucionales'])
@endsection
