@extends('layouts.guest', ['titulo' => 'Iniciar sesión'])

@section('contenido')
    <div x-data="authLogin" class="mx-auto max-w-md">
        <x-card>
            <div class="mb-6">
                <span class="grid size-11 place-items-center rounded-xl bg-sky-950 font-serif text-lg font-bold text-white" aria-hidden="true">U</span>
                <p class="mt-4 text-[11px] font-semibold tracking-[0.18em] text-sky-800 uppercase">Acceso institucional</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight" x-text="paso === 'otp' ? 'Verifica tu identidad' : 'Iniciar sesión'">Iniciar sesión</h1>
                <p class="mt-2 text-sm text-slate-600" x-show="paso === 'credenciales'">Ingresa con tu correo institucional para acceder a tu panel de tutoría.</p>
            </div>

            <p class="alerta-exito mb-4" role="status" x-show="aviso" x-cloak x-text="aviso"></p>
            <p class="alerta-error mb-4" role="alert" x-show="error" x-cloak x-text="error"></p>

            <form x-show="paso === 'credenciales'" @submit.prevent="iniciarSesion()" class="space-y-4">
                <div>
                    <span class="inline-flex items-center rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-amber-300">Acceso seguro con MFA (OTP)</span>
                    <h2 class="mt-4 text-2xl font-extrabold leading-tight">Portal Institucional de Tutoría UNAP</h2>
                    <p class="mt-3 text-sm leading-relaxed text-slate-200">
                        Ingresa con tu correo institucional <strong>@unap.edu.pe</strong>. Por seguridad, validaremos tu identidad enviando un código temporal de 6 dígitos.
                    </p>
                </div>

                <div class="mt-8 space-y-3 border-t border-white/15 pt-6 text-xs text-slate-200">
                    <p class="font-semibold text-amber-300">¿Solo quieres proyectar tus notas?</p>
                    <p>Puedes calcular escenarios académicos sin iniciar sesión desde el simulador público.</p>
                    <a href="{{ route('simulador.publico') }}" class="boton mt-2 bg-white/10 text-white ring-1 ring-white/30 hover:bg-white/20">Ir al simulador público</a>
                </div>
            </div>

            <div class="p-6 sm:p-8">
                <h1 class="text-2xl font-bold text-[#0F2A4A]" x-text="paso === 'otp' ? 'Verificación en dos pasos' : 'Iniciar sesión'">Iniciar sesión</h1>
                <p class="mt-1 text-sm text-slate-500" x-text="paso === 'otp' ? 'Ingresa el código de 6 dígitos enviado a tu correo.' : 'Accede según tu rol: Bienestar, Tutor, Estudiante o Autoridad.'"></p>

                <p class="alerta-exito mt-4" role="status" x-show="aviso" x-cloak x-text="aviso"></p>
                <p class="alerta-error mt-4" role="alert" x-show="error" x-cloak x-text="error"></p>

                <form x-show="paso === 'credenciales'" @submit.prevent="iniciarSesion()" class="mt-6 space-y-4">
                    <div>
                        <label for="email" class="etiqueta">Correo institucional</label>
                        <input id="email" type="email" autocomplete="email" required placeholder="usuario@unap.edu.pe" class="campo" x-model="email" @input="cuentaPendiente = false"
                               :aria-invalid="Boolean(errores.email)">
                    </div>
                    <div>
                        <label for="password" class="etiqueta">Contraseña</label>
                        <div class="flex gap-2">
                            <input id="password" :type="verPassword ? 'text' : 'password'" type="password" autocomplete="current-password" required class="campo" x-model="password"
                                   :aria-invalid="Boolean(errores.password)" aria-describedby="error-password">
                            <button type="button" class="boton-secundario shrink-0" @click="verPassword = !verPassword" :aria-pressed="verPassword"
                                    x-text="verPassword ? 'Ocultar' : 'Mostrar'">Mostrar</button>
                        </div>
                        <x-form-error campo="password" />
                    </div>
                    <button type="submit" class="boton-primario w-full py-2.5" :disabled="cargando" x-text="cargando ? 'Validando credenciales…' : 'Continuar'">Continuar</button>

                    <p class="text-center text-sm text-slate-600" x-show="cuentaPendiente" x-cloak>
                        ¿No recibiste el enlace o ya venció?
                        <button type="button" class="enlace" @click="reenviarActivacion()" :disabled="cargando">Reenviar activación</button>
                    </p>
                </form>

                <form x-show="paso === 'otp'" x-cloak @submit.prevent="verificar()" class="mt-6 space-y-5" novalidate>
                    <p class="rounded-lg bg-slate-50 px-3.5 py-2.5 text-sm text-slate-700">
                        Código enviado a <strong class="text-[#0F2A4A]" x-text="destino"></strong>.
                    </p>

                    <div>
                        <label class="etiqueta">Código OTP de 6 dígitos</label>
                        <div class="mt-2 flex justify-between gap-2" @paste="pegarOtp($event)">
                            @for ($i = 0; $i < 6; $i++)
                                <input type="text" inputmode="numeric" maxlength="1" autocomplete="one-time-code"
                                       class="otp-casilla"
                                       x-ref="otp{{ $i }}"
                                       aria-label="Dígito {{ $i + 1 }} del código OTP"
                                       :value="digitos[{{ $i }}]"
                                       @input="actualizarDigito({{ $i }}, $event)"
                                       @keydown="retrocederDigito({{ $i }}, $event)">
                            @endfor
                        </div>
                        <x-form-error campo="codigo_otp" />
                    </div>

                    <div class="flex items-center justify-between text-xs">
                        <p class="text-slate-600" x-show="segundos > 0">Expira en <strong class="font-mono text-[#0F2A4A]" x-text="tiempoRestante"></strong></p>
                        <p class="font-medium text-rose-700" x-show="segundos === 0">El código venció. Solicita uno nuevo.</p>
                        <button type="button" class="enlace" @click="iniciarSesion()" :disabled="cargando">Reenviar código</button>
                    </div>

                    <button type="submit" class="boton-primario w-full py-2.5" :disabled="cargando || segundos === 0" x-text="cargando ? 'Verificando…' : 'Verificar e ingresar'">Verificar e ingresar</button>

                    <div class="text-center text-sm">
                        <button type="button" class="enlace" @click="volver()">← Cambiar cuenta</button>
                    </div>

                    @if (app()->isLocal())
                        <p class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-500">
                            Entorno local: revisa el correo en Mailpit (<code>http://127.0.0.1:8025</code>) o en <code>storage/logs/laravel.log</code>.
                        </p>
                    @endif
                </form>
            </div>
        </div>
    </div>
@endsection
