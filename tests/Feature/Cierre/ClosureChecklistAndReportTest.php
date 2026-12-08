<?php

namespace Tests\Feature\Cierre;

use App\Enums\Phase;
use App\Models\Baseline;
use App\Models\ClientDeliverable;
use App\Models\DirectCost;
use App\Models\Incident;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClosureChecklistAndReportTest extends TestCase
{
    public function test_blocks_formal_acceptance_when_deliverable_is_unaccepted_or_change_request_is_pending(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::Cierre->value]);
        $projectId = (string) $project->getKey();

        $deliverable = ClientDeliverable::create([
            'project_id' => $projectId,
            'name' => 'Sistema de facturación web',
            'status' => 'en_revision_cliente',
        ]);

        $this->actingAs($manager)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Sistema de facturación web')
            ->assertSee('sin aceptar');

        $this->actingAs($manager)
            ->post(route('projects.closure.formal-acceptance', $project), [
                'note' => 'Intentando confirmar antes de tiempo',
            ])
            ->assertSessionHasErrors('closure');

        $deliverable->update(['status' => 'aceptado', 'reviewed_by' => 'Cliente', 'reviewed_at' => '2026-10-01']);

        DB::connection('mongodb')->table('change_requests')->insert([
            'project_id' => $projectId,
            'title' => 'Cambio de alcance en reportes',
            'status' => 'pendiente',
        ]);

        $this->actingAs($manager)
            ->post(route('projects.closure.formal-acceptance', $project), [
                'note' => 'Intentando confirmar con cambio pendiente',
            ])
            ->assertSessionHasErrors('closure');

        DB::connection('mongodb')->table('change_requests')
            ->where('project_id', $projectId)
            ->update(['status' => 'aprobada']);

        $this->actingAs($manager)
            ->post(route('projects.closure.formal-acceptance', $project), [
                'note' => 'Todos los entregables aceptados y sin cambios pendientes.',
            ])
            ->assertRedirect(route('projects.show', $project));

        $project->refresh();
        $deliverables = collect($project->deliverablesFor(Phase::Cierre))->keyBy('key');
        $this->assertTrue((bool) $deliverables['aceptacion_formal']['completed']);
    }

    public function test_generates_final_report_comparing_against_baseline_and_downloads_pdf(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create([
            'current_phase' => Phase::Cierre->value,
            'budget' => 10000.0,
            'end_date' => '2026-10-30',
        ]);
        $projectId = (string) $project->getKey();

        Baseline::create([
            'project_id' => $projectId,
            'version' => 1,
            'approved_at' => '2026-09-01T10:00:00Z',
            'approved_by' => $manager->name,
            'reason' => 'Línea base inicial',
            'bac' => 10000.0,
            'wbs_snapshot' => [['code' => '1.1', 'name' => 'Módulo Core']],
            'backlog_snapshot' => [],
            'activities' => [
                [
                    'id' => 'act-1',
                    'name' => 'Desarrollo Core',
                    'start' => '2026-09-02',
                    'end' => '2026-10-15',
                    'planned_cost' => 10000.0,
                    'milestone' => true,
                ],
            ],
            'planned_value_by_month' => ['2026-10' => 10000.0],
        ]);

        Task::create([
            'project_id' => $projectId,
            'activity_id' => 'act-1',
            'title' => 'Desarrollo Core',
            'status' => 'hecho',
            'percent_complete' => 100,
            'actual_end_date' => '2026-10-28',
        ]);

        DirectCost::create([
            'project_id' => $projectId,
            'concept' => 'Infraestructura y desarrollo',
            'date' => '2026-10-20',
            'amount' => 9500.0,
        ]);

        ClientDeliverable::create([
            'project_id' => $projectId,
            'name' => 'Módulo Core v1',
            'status' => 'aceptado',
            'reviewed_by' => 'Sponsor',
            'reviewed_at' => '2026-10-29',
        ]);

        Incident::create([
            'project_id' => $projectId,
            'title' => 'Ajuste menor de estilos',
            'description' => 'Corregido en homologación',
            'priority' => 'baja',
            'status' => 'resuelto',
            'reported_by_client' => true,
        ]);

        $this->actingAs($manager)
            ->post(route('projects.closure.final-report.store', $project), [
                'conclusion' => 'El proyecto concluyó dentro del presupuesto aprobado (CPI 1.053) y dos días antes de lo planificado.',
            ])
            ->assertRedirect(route('projects.show', $project));

        $project->refresh();
        $deliverables = collect($project->deliverablesFor(Phase::Cierre))->keyBy('key');
        $this->assertTrue((bool) $deliverables['informe_final']['completed']);

        $this->actingAs($manager)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('1.053')
            ->assertSee('El proyecto concluyó dentro del presupuesto aprobado');

        $pdfResponse = $this->actingAs($manager)
            ->get(route('projects.closure.final-report.pdf', $project))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-1.4', (string) $pdfResponse->getContent());
    }
}
