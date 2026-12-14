@extends('layouts.guest')

@section('contenido')
    <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
        <div class="grid lg:grid-cols-[1.05fr_0.95fr]">
            <div class="flex flex-col justify-center px-6 py-10 sm:px-10 sm:py-14 lg:px-12">
                <p class="text-xs font-semibold uppercase tracking-[0.22em] text-sky-800">
                    Bienestar universitario · UNAP
                </p>

                <h1 class="mt-4 max-w-xl font-serif text-3xl font-bold leading-tight tracking-tight text-slate-950 sm:text-4xl">
                    Acompañamiento académico para avanzar con confianza
                </h1>

                <p class="mt-5 max-w-xl text-base leading-relaxed text-slate-600">
                    Detectamos a tiempo las dificultades académicas y conectamos a cada estudiante con un tutor de su
                    escuela. Un espacio cercano, ordenado y confidencial para orientar, escuchar y acompañar.
                </p>

                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ route('login') }}" class="boton-primario">
                        Ingresar al sistema
                        <span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('simulador.publico') }}" class="boton-secundario">
                        Calcular mi promedio
                    </a>
                </div>

                <dl class="mt-9 grid gap-5 border-t border-slate-200 pt-6 sm:grid-cols-3">
                    <div>
                        <dt class="text-sm font-semibold text-slate-900">Detección temprana</dt>
                        <dd class="mt-1 text-xs leading-relaxed text-slate-600">Notas y asistencia para identificar riesgos a tiempo.</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-semibold text-slate-900">Tutoría cercana</dt>
                        <dd class="mt-1 text-xs leading-relaxed text-slate-600">Acompañamiento según la escuela profesional.</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-semibold text-slate-900">Apoyo confidencial</dt>
                        <dd class="mt-1 text-xs leading-relaxed text-slate-600">Orientación psicológica cuando se necesita.</dd>
                    </div>
                </dl>
            </div>

            <div class="relative min-h-72 overflow-hidden bg-sky-50 p-4 sm:p-6 lg:min-h-full">
                <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,_var(--color-sky-100),_transparent_55%)]" aria-hidden="true"></div>
                <img
                    src="{{ asset('images/xd.jpeg') }}"
                    alt="Ilustración académica con libros, laptop y birrete universitario"
                    class="relative h-full min-h-64 w-full rounded-2xl object-cover shadow-sm ring-1 ring-sky-900/10"
                    fetchpriority="high"
                >
                <div class="absolute bottom-8 left-8 max-w-[15rem] rounded-xl border border-white/70 bg-white/95 p-4 shadow-sm backdrop-blur sm:left-10 sm:bottom-10">
                    <p class="text-xs font-semibold uppercase tracking-wider text-sky-800">Acompañamiento</p>
                    <p class="mt-1 text-sm font-medium leading-snug text-slate-800">
                        Un tutor por escuela para orientar tu trayectoria.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <section class="mt-12" aria-labelledby="apoyo">
        <div class="max-w-2xl">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-sky-800">Nuestro enfoque</p>
            <h2 id="apoyo" class="mt-2 font-serif text-2xl font-bold tracking-tight text-slate-950">¿Cómo te apoyamos?</h2>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                La tutoría combina seguimiento académico y bienestar emocional para que ningún estudiante enfrente solo
                sus dificultades.
            </p>
        </div>

        <div class="mt-6 grid gap-4 md:grid-cols-3">
            <x-card titulo="Cuidado emocional">
                <p class="text-slate-700">
                    El estrés por las evaluaciones es común. El equipo de psicología brinda orientación confidencial
                    para que no lo enfrentes a solas.
                </p>
            </x-card>
            <x-card titulo="Hábitos de estudio">
                <ul class="list-disc space-y-1 pl-5 text-slate-700">
                    <li>Planifica la semana con bloques cortos y pausas.</li>
                    <li>Repasa cada tema antes de que pase una semana.</li>
                    <li>Asiste a clase y consulta tus dudas temprano.</li>
                </ul>
            </x-card>
            <x-card titulo="Seguimiento académico">
                <p class="text-slate-700">
                    Las citas y sesiones permiten acordar compromisos concretos y revisar el avance con tu tutor.
                </p>
            </x-card>
        </div>
    </section>

    <section class="mt-12" aria-labelledby="pasos">
        <div class="max-w-2xl">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-sky-800">Ruta de acompañamiento</p>
            <h2 id="pasos" class="mt-2 font-serif text-2xl font-bold tracking-tight text-slate-950">¿Cómo funciona?</h2>
        </div>

        <ol class="mt-6 grid gap-4 md:grid-cols-3">
            @foreach ([
                'Detección temprana' => 'Bienestar procesa los reportes académicos y activa alertas inmediatas cuando las notas o asistencias caen bajo el umbral.',
                'Asignación y citas' => 'El sistema asigna un tutor disponible y permite agendar sesiones académicas o psicológicas sin cruces de horario.',
                'Seguimiento continuo' => 'Cada sesión registra compromisos de mejora y consolida indicadores agregados para la toma de decisiones institucional.',
            ] as $paso => $descripcion)
                <li class="relative rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <span class="flex size-9 items-center justify-center rounded-full bg-sky-50 text-sm font-bold text-sky-900 ring-1 ring-sky-200 ring-inset">
                        {{ $loop->iteration }}
                    </span>
                    <h3 class="mt-4 font-semibold text-slate-950">{{ $paso }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $descripcion }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm ring-1 ring-slate-900/5 sm:p-6" aria-labelledby="canales">
        <div class="grid gap-6 lg:grid-cols-[0.9fr_1.1fr] lg:items-center">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-sky-800">Canales de orientación</p>
                <h2 id="canales" class="mt-2 font-serif text-2xl font-bold tracking-tight text-slate-950">
                    ¿Necesitas conversar con alguien?
                </h2>
                <p class="mt-2 text-sm leading-relaxed text-slate-700">
                    Bienestar Universitario y el equipo de psicología están disponibles para escucharte y orientarte.
                </p>
            </div>

            <dl class="grid gap-4 text-sm sm:grid-cols-3">
                <div class="rounded-xl border border-slate-200 bg-slate-50/80 p-4">
                    <dt class="font-semibold text-slate-900">Bienestar</dt>
                    <dd class="mt-1 break-words text-slate-600">orientacion@unap.edu.pe</dd>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50/80 p-4">
                    <dt class="font-semibold text-slate-900">Psicología</dt>
                    <dd class="mt-1 break-words text-slate-600">psicologia@unap.edu.pe</dd>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50/80 p-4">
                    <dt class="font-semibold text-slate-900">Horario</dt>
                    <dd class="mt-1 text-slate-600">Lunes a viernes, 8:00 a 16:00</dd>
                </div>
            </dl>
        </div>

        <p class="mt-5 border-t border-slate-100 pt-3 text-xs text-slate-500">
            Datos de contacto ficticios, usados solo en el prototipo.
        </p>
    </section>
@endsection
