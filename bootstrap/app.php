<?php

use App\Http\Middleware\EnsureProjectPhase;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\RecordPrometheusMetrics;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('web')->group(base_path('routes/cmi.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(RecordPrometheusMetrics::class);
        $middleware->appendToGroup('web', EnsureUserIsActive::class);
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'phase' => EnsureProjectPhase::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
