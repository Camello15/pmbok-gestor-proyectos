<?php

namespace Tests\Feature\Planificacion;

use App\Enums\Phase;
use App\Models\Activity;
use App\Models\Baseline;
use App\Models\BudgetItem;
use App\Models\Project;
use App\Models\WbsItem;
use Tests\TestCase;

class BudgetAndBaselineTest extends TestCase
{
    public function test_budget_items_compute_bac_and_monthly_curve_and_complete_deliverable(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::Planificacion->value]);

        $this->actingAs($manager)->post(route('projects.planning.wbs.store', $project), [
            'code' => '1',
            'name' => 'Desarrollo Core',
            'deliverable_description' => 'Módulo desplegado',
        ]);
        $wbs = WbsItem::where('project_id', (string) $project->getKey())->firstOrFail();

        $this->actingAs($manager)->post(route('projects.planning.activities.store', $project), [
            'scope_ref' => 'wbs:'.$wbs->getKey(),
            'name' => 'Backend API',
            'responsible' => 'Ana Torres',
            'start_date' => '2026-09-01',
            'end_date' => '2026-10-15',
        ]);
        $activity = Activity::where('project_id', (string) $project->getKey())->firstOrFail();

        $this->actingAs($manager)->post(route('projects.planning.budget.store', $project), [
            'category' => 'personal',
            'description' => 'Equipo de ingeniería septiembre',
            'activity_id' => (string) $activity->getKey(),
            'wbs_item_id' => (string) $wbs->getKey(),
            'month' => '2026-09',
            'amount' => 12000.50,
        ])->assertRedirect(route('projects.show', $project));

        $this->actingAs($manager)->post(route('projects.planning.budget.store', $project), [
            'category' => 'software',
            'description' => 'Licencias nube octubre',
            'activity_id' => (string) $activity->getKey(),
            'wbs_item_id' => (string) $wbs->getKey(),
            'month' => '2026-10',
            'amount' => 3500.00,
        ])->assertRedirect(route('projects.show', $project));

        $this->assertSame(2, BudgetItem::where('project_id', (string) $project->getKey())->count());

        $project->refresh();
        $deliverables = collect($project->deliverablesFor(Phase::Planificacion))->keyBy('key');
        $this->assertTrue((bool) $deliverables['presupuesto']['completed']);

        $this->actingAs($manager)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('15,500.50')
            ->assertSee('2026-09')
            ->assertSee('2026-10');
    }

    public function test_approving_baseline_creates_v1_snapshot_and_locks_scope_schedule_and_budget(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::Planificacion->value]);

        $this->actingAs($manager)->post(route('projects.planning.approach.store', $project), [
            'approach' => 'predictivo',
            'justification' => 'Alcance cerrado.',
        ]);

        $this->actingAs($manager)->post(route('projects.planning.wbs.store', $project), [
            'code' => '1',
            'name' => 'Infraestructura',
            'deliverable_description' => 'Servidores listos',
        ]);
        $wbs = WbsItem::where('project_id', (string) $project->getKey())->firstOrFail();

        $this->actingAs($manager)->post(route('projects.planning.activities.store', $project), [
            'scope_ref' => 'wbs:'.$wbs->getKey(),
            'name' => 'Despliegue inicial',
            'responsible' => 'Carlos Ruiz',
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-30',
        ]);
        $activity = Activity::where('project_id', (string) $project->getKey())->firstOrFail();

        $this->actingAs($manager)->post(route('projects.planning.budget.store', $project), [
            'category' => 'hardware',
            'description' => 'Servidores dedicados',
            'activity_id' => (string) $activity->getKey(),
            'wbs_item_id' => (string) $wbs->getKey(),
            'month' => '2026-09',
            'amount' => 8000.00,
        ]);

        // Aprobar y congelar línea base v1
        $this->actingAs($manager)->post(route('projects.planning.baselines.approve', $project), [
            'reason' => 'Línea base inicial aprobada por el gerente.',
        ])->assertRedirect(route('projects.show', $project));

        $baseline = Baseline::where('project_id', (string) $project->getKey())->first();
        $this->assertNotNull($baseline);
        $this->assertSame(1, $baseline->version);
        $this->assertSame(8000.0, $baseline->bac);
        $this->assertSame(['2026-09' => 8000.0], $baseline->planned_value_by_month);
        $this->assertCount(1, $baseline->activities);
        $this->assertSame((string) $activity->getKey(), $baseline->activities[0]['id']);
        $this->assertSame(8000.0, $baseline->activities[0]['planned_cost']);

        $project->refresh();
        $deliverables = collect($project->deliverablesFor(Phase::Planificacion))->keyBy('key');
        $this->assertTrue((bool) $deliverables['lineas_base']['completed']);

        // SC-002: Intentar editar actividad, EDT o presupuesto después de aprobar línea base debe bloquearse
        $this->actingAs($manager)
            ->patch(route('projects.planning.activities.update', [$project, $activity]), [
                'name' => 'Actividad alterada',
                'responsible' => 'Carlos Ruiz',
                'start_date' => '2026-09-01',
                'end_date' => '2026-10-15',
            ])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHasErrors('activity');

        $this->assertSame('Despliegue inicial', $activity->fresh()->name);

        $this->actingAs($manager)
            ->post(route('projects.planning.wbs.store', $project), [
                'code' => '2',
                'name' => 'Nuevo alcance sin cambio',
                'deliverable_description' => 'No permitido',
            ])
            ->assertSessionHasErrors('wbs');

        $this->actingAs($manager)
            ->post(route('projects.planning.budget.store', $project), [
                'category' => 'servicios',
                'description' => 'Partida adicional',
                'month' => '2026-10',
                'amount' => 1000.00,
            ])
            ->assertSessionHasErrors('budget');
    }
}
