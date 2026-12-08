<?php

namespace Tests\Feature;

use App\Enums\Phase;
use App\Models\Baseline;
use App\Models\ChangeRequest;
use App\Models\ClientDeliverable;
use App\Models\EvmSnapshot;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\ProjectClosure;
use App\Models\Risk;
use App\Models\Task;
use App\Services\ClosureService;
use App\Services\ScorecardService;
use Database\Seeders\DemoSeeder;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    public function test_crea_un_proyecto_en_cada_fase_con_sus_artefactos(): void
    {
        $this->seed(DemoSeeder::class);

        $phases = Project::all()->mapWithKeys(fn (Project $p) => [$p->code => $p->current_phase])->all();
        $this->assertSame([
            'PRY-001' => Phase::Inicio,
            'PRY-002' => Phase::Planificacion,
            'PRY-003' => Phase::Ejecucion,
            'PRY-004' => Phase::SeguimientoControl,
            'PRY-005' => Phase::Cierre,
        ], collect($phases)->sortKeys()->all());

        $id = fn (string $code) => (string) Project::where('code', $code)->first()->getKey();

        // Inicio: acta pendiente del sponsor en PRY-001, aprobada en el resto.
        $this->assertSame(ProjectCharter::STATUS_PENDING, ProjectCharter::where('project_id', $id('PRY-001'))->first()->status);
        $this->assertSame(ProjectCharter::STATUS_APPROVED, ProjectCharter::where('project_id', $id('PRY-002'))->first()->status);

        // Planificación: PRY-002 tiene cronograma pero aún no línea base; los siguientes sí.
        $this->assertFalse(Baseline::where('project_id', $id('PRY-002'))->exists());
        $this->assertTrue(Baseline::where('project_id', $id('PRY-003'))->exists());

        // Ejecución: el tablero de PRY-003 tiene tareas hechas y en curso.
        $statuses = Task::where('project_id', $id('PRY-003'))->get()->pluck('status')->unique()->sort()->values()->all();
        $this->assertContains('hecho', $statuses);
        $this->assertContains('en_curso', $statuses);

        // Cierre: todos los entregables del cliente de PRY-005 están aceptados.
        $this->assertSame(0, ClientDeliverable::where('project_id', $id('PRY-005'))->where('status', '!=', 'aceptado')->count());
        $closure = ProjectClosure::where('project_id', $id('PRY-005'))->firstOrFail();
        $this->assertNotNull($closure->formal_acceptance_confirmed_at);
        $this->assertNotNull($closure->final_report);

        // Seguimiento y control usa los servicios de Spec 008 y completa sus entregables automáticos.
        foreach (['PRY-004', 'PRY-005'] as $code) {
            $seguimientoId = $id($code);
            $this->assertTrue(EvmSnapshot::where('project_id', $seguimientoId)->exists());
            $this->assertTrue(ChangeRequest::where('project_id', $seguimientoId)
                ->where('status', ChangeRequest::STATUS_REJECTED)
                ->exists());
            $this->assertTrue(Risk::where('project_id', $seguimientoId)
                ->where('severity_level', 'alta')
                ->where('status', 'abierto')
                ->exists());
            $this->assertTrue(LessonLearned::where('project_id', $seguimientoId)->exists());
        }
        $followUpProject = Project::where('code', 'PRY-004')->firstOrFail();
        foreach (['informe_valor_ganado', 'seguimiento_riesgos', 'control_cambios', 'lecciones_en_curso'] as $key) {
            $deliverable = collect($followUpProject->deliverables)->firstWhere('key', $key);
            $this->assertTrue(
                $deliverable['completed'],
                "Se esperaba que {$key} estuviera completo en PRY-004.",
            );
            $this->assertTrue($deliverable['auto'], "Se esperaba que {$key} solo se completara desde su servicio.");
        }
    }

    public function test_el_informe_final_tiene_valor_ganado(): void
    {
        $this->seed(DemoSeeder::class);

        $metrics = app(ClosureService::class)->buildComparisonMetrics(Project::where('code', 'PRY-005')->first());

        $this->assertEqualsWithDelta(1.0, $metrics['schedule']['spi'], 0.001);
        $this->assertGreaterThan(1.0, $metrics['cost']['cpi']);
    }

    public function test_los_proyectos_tienen_estados_de_salud_distintos(): void
    {
        $this->seed(DemoSeeder::class);
        $scorecard = app(ScorecardService::class);

        $health = Project::all()->mapWithKeys(fn (Project $p) => [$p->code => $scorecard->health($p)['color']]);

        $this->assertSame('verde', $health['PRY-001']);
        $this->assertSame('amarillo', $health['PRY-002']);
        $this->assertSame('rojo', $health['PRY-004']);
    }

    public function test_es_idempotente(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertSame(5, Project::count());
    }
}
