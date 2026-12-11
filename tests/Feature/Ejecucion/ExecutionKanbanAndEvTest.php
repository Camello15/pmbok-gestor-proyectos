<?php

namespace Tests\Feature\Ejecucion;

use App\Enums\Phase;
use App\Models\Baseline;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskProgressLog;
use App\Services\ExecutionDataService;
use Carbon\Carbon;
use Tests\TestCase;

class ExecutionKanbanAndEvTest extends TestCase
{
    public function test_kanban_derives_tasks_from_baseline_moves_accessible_and_enforces_100_percent_done_rule(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::Ejecucion->value]);

        Baseline::create([
            'project_id' => (string) $project->getKey(),
            'version' => 1,
            'approved_at' => '2026-09-01T10:00:00Z',
            'approved_by' => $manager->name,
            'reason' => 'Línea base v1',
            'bac' => 10000.0,
            'wbs_snapshot' => [],
            'backlog_snapshot' => [],
            'activities' => [
                [
                    'id' => 'act-1',
                    'name' => 'Diseño de arquitectura',
                    'start' => '2026-09-01',
                    'end' => '2026-09-15',
                    'planned_cost' => 4000.0,
                    'milestone' => false,
                ],
                [
                    'id' => 'act-2',
                    'name' => 'Desarrollo de API',
                    'start' => '2026-09-16',
                    'end' => '2026-09-30',
                    'planned_cost' => 6000.0,
                    'milestone' => false,
                ],
            ],
            'planned_value_by_month' => ['2026-09' => 10000.0],
        ]);

        // Sincronizar tareas desde la línea base
        $this->actingAs($manager)
            ->post(route('projects.execution.tasks.sync-baseline', $project))
            ->assertRedirect(route('projects.show', $project));

        $tasks = Task::where('project_id', (string) $project->getKey())->get();
        $this->assertCount(2, $tasks);

        $task1 = $tasks->firstWhere('activity_id', 'act-1');
        $this->assertNotNull($task1);
        $this->assertSame('por_hacer', $task1->status);

        // Mover tarea a en_curso con 50 % de avance (por selector/botón accesible por teclado)
        $this->actingAs($manager)
            ->patch(route('projects.execution.tasks.update', [$project, $task1]), [
                'status' => 'en_curso',
                'responsible' => 'Elena Mora',
                'percent_complete' => 50,
                'actual_start_date' => '2026-09-02',
                'progress_date' => '2026-09-10',
            ])
            ->assertRedirect(route('projects.show', $project));

        $task1->refresh();
        $this->assertSame('en_curso', $task1->status);
        $this->assertSame(50, $task1->percent_complete);
        $this->assertSame('Elena Mora', $task1->responsible);

        // Entregable tablero_tareas debe marcarse completado
        $project->refresh();
        $deliverables = collect($project->deliverablesFor(Phase::Ejecucion))->keyBy('key');
        $this->assertTrue((bool) $deliverables['tablero_tareas']['completed']);

        // Regla caso límite: llevar porcentaje al 100 % pasa automáticamente a 'hecho'
        $this->actingAs($manager)
            ->patch(route('projects.execution.tasks.update', [$project, $task1]), [
                'status' => 'en_curso',
                'responsible' => 'Elena Mora',
                'percent_complete' => 100,
                'actual_start_date' => '2026-09-02',
                'actual_end_date' => '2026-09-14',
                'progress_date' => '2026-09-14',
            ])
            ->assertRedirect(route('projects.show', $project));

        $task1->refresh();
        $this->assertSame('hecho', $task1->status);
        $this->assertSame(100, $task1->percent_complete);

        // Regla caso límite: una tarea en 'hecho' no puede tener menos del 100 %
        $this->actingAs($manager)
            ->patch(route('projects.execution.tasks.update', [$project, $task1]), [
                'status' => 'hecho',
                'responsible' => 'Elena Mora',
                'percent_complete' => 80,
            ])
            ->assertSessionHasErrors('task');

        $this->assertSame(100, $task1->fresh()->percent_complete);

        // Regla caso límite: sacar una tarea de 'hecho' sin bajar el avance se rechaza con un mensaje, no se revierte en silencio
        $this->actingAs($manager)
            ->patch(route('projects.execution.tasks.update', [$project, $task1]), [
                'status' => 'en_curso',
                'responsible' => 'Elena Mora',
                'percent_complete' => 100,
            ])
            ->assertSessionHasErrors(['task' => 'Para sacar una tarea de Hecho, baje su avance por debajo del 100 %.']);

        $this->actingAs($manager)
            ->patch(route('projects.execution.tasks.update', [$project, $task1]), [
                'status' => 'en_curso',
                'responsible' => 'Elena Mora',
                'percent_complete' => 90,
            ])
            ->assertSessionHasNoErrors();

        $task1->refresh();
        $this->assertSame('en_curso', $task1->status);
        $this->assertSame(90, $task1->percent_complete);

        // Verificar historial en task_progress_log
        $logs = TaskProgressLog::where('task_id', (string) $task1->getKey())->get();
        $this->assertGreaterThanOrEqual(2, $logs->count());
    }

    public function test_earned_value_calculates_accurately_for_cutoff_dates_sc001(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::Ejecucion->value]);

        Baseline::create([
            'project_id' => (string) $project->getKey(),
            'version' => 1,
            'approved_at' => '2026-09-01T10:00:00Z',
            'approved_by' => $manager->name,
            'reason' => 'Línea base v1',
            'bac' => 10000.0,
            'wbs_snapshot' => [],
            'backlog_snapshot' => [],
            'activities' => [
                [
                    'id' => 'act-1',
                    'name' => 'Actividad 1',
                    'start' => '2026-09-01',
                    'end' => '2026-09-15',
                    'planned_cost' => 4000.0,
                    'milestone' => false,
                ],
                [
                    'id' => 'act-2',
                    'name' => 'Actividad 2',
                    'start' => '2026-09-16',
                    'end' => '2026-09-30',
                    'planned_cost' => 6000.0,
                    'milestone' => false,
                ],
            ],
            'planned_value_by_month' => ['2026-09' => 10000.0],
        ]);

        $t1 = Task::create([
            'project_id' => (string) $project->getKey(),
            'activity_id' => 'act-1',
            'title' => 'Actividad 1',
            'status' => 'hecho',
            'percent_complete' => 100,
        ]);
        $t2 = Task::create([
            'project_id' => (string) $project->getKey(),
            'activity_id' => 'act-2',
            'title' => 'Actividad 2',
            'status' => 'en_curso',
            'percent_complete' => 25,
        ]);

        // Corte 1 (2026-09-10): t1 = 50% de 4000 = 2000; t2 = 0% de 6000 = 0 => EV = 2000.0
        TaskProgressLog::create([
            'project_id' => (string) $project->getKey(),
            'task_id' => (string) $t1->getKey(),
            'date' => '2026-09-10',
            'percent_complete' => 50,
            'recorded_by' => $manager->name,
        ]);

        // Corte 2 (2026-09-25): t1 = 100% de 4000 = 4000; t2 = 25% de 6000 = 1500 => EV = 5500.0
        TaskProgressLog::create([
            'project_id' => (string) $project->getKey(),
            'task_id' => (string) $t1->getKey(),
            'date' => '2026-09-20',
            'percent_complete' => 100,
            'recorded_by' => $manager->name,
        ]);
        TaskProgressLog::create([
            'project_id' => (string) $project->getKey(),
            'task_id' => (string) $t2->getKey(),
            'date' => '2026-09-25',
            'percent_complete' => 25,
            'recorded_by' => $manager->name,
        ]);

        /** @var ExecutionDataService $dataService */
        $dataService = app(ExecutionDataService::class);

        $this->assertSame(2000.0, $dataService->earnedValue($project, Carbon::parse('2026-09-10')));
        $this->assertSame(5500.0, $dataService->earnedValue($project, Carbon::parse('2026-09-25')));
    }
}
