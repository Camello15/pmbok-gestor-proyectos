<?php

namespace Tests\Feature\Ejecucion;

use App\Enums\Phase;
use App\Models\DirectCost;
use App\Models\Project;
use App\Models\Task;
use App\Models\TeamMember;
use App\Models\TimeEntry;
use App\Services\ExecutionDataService;
use Carbon\Carbon;
use Tests\TestCase;

class ExecutionCostAndHoursTest extends TestCase
{
    public function test_records_hours_and_direct_costs_calculates_actual_cost_and_completes_deliverable(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::Ejecucion->value]);

        $member = TeamMember::create([
            'project_id' => (string) $project->getKey(),
            'name' => 'Carlos Ruiz',
            'role' => 'Desarrollador Senior',
            'hourly_rate' => 45.0,
        ]);

        $task = Task::create([
            'project_id' => (string) $project->getKey(),
            'title' => 'Implementar módulo de pagos',
            'status' => 'en_curso',
            'percent_complete' => 40,
        ]);

        // Registrar 6 horas a USD 45/h => USD 270.00 el 2026-09-10
        $this->actingAs($manager)
            ->post(route('projects.execution.time-entries.store', $project), [
                'task_id' => (string) $task->getKey(),
                'team_member_id' => (string) $member->getKey(),
                'date' => '2026-09-10',
                'hours' => 6,
                'description' => 'Desarrollo de endpoints de cobro',
            ])
            ->assertRedirect(route('projects.show', $project));

        $entry = TimeEntry::where('project_id', (string) $project->getKey())->first();
        $this->assertNotNull($entry);
        $this->assertSame(270.0, (float) $entry->cost);

        // Registrar costo directo de USD 130.00 el 2026-09-15
        $this->actingAs($manager)
            ->post(route('projects.execution.direct-costs.store', $project), [
                'task_id' => (string) $task->getKey(),
                'concept' => 'Licencia pasarela sandbox',
                'category' => 'Licencias',
                'date' => '2026-09-15',
                'amount' => 130.0,
            ])
            ->assertRedirect(route('projects.show', $project));

        $direct = DirectCost::where('project_id', (string) $project->getKey())->first();
        $this->assertNotNull($direct);
        $this->assertSame(130.0, (float) $direct->amount);

        // Entregable registro_horas_costos debe completarse automáticamente
        $project->refresh();
        $deliverables = collect($project->deliverablesFor(Phase::Ejecucion))->keyBy('key');
        $this->assertTrue((bool) $deliverables['registro_horas_costos']['completed']);

        // Verificar SC-001: cálculo numérico de AC a distintas fechas de corte
        /** @var ExecutionDataService $dataService */
        $dataService = app(ExecutionDataService::class);

        $this->assertSame(270.0, $dataService->actualCost($project, Carbon::parse('2026-09-10')));
        $this->assertSame(400.0, $dataService->actualCost($project, Carbon::parse('2026-09-15')));
    }

    public function test_rejects_future_dates_and_closed_projects_for_hours_and_costs(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::Ejecucion->value]);

        $member = TeamMember::create([
            'project_id' => (string) $project->getKey(),
            'name' => 'Ana Pérez',
            'role' => 'QA',
            'hourly_rate' => 30.0,
        ]);

        $task = Task::create([
            'project_id' => (string) $project->getKey(),
            'title' => 'Pruebas E2E',
            'status' => 'en_curso',
            'percent_complete' => 20,
        ]);

        $tomorrow = now()->addDay()->toDateString();

        $this->actingAs($manager)
            ->post(route('projects.execution.time-entries.store', $project), [
                'task_id' => (string) $task->getKey(),
                'team_member_id' => (string) $member->getKey(),
                'date' => $tomorrow,
                'hours' => 4,
                'description' => 'Horas futuras inválidas',
            ])
            ->assertSessionHasErrors('date');

        $this->actingAs($manager)
            ->post(route('projects.execution.direct-costs.store', $project), [
                'concept' => 'Servidor futuro',
                'date' => $tomorrow,
                'amount' => 90.0,
            ])
            ->assertSessionHasErrors('date');

        // Proyecto cerrado: solo lectura
        $project->update(['status' => 'cerrado', 'current_phase' => Phase::Cierre->value]);

        $this->actingAs($manager)
            ->post(route('projects.execution.time-entries.store', $project), [
                'task_id' => (string) $task->getKey(),
                'team_member_id' => (string) $member->getKey(),
                'date' => now()->toDateString(),
                'hours' => 2,
                'description' => 'Intento en proyecto cerrado',
            ])
            ->assertForbidden();
    }
}
