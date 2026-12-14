@extends('layouts.guest')

@section('contenido')
    <section class="overflow-hidden rounded-2xl bg-gradient-to-br from-[#0F2A4A] via-[#12335A] to-[#0A1D35] px-6 py-12 text-white shadow-lg sm:px-10 lg:py-16">
        <div class="grid items-center gap-8 lg:grid-cols-[1.2fr_0.8fr]">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-amber-300 ring-1 ring-white/20">
                    Universidad Nacional del Altiplano · Bienestar Universitario
                </span>
                <h1 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">
                    Sistema de Tutoría y Alerta Temprana de Riesgo Académico
                </h1>
                <p class="mt-4 max-w-2xl text-sm leading-relaxed text-slate-200 sm:text-base">
                    Detectamos oportunamente dificultades académicas y de asistencia para conectar a cada estudiante con tutores académicos y apoyo psicológico confidencial.
                </p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ route('login') }}" class="boton bg-[#D97706] text-white shadow-xs hover:bg-amber-600">Ingresar a mi panel</a>
                    <a href="{{ route('simulador.publico') }}" class="boton bg-white text-[#0F2A4A] hover:bg-slate-100">Probar simulador de notas</a>
                </div>
            </div>

            <div class="rounded-xl border border-white/15 bg-white/8 p-5 backdrop-blur-xs">
                <p class="text-xs font-semibold tracking-wider text-amber-300 uppercase">Acompañamiento integral</p>
                <ul class="mt-4 space-y-3 text-sm text-slate-100">
                    <li class="flex items-start gap-2.5">
                        <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-emerald-500/20 text-xs text-emerald-300">✓</span>
                        <span><strong>Semáforo preventivo</strong> basado en promedio ponderado y porcentaje de asistencia.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-amber-500/20 text-xs text-amber-300">✓</span>
                        <span><strong>Asignación automática y balanceada</strong> con docentes tutores de tu escuela profesional.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-blue-500/20 text-xs text-blue-200">✓</span>
                        <span><strong>Confidencialidad clínica</strong> con cifrado en base de datos, verificación OTP y auditoría.</span>
                    </li>
                </ul>
            </div>
        </div>
    </section>

    <section class="mt-12" aria-labelledby="pasos">
        <h2 id="pasos" class="text-xl font-bold text-[#0F2A4A]">¿Cómo funciona el acompañamiento?</h2>
        <ol class="mt-4 grid gap-4 md:grid-cols-3">
            @foreach ([
                'Detección temprana' => 'Bienestar procesa los reportes académicos y activa alertas inmediatas cuando las notas o asistencias caen bajo el umbral.',
                'Asignación y citas' => 'El sistema asigna un tutor disponible y permite agendar sesiones académicas o psicológicas sin cruces de horario.',
                'Seguimiento continuo' => 'Cada sesión registra compromisos de mejora y consolida indicadores agregados para la toma de decisiones institucional.',
            ] as $paso => $descripcion)
                <li class="rounded-xl border border-slate-200 border-t-4 border-t-[#0F2A4A] bg-white p-5 shadow-2xs">
                    <span class="inline-flex rounded-md bg-amber-50 px-2 py-0.5 text-xs font-bold text-amber-800">Paso {{ $loop->iteration }}</span>
                    <h3 class="mt-2 font-bold text-[#0F2A4A]">{{ $paso }}</h3>
                    <p class="mt-1.5 text-sm text-slate-600">{{ $descripcion }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="mt-12 grid gap-4 md:grid-cols-2" aria-labelledby="apoyo">
        <h2 id="apoyo" class="sr-only">Orientación y hábitos de estudio</h2>
        <x-card titulo="Cuidado emocional y confidencialidad">
            <p class="text-sm leading-relaxed text-slate-600">El estrés por evaluaciones y la sobrecarga académica son frecuentes. El equipo de psicología brinda sesiones reservadas cuyo contenido clínico está cifrado y protegido por acceso exclusivo.</p>
        </x-card>
        <x-card titulo="Hábitos recomendados de estudio">
            <ul class="list-disc space-y-1.5 pl-5 text-sm text-slate-600">
                <li>Organiza tu semana en bloques cortos con pausas activas.</li>
                <li>Usa el simulador para proyectar qué nota necesitas en las unidades pendientes.</li>
                <li>Asiste a clase y coordina una cita con tu tutor antes del examen parcial.</li>
            </ul>
        </x-card>
    </section>

    <section class="mt-10" aria-labelledby="canales">
        <x-card titulo="Canales de orientación institucional">
            <dl class="grid gap-4 text-sm sm:grid-cols-3">
                <div><dt class="font-semibold text-[#0F2A4A]">Bienestar universitario</dt><dd class="text-slate-600">orientacion@unap.edu.pe</dd></div>
                <div><dt class="font-semibold text-[#0F2A4A]">Área de Psicología</dt><dd class="text-slate-600">psicologia@unap.edu.pe</dd></div>
                <div><dt class="font-semibold text-[#0F2A4A]">Horario de atención</dt><dd class="text-slate-600">Lunes a viernes, 08:00 – 16:00</dd></div>
            </dl>
        </x-card>
    </section>
@endsection
