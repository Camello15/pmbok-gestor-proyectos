<?php

namespace Tests\Feature;

use Tests\TestCase;

class StatusAndMetricsTest extends TestCase
{
    public function test_la_pagina_de_estado_responde_y_ve_la_base_de_datos(): void
    {
        $this->getJson('/estado')
            ->assertOk()
            ->assertJson(['database' => 'ok', 'app' => config('app.name')]);

        $this->get('/estado')->assertOk()->assertSee('Estado del sistema');
    }

    public function test_metrics_expone_las_peticiones_atendidas(): void
    {
        $this->get('/login')->assertOk();

        $this->get('/metrics')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; version=0.0.4; charset=utf-8')
            ->assertSee('pmbok_http_requests_total{method="GET",route="login",status="200"}', false);
    }

    public function test_metrics_exige_token_si_esta_configurado(): void
    {
        config(['metrics.token' => 'secreto']);

        $this->get('/metrics')->assertUnauthorized();
        $this->get('/metrics', ['Authorization' => 'Bearer secreto'])->assertOk();
    }
}
