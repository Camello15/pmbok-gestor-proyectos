<?php

namespace App\Http\Middleware;

use App\Services\MetricsService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Registra latencia, código de estado y memoria de cada petición (spec 011).
 * La etiqueta "route" usa el patrón de la ruta (p. ej. "proyectos/{project}")
 * para no disparar la cardinalidad.
 */
class RecordPrometheusMetrics
{
    public function __construct(private readonly MetricsService $metrics) {}

    public function handle(Request $request, Closure $next): Response
    {
        $start = hrtime(true);

        $response = $next($request);

        if (config('metrics.enabled') && ! $request->is('metrics')) {
            $route = $request->route();
            $pattern = $route instanceof Route ? $route->uri() : 'sin_ruta';

            try {
                $this->metrics->observeRequest(
                    $request->method(),
                    $pattern,
                    $response->getStatusCode(),
                    (hrtime(true) - $start) / 1e9,
                );
            } catch (Throwable $e) {
                // Las métricas nunca deben romper una petición de negocio.
                report($e);
            }
        }

        return $response;
    }
}
