<?php

namespace App\Services;

use App\Models\NotificacionSistema;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class LoginSecurityService
{
    public function estaBloqueado(User $user): bool
    {
        $this->expirarBloqueoLogin($user);

        if ($user->bloqueado_hasta?->isFuture()) {
            return true;
        }

        if ($user->intentos_fallidos >= $this->maxIntentosLogin()) {
            $this->bloquearLogin($user);

            return true;
        }

        return false;
    }

    public function registrarFalloLogin(User $user): bool
    {
        $this->expirarBloqueoLogin($user);
        $user->increment('intentos_fallidos');
        $user->refresh();

        if ($user->intentos_fallidos >= $this->maxIntentosLogin()) {
            $this->bloquearLogin($user);

            return true;
        }

        return false;
    }

    public function limpiarIntentosLogin(User $user): void
    {
        $user->forceFill([
            'intentos_fallidos' => 0,
            'bloqueado_hasta' => null,
        ])->save();
    }

    public function otpBloqueado(User $user): bool
    {
        $this->expirarBloqueoOtp($user);

        if ($user->otp_bloqueado_hasta?->isFuture()) {
            return true;
        }

        if ($user->otp_intentos >= $this->maxIntentosOtp()) {
            $this->bloquearOtp($user);

            return true;
        }

        return false;
    }

    public function registrarFalloOtp(User $user): bool
    {
        $this->expirarBloqueoOtp($user);
        $user->increment('otp_intentos');
        $user->refresh();

        if ($user->otp_intentos >= $this->maxIntentosOtp()) {
            $this->bloquearOtp($user);

            return true;
        }

        return false;
    }

    public function limpiarIntentosOtp(User $user): void
    {
        $user->forceFill([
            'otp_intentos' => 0,
            'otp_bloqueado_hasta' => null,
        ])->save();
    }

    public function segundosRestantes(?Carbon $hasta): int
    {
        if (! $hasta) {
            return 0;
        }

        return max(1, (int) now()->diffInSeconds($hasta, false));
    }

    private function expirarBloqueoLogin(User $user): void
    {
        if ($user->bloqueado_hasta?->isPast()) {
            $user->forceFill([
                'intentos_fallidos' => 0,
                'bloqueado_hasta' => null,
            ])->save();
        }
    }

    private function expirarBloqueoOtp(User $user): void
    {
        if ($user->otp_bloqueado_hasta?->isPast()) {
            $user->forceFill([
                'otp_intentos' => 0,
                'otp_bloqueado_hasta' => null,
            ])->save();
        }
    }

    private function bloquearLogin(User $user): void
    {
        $user->forceFill([
            'bloqueado_hasta' => now()->addMinutes((int) config('security.login.bloqueo_minutos', 15)),
        ])->save();

        $this->alertar($user, 'login');
    }

    private function bloquearOtp(User $user): void
    {
        $user->forceFill([
            'otp_bloqueado_hasta' => now()->addMinutes((int) config('security.otp.bloqueo_minutos', 15)),
        ])->save();

        $this->alertar($user, 'otp');
    }

    private function alertar(User $user, string $tipo): void
    {
        Log::warning("security.{$tipo}.bloqueado", [
            'user_id' => $user->id,
            'tipo' => $tipo,
        ]);

        NotificacionSistema::create([
            'user_id' => $user->id,
            'tipo' => 'seguridad_'.$tipo,
            'titulo' => $tipo === 'otp'
                ? 'Bloqueo temporal de verificación OTP'
                : 'Bloqueo temporal de inicio de sesión',
            'mensaje' => 'Se detectaron varios intentos fallidos. Por seguridad, el acceso quedó bloqueado temporalmente.',
            'datos_json' => ['motivo' => 'intentos_fallidos'],
        ]);
    }

    private function maxIntentosLogin(): int
    {
        return max(1, (int) config('security.login.max_intentos', 5));
    }

    private function maxIntentosOtp(): int
    {
        return max(1, (int) config('security.otp.max_intentos', 5));
    }
}
