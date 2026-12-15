<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoCuenta;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\ActivarCuentaNotification;
use App\Notifications\OtpCodeNotification;
use App\Services\AuditService;
use App\Services\LoginSecurityService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    use ApiResponse;

    public function __construct(
        private AuditService $audit,
        private LoginSecurityService $security,
    ) {}

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', strtolower(trim((string) $data['email'])))->first();

        if ($user && $this->security->estaBloqueado($user)) {
            $this->audit->log($user->id, 'auth.login.bloqueado', 'users', $user->id, ['motivo' => 'bloqueo_vigente'], $request);

            return $this->respuestaBloqueo(
                'Cuenta bloqueada temporalmente por intentos fallidos.',
                $this->security->segundosRestantes($user->bloqueado_hasta)
            );
        }

        // Una cuenta sin activar no tiene contraseña: se informa antes de comprobar credenciales.
        if ($user && $user->activo && $user->estado_cuenta === EstadoCuenta::PENDIENTE_ACTIVACION) {
            return $this->fail('Cuenta pendiente de activación.', [], 403, [
                'estado_cuenta' => EstadoCuenta::PENDIENTE_ACTIVACION->value,
            ]);
        }

        if (! $user || ! $user->password || ! Hash::check($data['password'], $user->password)) {
            if ($user) {
                $bloqueado = $this->security->registrarFalloLogin($user);
                $this->audit->log($user->id, 'auth.login.fallido', 'users', $user->id, [
                    'motivo' => 'credenciales_invalidas',
                ], $request);

                if ($bloqueado) {
                    $this->audit->log($user->id, 'auth.login.bloqueado', 'users', $user->id, [
                        'motivo' => 'maximo_intentos',
                    ], $request);

                    return $this->respuestaBloqueo(
                        'Cuenta bloqueada temporalmente por intentos fallidos.',
                        $this->security->segundosRestantes($user->bloqueado_hasta)
                    );
                }
            }

            throw ValidationException::withMessages(['email' => ['Credenciales inválidas.']]);
        }

        $this->security->limpiarIntentosLogin($user);

        if (! $this->puedeIniciarSesion($user)) {
            return $this->fail('Cuenta no activa.', [], 403);
        }

        if (! $user->mfa_habilitado) {
            $user->forceFill([
                'otp_codigo_hash' => null,
                'otp_expira_en' => null,
                'otp_intentos' => 0,
                'otp_bloqueado_hasta' => null,
                'ultimo_acceso_at' => now(),
            ])->save();
            $user->tokens()->delete();
            $token = $user->createToken('api')->plainTextToken;
            $this->audit->log($user->id, 'auth.login.sin_mfa', 'users', $user->id, [], $request);

            return $this->ok($this->respuestaAutenticacion($user, $token), 'Autenticación exitosa.');
        }

        $code = (string) random_int(100000, 999999);
        $minutes = (int) config('tutoria.otp_expiracion_minutos', 10);
        $user->forceFill([
            'otp_codigo_hash' => Hash::make($code),
            'otp_expira_en' => now()->addMinutes($minutes),
            'otp_intentos' => 0,
            'otp_bloqueado_hasta' => null,
        ])->save();

        $tempToken = Str::uuid()->toString();
        Cache::put('otp:'.$tempToken, $user->id, now()->addMinutes($minutes));
        $user->notify(new OtpCodeNotification($code, $minutes));
        $this->audit->log($user->id, 'auth.login.otp_enviado', 'users', $user->id, [], $request);

        return $this->ok([
            'requiere_mfa' => true,
            'token_temporal' => $tempToken,
            'destino_otp' => $this->maskEmail($user->email),
        ], 'OTP enviado.');
    }

    public function verificarOtp(Request $request)
    {
        $data = $request->validate([
            'token_temporal' => ['required', 'string'],
            'codigo_otp' => ['required', 'digits:6'],
        ]);

        $userId = Cache::get('otp:'.$data['token_temporal']);
        $user = $userId ? User::find($userId) : null;
        if (! $user || ! $user->otp_codigo_hash || ! $user->otp_expira_en || now()->greaterThan($user->otp_expira_en)) {
            return $this->fail('OTP inválido o expirado.', [], 422);
        }
        if (! $this->puedeIniciarSesion($user)) {
            return $this->fail('Cuenta no activa.', [], 403);
        }
        if ($this->security->otpBloqueado($user)) {
            $this->audit->log($user->id, 'auth.otp.bloqueado', 'users', $user->id, ['motivo' => 'bloqueo_vigente'], $request);

            return $this->respuestaBloqueo(
                'Máximo de intentos OTP excedido. Intente nuevamente más tarde.',
                $this->security->segundosRestantes($user->otp_bloqueado_hasta)
            );
        }
        if (! Hash::check($data['codigo_otp'], $user->otp_codigo_hash)) {
            $bloqueado = $this->security->registrarFalloOtp($user);
            $this->audit->log($user->id, 'auth.otp.fallido', 'users', $user->id, ['motivo' => 'codigo_invalido'], $request);

            if ($bloqueado) {
                $this->audit->log($user->id, 'auth.otp.bloqueado', 'users', $user->id, ['motivo' => 'maximo_intentos'], $request);

                return $this->respuestaBloqueo(
                    'Máximo de intentos OTP excedido. Intente nuevamente más tarde.',
                    $this->security->segundosRestantes($user->otp_bloqueado_hasta)
                );
            }

            return $this->fail('OTP inválido.', [], 422);
        }

        $user->forceFill([
            'otp_codigo_hash' => null,
            'otp_expira_en' => null,
            'otp_intentos' => 0,
            'otp_bloqueado_hasta' => null,
            'ultimo_acceso_at' => now(),
        ])->save();
        Cache::forget('otp:'.$data['token_temporal']);
        $user->tokens()->delete();
        $token = $user->createToken('api')->plainTextToken;
        $this->audit->log($user->id, 'auth.otp.verificado', 'users', $user->id, [], $request);

        return $this->ok($this->respuestaAutenticacion($user, $token), 'Autenticación exitosa.');
    }

    public function activarCuenta(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $hash = hash('sha256', $data['token']);
        $user = User::where('activation_token_hash', $hash)->first();
        if (! $user || ! $user->activation_token_expira_en || now()->greaterThan($user->activation_token_expira_en)) {
            return $this->fail('Token de activación inválido o expirado.', [], 422);
        }

        $user->forceFill([
            'password' => $data['password'],
            'estado_cuenta' => EstadoCuenta::ACTIVA,
            'activated_at' => now(),
            'activation_token_hash' => null,
            'activation_token_expira_en' => null,
        ])->save();
        $this->audit->log($user->id, 'auth.cuenta.activada', 'users', $user->id, [], $request);

        return $this->ok(['activada' => true], 'Cuenta activada. Ya puede iniciar sesión.');
    }

    public function reenviarActivacion(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', strtolower(trim((string) $data['email'])))->first();
        if (! $user) {
            return $this->fail('Usuario no encontrado.', [], 404);
        }
        if ($user->estado_cuenta !== EstadoCuenta::PENDIENTE_ACTIVACION) {
            return $this->fail('La cuenta no está pendiente de activación.', [], 422);
        }

        $plainToken = Str::random(64);
        $hours = (int) config('tutoria.activacion_expiracion_horas', 24);
        $user->forceFill([
            'activation_token_hash' => hash('sha256', $plainToken),
            'activation_token_expira_en' => now()->addHours($hours),
        ])->save();

        $url = rtrim(config('app.url'), '/').'/activar-cuenta?token='.$plainToken;
        $user->notify(new ActivarCuentaNotification($url, $hours));
        $this->audit->log($request->user()?->id, 'auth.activacion.reenviada', 'users', $user->id, ['email' => $user->email], $request);

        return $this->ok(['enviado' => true], 'Enlace de activación reenviado.');
    }

    public function logout(Request $request)
    {
        $request->user()?->currentAccessToken()?->delete();

        return $this->ok(['logout' => true], 'Sesión cerrada.');
    }

    public function me(Request $request)
    {
        $u = $request->user();

        return $this->ok([
            'id' => $u->id,
            'email' => $u->email,
            'nombres' => $u->nombres,
            'apellidos' => $u->apellidos,
            'rol' => $u->rol?->value ?? $u->rol,
            'estado_cuenta' => $u->estado_cuenta?->value ?? $u->estado_cuenta,
            'tipo_especialista' => $u->tutor?->tipo_especialista?->value,
        ]);
    }

    private function respuestaAutenticacion(User $user, string $token): array
    {
        return [
            'access_token' => $token,
            'token_type' => 'Bearer',
            'usuario' => [
                'id' => $user->id,
                'nombres' => $user->nombres,
                'apellidos' => $user->apellidos,
                'email' => $user->email,
                'rol' => $user->rol?->value ?? $user->rol,
                'tipo_especialista' => $user->tutor?->tipo_especialista?->value,
            ],
            'ruta_inicio' => $this->rutaInicio($user->rol?->value ?? $user->rol),
        ];
    }

    private function puedeIniciarSesion(User $user): bool
    {
        return $user->activo && $user->estado_cuenta === EstadoCuenta::ACTIVA;
    }

    private function respuestaBloqueo(string $mensaje, int $segundos): JsonResponse
    {
        return $this->fail($mensaje, [], 429)
            ->header('Retry-After', (string) max(1, $segundos));
    }

    private function maskEmail(string $email): string
    {
        [$name, $domain] = explode('@', $email);
        $prefix = substr($name, 0, min(4, strlen($name)));

        return $prefix.'***@'.$domain;
    }

    private function rutaInicio(string $rol): string
    {
        return match ($rol) {
            'estudiante' => '/estudiante/dashboard',
            'tutor' => '/tutor/dashboard',
            'bienestar' => '/bienestar/dashboard',
            'autoridad' => '/autoridad/dashboard',
            default => '/',
        };
    }
}
