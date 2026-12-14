@extends('layouts.guest', ['titulo' => 'Activar cuenta'])

@section('contenido')
    <div x-data="authActivacion" class="mx-auto max-w-md space-y-4">
        <p class="alerta-error" role="alert" x-show="error" x-cloak x-text="error"></p>
        <p class="alerta-exito" role="status" x-show="aviso" x-cloak x-text="aviso"></p>

        <x-card>
            <div class="mb-5">
                <span class="grid size-11 place-items-center rounded-xl bg-sky-950 font-serif text-lg font-bold text-white" aria-hidden="true">U</span>
                <p class="mt-4 text-[11px] font-semibold tracking-[0.18em] text-sky-800 uppercase">Seguridad</p>
                <h1 class="mt-1 font-serif text-2xl font-bold tracking-tight text-slate-950">Activa tu cuenta</h1>
                <p class="mt-2 text-sm text-slate-600">Crea tu contraseña para comenzar a usar el sistema institucional de tutoría.</p>
            </div>

            <p x-show="!token" x-cloak class="alerta-aviso">Para activar tu cuenta abre el enlace que llegó a tu correo. Si venció o no llegó, solicita uno nuevo en la sección inferior.</p>

            <form x-show="token" @submit.prevent="activar()" class="space-y-4" novalidate>
                <div>
                    <label for="password" class="etiqueta">Nueva contraseña</label>
                    <input id="password" :type="verPassword ? 'text' : 'password'" type="password" autocomplete="new-password" class="campo" x-model="password"
                           :aria-invalid="Boolean(errores.password)" aria-describedby="error-password">
                    <x-form-error campo="password" />
                </div>
                <div>
                    <label for="password_confirmation" class="etiqueta">Confirma la contraseña</label>
                    <input id="password_confirmation" :type="verPassword ? 'text' : 'password'" type="password" autocomplete="new-password" class="campo" x-model="confirmacion"
                           :aria-invalid="Boolean(errores.password_confirmation)" aria-describedby="error-password_confirmation">
                    <x-form-error campo="password_confirmation" />
                </div>
                <label class="flex items-center gap-2 text-sm font-medium text-slate-700"><input type="checkbox" x-model="verPassword"> Mostrar contraseñas</label>
                <x-form-error campo="token" />
                <button type="submit" class="boton-primario w-full" :disabled="cargando" x-text="cargando ? 'Procesando…' : 'Activar cuenta'">Activar cuenta</button>
            </form>
        </x-card>

        <x-card titulo="¿El enlace venció o no llegó?">
            <form @submit.prevent="reenviar()" class="space-y-3">
                <div>
                    <label for="email" class="etiqueta">Correo institucional</label>
                    <input id="email" type="email" autocomplete="email" required class="campo" x-model="email"
                           :aria-invalid="Boolean(errores.email)" aria-describedby="error-email">
                    <x-form-error campo="email" />
                </div>
                <button type="submit" class="boton-secundario" :disabled="cargando">Reenviar activación</button>
            </form>
        </x-card>
    </div>
@endsection
