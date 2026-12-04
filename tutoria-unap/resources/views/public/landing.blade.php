@extends('layouts.guest')

@section('contenido')
    <section class="rounded-2xl bg-sky-950 px-6 py-12 text-center text-white">
        <h1 class="text-3xl font-bold sm:text-4xl">Sistema de Tutoría y Alerta de Riesgo Académico</h1>
        <p class="mx-auto mt-4 max-w-2xl text-sky-100">
            Acompañamos a las y los estudiantes de la UNAP para detectar a tiempo las dificultades académicas y apoyarles.
        </p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ route('simulador.publico') }}" class="boton bg-white text-sky-950 hover:bg-sky-100">Usar el simulador</a>
            <a href="{{ route('login') }}" class="boton text-white ring-1 ring-white/60 ring-inset hover:bg-sky-900">Iniciar sesión</a>
        </div>
    </section>

    <section class="mt-12" aria-labelledby="apoyo">
        <h2 id="apoyo" class="text-2xl font-bold">¿Cómo te apoyamos?</h2>
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <x-card titulo="Cuidado emocional">
                <p class="text-slate-700">El estrés por las evaluaciones es común. El equipo de psicología brinda orientación confidencial para que no lo enfrentes a solas.</p>
            </x-card>
            <x-card titulo="Hábitos de estudio">
                <ul class="list-disc space-y-1 pl-5 text-slate-700">
                    <li>Planifica la semana con bloques cortos y pausas.</li>
                    <li>Repasa cada tema antes de que pase una semana.</li>
                    <li>Asiste a clase y consulta tus dudas temprano.</li>
                </ul>
            </x-card>
        </div>
    </section>

    <section class="mt-12" aria-labelledby="pasos">
        <h2 id="pasos" class="text-2xl font-bold">¿Cómo funciona?</h2>
        <ol class="mt-4 grid gap-4 md:grid-cols-3">
            @foreach ([
                'Detección' => 'Bienestar identifica el riesgo académico a partir de notas y asistencia.',
                'Acompañamiento' => 'A quienes lo necesitan se les asigna un tutor de su escuela.',
                'Seguimiento' => 'Las citas y sesiones permiten acordar compromisos y revisar el avance.',
            ] as $paso => $descripcion)
                <li class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <span class="text-sm font-semibold text-sky-800">Paso {{ $loop->iteration }}</span>
                    <h3 class="mt-1 font-semibold">{{ $paso }}</h3>
                    <p class="mt-2 text-sm text-slate-700">{{ $descripcion }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="mt-12" aria-labelledby="canales">
        <h2 id="canales" class="text-2xl font-bold">Canales de orientación</h2>
        <x-card class="mt-4">
            <dl class="grid gap-4 text-sm sm:grid-cols-3">
                <div><dt class="font-semibold">Bienestar universitario</dt><dd class="text-slate-700">orientacion@unap.edu.pe</dd></div>
                <div><dt class="font-semibold">Psicología</dt><dd class="text-slate-700">psicologia@unap.edu.pe</dd></div>
                <div><dt class="font-semibold">Horario</dt><dd class="text-slate-700">Lunes a viernes, de 8:00 a 16:00</dd></div>
            </dl>
            <p class="mt-4 text-xs text-slate-500">Datos de contacto ficticios, usados solo en el prototipo.</p>
        </x-card>
    </section>
@endsection
