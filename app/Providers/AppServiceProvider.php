<?php

namespace App\Providers;

use App\Services\AuditService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Prometheus\CollectorRegistry;
use Prometheus\Storage\APCng;
use Prometheus\Storage\InMemory;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AuditService::class);

        $this->app->singleton(CollectorRegistry::class, function () {
            $adapter = config('metrics.storage') === 'apcu' && extension_loaded('apcu') && apcu_enabled()
                ? new APCng
                : new InMemory;

            return new CollectorRegistry($adapter, false);
        });
    }

    public function boot(): void
    {
        // URLs en español: /proyectos/crear, /proyectos/{id}/editar
        Route::resourceVerbs(['create' => 'crear', 'edit' => 'editar']);
        Paginator::defaultView('pagination.simple');

        // Límite de intentos de inicio de sesión por IP (configurable para la prueba de carga de CI).
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute((int) config('auth.login_rate_limit'))->by($request->ip()));

        // Spec 002: los eventos de autenticación quedan en la bitácora.
        Event::listen(Login::class, function (Login $event) {
            /** @var \App\Models\User $user */
            $user = $event->user;
            app(AuditService::class)->record('sesion.inicio', $user, [], [], $user);
        });

        Event::listen(Logout::class, function (Logout $event) {
            if ($event->user) {
                /** @var \App\Models\User $user */
                $user = $event->user;
                app(AuditService::class)->record('sesion.cierre', $user, [], [], $user);
            }
        });

        Event::listen(Failed::class, function (Failed $event) {
            app(AuditService::class)->record('sesion.fallida', null, [], [
                'email' => $event->credentials['email'] ?? null,
            ]);
        });

        Event::listen(PasswordReset::class, function (PasswordReset $event) {
            /** @var \App\Models\User $user */
            $user = $event->user;
            app(AuditService::class)->record('usuario.password_restablecida', $user, [], [], $user);
        });
    }
}
