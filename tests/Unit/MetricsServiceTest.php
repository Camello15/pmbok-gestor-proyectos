<?php

namespace Tests\Unit;

use App\Models\Project;
use App\Services\MetricsService;
use Tests\TestCase;

class MetricsServiceTest extends TestCase
{
    public function test_registra_peticiones_latencia_y_memoria(): void
    {
        $metrics = app(MetricsService::class);
        $metrics->observeRequest('GET', 'proyectos', 200, 0.042);
        $metrics->observeRequest('GET', 'proyectos', 500, 0.3);

        $out = $metrics->render();

        $this->assertStringContainsString('pmbok_http_requests_total{method="GET",route="proyectos",status="200"} 1', $out);
        $this->assertStringContainsString('pmbok_http_requests_total{method="GET",route="proyectos",status="500"} 1', $out);
        $this->assertStringContainsString('pmbok_http_request_duration_seconds_bucket{method="GET",route="proyectos",le="0.05"} 1', $out);
        $this->assertStringContainsString('pmbok_php_memory_peak_bytes', $out);
    }

    public function test_expone_proyectos_por_fase_y_estado(): void
    {
        Project::factory()->count(2)->create();

        $out = app(MetricsService::class)->render();

        $this->assertStringContainsString('pmbok_projects{phase="inicio",status="activo"} 2', $out);
        $this->assertStringContainsString('pmbok_projects{phase="cierre",status="cerrado"} 0', $out);
    }
}
