@extends('layouts.base')

@section('cuerpo')
    <div x-data="shell('{{ $rol }}')" x-cloak class="min-h-screen">
        <template x-if="!listo">
            <div class="mx-auto max-w-md px-4 py-24 text-center">
                <p x-show="!error" role="status" class="text-slate-600">Verificando tu sesión…</p>
                <div x-show="error" class="space-y-4">
                    <p class="alerta-error" role="alert" x-text="error"></p>
                    <button type="button" class="boton-primario" @click="verificar()">Reintentar</button>
                </div>
            </div>
        </template>

        <template x-if="listo">
            <div>
                @include('partials.sidebar')
                <div class="lg:pl-64">
                    @include('partials.topbar')
                    <main class="app-main mx-auto w-full max-w-7xl px-4 py-8 pb-12 sm:px-6 lg:px-8">
                        @yield('contenido')
                    </main>
                </div>
            </div>
        </template>
    </div>
@endsection
