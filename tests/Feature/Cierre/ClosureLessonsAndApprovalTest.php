<?php

namespace Tests\Feature\Cierre;

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\ClientDeliverable;
use App\Models\Project;
use App\Services\ScorecardService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClosureLessonsAndApprovalTest extends TestCase
{
    public function test_consolidates_lessons_and_exposes_closed_project_lessons_in_portfolio_repository(): void
    {
        $managerA = $this->gerente();
        $managerB = $this->gerente();

        $projectA = Project::factory()->managedBy($managerA)->create([
            'code' => 'PRJ-A01',
            'name' => 'Portal Ciudadano',
            'current_phase' => Phase::Cierre->value,
        ]);

        // Manager A consolida una lección aprendida -> completa `lecciones_aprendidas`
        $this->actingAs($managerA)
            ->post(route('projects.closure.lessons.store', $projectA), [
                'what_went_well' => 'Las entregas incrementales cada dos semanas redujeron el retrabajo.',
                'what_to_improve' => 'Definir criterios de aceptación cuantitativos antes de iniciar sprint 1.',
                'recommendation' => 'Incluir checklist de definición de listo en la fase de Planificación.',
                'domain' => 'entrega',
            ])
            ->assertRedirect(route('projects.show', $projectA));

        $projectA->refresh();
        $deliverables = collect($projectA->deliverablesFor(Phase::Cierre))->keyBy('key');
        $this->assertTrue((bool) $deliverables['lecciones_aprendidas']['completed']);

        // Mientras el proyecto sigue activo, no aparece en el repositorio de proyectos cerrados
        $this->actingAs($managerB)
            ->get(route('lessons.repository'))
            ->assertOk()
            ->assertDontSee('Las entregas incrementales cada dos semanas redujeron el retrabajo.');

        // Al marcarse como cerrado, Manager B puede consultarlo en el repositorio del portafolio (solo lectura)
        $projectA->update(['status' => ProjectStatus::Cerrado->value]);

        $this->actingAs($managerB)
            ->get(route('lessons.repository'))
            ->assertOk()
            ->assertSee('PRJ-A01')
            ->assertSee('Portal Ciudadano')
            ->assertSee('Las entregas incrementales cada dos semanas redujeron el retrabajo.');
    }

    public function test_enforces_closure_approval_workflow_blocks_write_routes_with_403_and_keeps_scorecard_count(): void
    {
        $superadmin = $this->superadmin();
        $manager = $this->gerente();

        $project = Project::factory()->managedBy($manager)->create([
            'code' => 'PRJ-C99',
            'name' => 'Sistema Contable',
            'current_phase' => Phase::Cierre->value,
        ]);
        $projectId = (string) $project->getKey();

        ClientDeliverable::create([
            'project_id' => $projectId,
            'name' => 'Módulo Contable Final',
            'status' => 'aceptado',
            'reviewed_by' => 'Gerencia Financiera',
            'reviewed_at' => '2026-11-01',
        ]);

        // Completar los 3 entregables obligatorios de Cierre
        $this->actingAs($manager)
            ->post(route('projects.closure.formal-acceptance', $project), ['note' => 'Conforme'])
            ->assertRedirect(route('projects.show', $project));

        $this->actingAs($manager)
            ->post(route('projects.closure.final-report.store', $project), [
                'conclusion' => 'Cumplimiento íntegro del alcance, cronograma y presupuesto.',
            ])
            ->assertRedirect(route('projects.show', $project));

        $this->actingAs($manager)
            ->post(route('projects.closure.lessons.store', $project), [
                'what_went_well' => 'Buena coordinación técnica.',
                'what_to_improve' => 'Documentar APIs desde el inicio.',
                'recommendation' => 'Usar contratos OpenAPI en Planificación.',
                'domain' => 'planificacion',
            ])
            ->assertRedirect(route('projects.show', $project));

        // SC-001: si aparece un cambio pendiente justo antes de solicitar cierre, se bloquea
        DB::connection('mongodb')->table('change_requests')->insert([
            'project_id' => $projectId,
            'title' => 'Ajuste tributario pendiente',
            'status' => 'pendiente',
        ]);

        $this->actingAs($manager)
            ->post(route('projects.closure.request', $project), ['comment' => 'Solicito cierre'])
            ->assertSessionHasErrors('closure');

        DB::connection('mongodb')->table('change_requests')
            ->where('project_id', $projectId)
            ->update(['status' => 'rechazada']);

        // Solicitar cierre formal
        $this->actingAs($manager)
            ->post(route('projects.closure.request', $project), ['comment' => 'Listo para archivo PMO'])
            ->assertRedirect(route('projects.show', $project));

        // Superadmin aprueba el cierre con comentario obligatorio
        $this->actingAs($superadmin)
            ->post(route('projects.closure.decide', $project), [
                'decision' => 'aprobar',
                'comment' => 'Cierre aprobado conforme a auditoría PMO.',
            ])
            ->assertRedirect(route('projects.show', $project));

        $project->refresh();
        $this->assertSame(ProjectStatus::Cerrado, $project->status);
        $this->assertTrue($project->isReadOnly());

        // SC-002: tras el cierre, todas las rutas de escritura del proyecto responden 403
        $this->actingAs($manager)
            ->post(route('projects.closure.lessons.store', $project), [
                'what_went_well' => 'Intento post cierre',
                'what_to_improve' => 'Intento post cierre',
                'recommendation' => 'Intento post cierre',
                'domain' => 'equipo',
            ])
            ->assertForbidden();

        $this->actingAs($manager)
            ->post(route('projects.execution.tasks.store', $project), [
                'title' => 'Tarea post cierre',
            ])
            ->assertForbidden();

        $this->actingAs($superadmin)
            ->patch(route('projects.update', $project), [
                'code' => 'PRJ-C99',
                'name' => 'Intento edición PMO',
                'manager_id' => (string) $manager->getKey(),
                'status' => 'activo',
                'budget' => 5000,
            ])
            ->assertForbidden();

        // El proyecto cerrado sigue contando en el CMI del portafolio
        /** @var ScorecardService $scorecard */
        $scorecard = app(ScorecardService::class);
        $portfolio = $scorecard->portfolioKpis($superadmin);
        $this->assertSame(1, $portfolio['total_projects']);
        $this->assertSame(1, $portfolio['projects_by_status'][ProjectStatus::Cerrado->value]);
    }
}
