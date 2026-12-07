<?php

namespace App\Services;

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use Prometheus\CollectorRegistry;
use Prometheus\RenderTextFormat;

/**
 * Métricas de Prometheus (spec 011).
 *
 * Técnicas:   pmbok_http_requests_total, pmbok_http_request_duration_seconds,
 *             pmbok_php_memory_peak_bytes
 * De negocio: pmbok_projects (por fase y estado), calculadas en cada scrape.
 */
class MetricsService
{
    public function __construct(private readonly CollectorRegistry $registry) {}

    public function observeRequest(string $method, string $route, int $status, float $seconds): void
    {
        $ns = (string) config('metrics.namespace');
        $labels = [$method, $route, (string) $status];

        $this->registry
            ->getOrRegisterCounter($ns, 'http_requests_total', 'Peticiones HTTP atendidas', ['method', 'route', 'status'])
            ->inc($labels);

        $this->registry
            ->getOrRegisterHistogram(
                $ns,
                'http_request_duration_seconds',
                'Latencia de las peticiones HTTP en segundos',
                ['method', 'route'],
                config('metrics.buckets'),
            )
            ->observe($seconds, [$method, $route]);

        $this->registry
            ->getOrRegisterGauge($ns, 'php_memory_peak_bytes', 'Pico de memoria del proceso PHP en bytes')
            ->set(memory_get_peak_usage(true));
    }

    public function render(): string
    {
        $this->refreshBusinessGauges();

        return (new RenderTextFormat)->render($this->registry->getMetricFamilySamples());
    }

    private function refreshBusinessGauges(): void
    {
        $gauge = $this->registry->getOrRegisterGauge(
            (string) config('metrics.namespace'),
            'projects',
            'Proyectos del portafolio por fase y estado',
            ['phase', 'status'],
        );

        foreach (Phase::cases() as $phase) {
            foreach (ProjectStatus::cases() as $status) {
                $count = Project::where('current_phase', $phase->value)
                    ->where('status', $status->value)
                    ->count();
                $gauge->set($count, [$phase->value, $status->value]);
            }
        }
    }
}
