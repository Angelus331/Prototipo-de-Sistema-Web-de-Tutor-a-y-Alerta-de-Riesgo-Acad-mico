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
                    <label for="email" class="etiqueta">Correo institucional</label>
                    <input id="email" type="email" autocomplete="email" required class="campo" x-model="email" @input="cuentaPendiente = false"
                           :aria-invalid="Boolean(errores.email)">
                </div>
                <div>
                    <label for="password" class="etiqueta">Contraseña</label>
                    <div class="flex gap-2">
                        <input id="password" :type="verPassword ? 'text' : 'password'" type="password" autocomplete="current-password" required class="campo" x-model="password"
                               :aria-invalid="Boolean(errores.password)" aria-describedby="error-password">
                        <button type="button" class="boton-secundario" @click="verPassword = !verPassword" :aria-pressed="verPassword"
                                x-text="verPassword ? 'Ocultar' : 'Mostrar'">Mostrar</button>
                    </div>
                    <x-form-error campo="password" />
                </div>
                <button type="submit" class="boton-primario w-full" :disabled="cargando" x-text="cargando ? 'Ingresando…' : 'Continuar'">Continuar</button>

                <p class="text-center text-sm text-slate-600" x-show="cuentaPendiente" x-cloak>
                    ¿No recibiste el enlace o ya venció?
                    <button type="button" class="enlace" @click="reenviarActivacion()" :disabled="cargando">Reenviar activación</button>
                </p>
            </form>

            <form x-show="paso === 'otp'" x-cloak @submit.prevent="verificar()" class="space-y-4" novalidate>
                <p class="text-sm text-slate-700">Enviamos un código de 6 dígitos a <strong x-text="destino"></strong>.</p>
                <div>
                    <label for="codigo_otp" class="etiqueta">Código de verificación</label>
                    <input id="codigo_otp" x-ref="codigo" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                           class="campo text-center text-2xl tracking-[0.5em]" x-model="codigo"
                           :aria-invalid="Boolean(errores.codigo_otp)" aria-describedby="error-codigo_otp">
                    <x-form-error campo="codigo_otp" />
                </div>
                <p class="text-sm text-slate-600" x-show="segundos > 0">El código vence en <span x-text="tiempoRestante"></span>.</p>
                <p class="text-sm text-rose-700" x-show="segundos === 0">El código venció. Solicita uno nuevo.</p>
                <button type="submit" class="boton-primario w-full" :disabled="cargando || segundos === 0" x-text="cargando ? 'Verificando…' : 'Verificar'">Verificar</button>
                <div class="flex justify-between text-sm">
                    <button type="button" class="enlace" @click="volver()">Volver</button>
                    <button type="button" class="enlace" @click="iniciarSesion()" :disabled="cargando">Reenviar código</button>
                </div>
                @if (app()->isLocal())
                    <p class="text-xs text-slate-500">Entorno local: revisa Mailpit en http://127.0.0.1:8025</p>
                @endif
            </form>
        </x-card>
    </div>
@endsection
