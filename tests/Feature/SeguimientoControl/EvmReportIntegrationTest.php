<?php

namespace Tests\Feature\SeguimientoControl;

use App\Enums\Phase;
use App\Models\Activity;
use App\Models\BudgetItem;
use App\Models\DirectCost;
use App\Models\EvmSnapshot;
use App\Models\KpiSnapshot;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskProgressLog;
use App\Models\WbsItem;
use App\Services\KpiService;
use App\Services\PlanningService;
use Tests\TestCase;

class EvmReportIntegrationTest extends TestCase
{
    public function test_genera_snapshot_con_planning_y_execution_y_completa_entregable(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::SeguimientoControl->value]);
        $wbs = WbsItem::create([
            'project_id' => (string) $project->getKey(),
            'code' => '1',
            'name' => 'Paquete sin actividad',
            'deliverable_description' => 'Paquete presupuestado a nivel WBS',
        ]);
        $activity = Activity::create([
            'project_id' => (string) $project->getKey(),
            'scope_ref_type' => 'wbs',
            'scope_ref_id' => (string) $wbs->getKey(),
            'name' => 'Actividad con progreso',
            'responsible' => 'Gerencia',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'is_milestone' => false,
            'predecessor_ids' => [],
        ]);
        BudgetItem::create([
            'project_id' => (string) $project->getKey(),
            'category' => 'personal',
            'description' => 'Costo directo de actividad',
            'activity_id' => (string) $activity->getKey(),
            'wbs_item_id' => (string) $wbs->getKey(),
            'month' => '2026-12',
            'amount' => 10_000,
        ]);
        BudgetItem::create([
            'project_id' => (string) $project->getKey(),
            'category' => 'servicios',
            'description' => 'Costo solo WBS',
            'activity_id' => null,
            'wbs_item_id' => (string) $wbs->getKey(),
            'month' => '2026-12',
            'amount' => 5_000,
        ]);

        $baseline = app(PlanningService::class)->approveBaseline($project, 'Fixture EVM', $manager);
        $this->assertSame(15_000.0, $baseline->bac);
        $this->assertSame(10_000.0, $baseline->activities[0]['planned_cost']);
        $this->assertSame('Paquete sin actividad', $baseline->wbs_snapshot[0]['name']);

        $this->actingAs($manager)
            ->patch(route('projects.deliverables.update', [$project, 'informe_valor_ganado']), [
                'completed' => true,
                'evidence' => 'No existe un informe guardado',
            ])
            ->assertSessionHasErrors('deliverable');
        $this->assertFalse(collect($project->fresh()->deliverables)->firstWhere('key', 'informe_valor_ganado')['completed']);

        $task = Task::create([
            'project_id' => (string) $project->getKey(),
            'activity_id' => (string) $activity->getKey(),
            'title' => 'Actividad con progreso',
            'status' => 'en_curso',
            'percent_complete' => 50,
        ]);
        TaskProgressLog::create([
            'project_id' => (string) $project->getKey(),
            'task_id' => (string) $task->getKey(),
            'date' => '2026-12-07',
            'percent_complete' => 50,
            'recorded_by' => $manager->name,
        ]);
        DirectCost::create([
            'project_id' => (string) $project->getKey(),
            'task_id' => (string) $task->getKey(),
            'concept' => 'Costo ocurrido',
            'category' => 'servicios',
            'date' => '2026-12-07',
            'amount' => 2_500,
        ]);
        DirectCost::create([
            'project_id' => (string) $project->getKey(),
            'task_id' => (string) $task->getKey(),
            'concept' => 'Costo posterior',
            'category' => 'servicios',
            'date' => '2026-12-08',
            'amount' => 800,
        ]);

        $this->actingAs($manager)
            ->post(route('projects.evm.store', $project), ['cutoff_date' => '2026-12-07'])
            ->assertRedirect(route('projects.evm.history', $project));

        $snapshot = EvmSnapshot::where('project_id', (string) $project->getKey())->firstOrFail();
        $this->assertSame((string) $baseline->getKey(), $snapshot->baseline_id);
        $this->assertSame('2026-12-07', $snapshot->cutoff_date->toDateString());
        $this->assertSame(3_387.10, $snapshot->indicators['pv']);
        $this->assertEquals(5_000.0, $snapshot->indicators['ev']);
        $this->assertEquals(2_500.0, $snapshot->indicators['ac']);
        $this->assertEquals(5_000.0, $snapshot->inputs['wbs_budget_without_activity']);
        $this->assertEquals(0.0, $snapshot->inputs['unallocated_budget']);
        $this->assertSame('Paquete sin actividad', $snapshot->inputs['wbs_budget_by_item'][(string) $wbs->getKey()]['name']);
        $kpiSnapshot = KpiSnapshot::where('source_event_id', (string) $snapshot->getKey())->firstOrFail();
        $this->assertSame('evm_report', $kpiSnapshot->source);
        $this->assertEquals($snapshot->indicators['cpi'], $kpiSnapshot->indicators['financiera']['cpi']);
        $duplicateKpiSnapshot = app(KpiService::class)->captureEvmReport($project, $snapshot);
        $this->assertSame((string) $kpiSnapshot->getKey(), (string) $duplicateKpiSnapshot->getKey());
        $this->assertSame(1, KpiSnapshot::where('source_event_id', (string) $snapshot->getKey())->count());
        $this->assertTrue(collect($project->fresh()->deliverables)->firstWhere('key', 'informe_valor_ganado')['completed']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'seguimiento.informe_valor_ganado_guardado', 'project_id' => (string) $project->getKey()]);

        $this->actingAs($manager)
            ->get(route('projects.evm.history', $project))
            ->assertOk()
            ->assertSee('3,387.10')
            ->assertSee('v1');
    }

    public function test_otro_gerente_no_puede_generar_informe_del_proyecto(): void
    {
        $manager = $this->gerente();
        $outsider = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::SeguimientoControl->value]);

        $this->actingAs($outsider)
            ->post(route('projects.evm.store', $project), ['cutoff_date' => '2026-12-07'])
            ->assertForbidden();
    }

    public function test_no_guarda_ni_completa_entregable_sin_baseline(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::SeguimientoControl->value]);

        $this->actingAs($manager)
            ->post(route('projects.evm.store', $project), ['cutoff_date' => '2026-12-07'])
            ->assertRedirect()
            ->assertSessionHasErrors('evm_report');

        $this->assertSame(0, EvmSnapshot::count());
        $this->assertSame(0, KpiSnapshot::count());
        $this->assertFalse(collect($project->fresh()->deliverables)->firstWhere('key', 'informe_valor_ganado')['completed']);
    }
}
