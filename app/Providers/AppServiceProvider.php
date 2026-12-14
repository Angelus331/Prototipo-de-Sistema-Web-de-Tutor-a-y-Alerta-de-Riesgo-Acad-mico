<?php

namespace App\Providers;

use App\Contracts\IAsignacionTutor;
use App\Contracts\INotificacion;
use App\Models\SesionTutoria;
use App\Policies\SesionTutoriaPolicy;
use App\Services\AsignacionService;
use App\Services\NotificacionService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
    }
}