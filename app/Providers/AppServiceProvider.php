<?php

namespace App\Providers;

use App\Contracts\IAsignacionTutor;
use App\Contracts\INotificacion;
use App\Models\SesionTutoria;
use App\Policies\SesionTutoriaPolicy;
use App\Services\AsignacionService;
use App\Services\NotificacionService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(IAsignacionTutor::class, AsignacionService::class);
        $this->app->bind(INotificacion::class, NotificacionService::class);
    }

    public function boot(): void
    {
        // EnviarAlertaRiesgoListener se registra automáticamente por auto-discovery de Laravel 12.
        Gate::policy(SesionTutoria::class, SesionTutoriaPolicy::class);

        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }

        $this->configurarLimitesDeSeguridad();
    }

    private function configurarLimitesDeSeguridad(): void
    {
        RateLimiter::for('login', function (Request $request) {
            return [
                Limit::perMinute(max(1, (int) config('security.login.rate_por_minuto', 10)))
                    ->by(Str::lower((string) $request->input('email')).'|'.$request->ip())
                    ->response(fn (Request $request, array $headers) => $this->respuestaLimite($headers)),
                Limit::perMinute(max(1, (int) config('security.login.rate_por_ip', 30)))
                    ->by($request->ip())
                    ->response(fn (Request $request, array $headers) => $this->respuestaLimite($headers)),
            ];
        });

        RateLimiter::for('otp', function (Request $request) {
            return [
                Limit::perMinute(max(1, (int) config('security.otp.rate_por_minuto', 10)))
                    ->by((string) $request->input('token_temporal').'|'.$request->ip())
                    ->response(fn (Request $request, array $headers) => $this->respuestaLimite($headers)),
                Limit::perMinute(max(1, (int) config('security.otp.rate_por_ip', 30)))
                    ->by($request->ip())
                    ->response(fn (Request $request, array $headers) => $this->respuestaLimite($headers)),
            ];
        });

        RateLimiter::for('activacion', function (Request $request) {
            return [
                Limit::perMinute(max(1, (int) config('security.activacion.rate_por_minuto', 5)))
                    ->by(Str::lower((string) $request->input('email')).'|'.$request->ip())
                    ->response(fn (Request $request, array $headers) => $this->respuestaLimite($headers)),
                Limit::perMinute(max(1, (int) config('security.activacion.rate_por_ip', 20)))
                    ->by($request->ip())
                    ->response(fn (Request $request, array $headers) => $this->respuestaLimite($headers)),
            ];
        });
    }

    private function respuestaLimite(array $headers): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'mensaje' => 'Demasiadas solicitudes. Intente nuevamente más tarde.',
            'data' => [],
            'errores' => [],
        ], 429, $headers);
    }
}
