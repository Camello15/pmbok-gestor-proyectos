<?php

namespace Tests\Feature\Planificacion;

use App\Enums\Phase;
use App\Models\Activity;
use App\Models\AuditLog;
use App\Models\BacklogItem;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\WbsItem;
use Tests\TestCase;

class ScopeAndScheduleTest extends TestCase
{
    public function test_unassigned_manager_and_superadmin_receive_403_on_planning_actions(): void
    {
        $owner = $this->gerente();
        $otherManager = $this->gerente();
        $superadmin = $this->superadmin();
        $project = Project::factory()->managedBy($owner)->create(['current_phase' => Phase::Planificacion->value]);

        foreach ([$otherManager, $superadmin] as $actor) {
            $this->actingAs($actor)
                ->post(route('projects.planning.approach.store', $project), [
                    'approach' => 'predictivo',
                    'justification' => 'Alcance cerrado desde el inicio.',
                ])
                ->assertForbidden();

            $this->actingAs($actor)
                ->post(route('projects.planning.wbs.store', $project), [
                    'code' => '1',
                    'name' => 'Gestión del proyecto',
                    'deliverable_description' => 'Planes aprobados',
                ])
                ->assertForbidden();

            $this->actingAs($actor)
                ->post(route('projects.planning.backlog.store', $project), [
                    'code' => 'HU-01',
                    'title' => 'Autenticación institucional',
                    'priority' => 'alta',
                    'story_points' => 5,
                ])
                ->assertForbidden();

            $this->actingAs($actor)
                ->post(route('projects.planning.activities.store', $project), [
                    'name' => 'Diseño inicial',
                    'responsible' => 'Ana Torres',
                    'start_date' => '2026-09-01',
                    'end_date' => '2026-09-05',
                ])
                ->assertForbidden();
        }
    }

    public function test_manager_can_select_development_approach_and_completes_deliverable(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::Planificacion->value]);

        $this->actingAs($manager)
            ->post(route('projects.planning.approach.store', $project), [
                'approach' => 'hibrido',
                'justification' => 'Hitos regulatorios fijos con entregas iterativas por módulo.',
            ])
            ->assertRedirect(route('projects.show', $project));

        $plan = ProjectPlan::where('project_id', (string) $project->getKey())->first();
        $this->assertNotNull($plan);
        $this->assertSame('hibrido', $plan->approach);

        $project->refresh();
        $deliverables = collect($project->deliverablesFor(Phase::Planificacion))->keyBy('key');
        $this->assertTrue((bool) $deliverables['enfoque_desarrollo']['completed']);
        $this->assertTrue(AuditLog::where('project_id', (string) $project->getKey())->where('action', 'planificacion.enfoque_guardado')->exists());
    }

    public function test_predictive_wbs_hierarchy_completes_and_reopens_edt_backlog(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::Planificacion->value]);

        $this->actingAs($manager)->post(route('projects.planning.approach.store', $project), [
            'approach' => 'predictivo',
            'justification' => 'Requisitos completamente definidos.',
        ]);

        // No permite crear nodo hijo 2.1 si no existe el padre 2
        $this->actingAs($manager)
            ->post(route('projects.planning.wbs.store', $project), [
                'code' => '2.1',
                'name' => 'Subpaquete huérfano',
                'deliverable_description' => 'Documento técnico',
            ])
            ->assertSessionHasErrors('wbs');

        // Crear jerarquía 1 -> 1.1 -> 1.1.1
        $this->actingAs($manager)->post(route('projects.planning.wbs.store', $project), [
            'code' => '1',
            'name' => 'Sistema Académico',
            'deliverable_description' => 'Plataforma desplegada',
        ])->assertRedirect(route('projects.show', $project));

        $this->actingAs($manager)->post(route('projects.planning.wbs.store', $project), [
            'code' => '1.1',
            'name' => 'Módulo de Matrículas',
            'deliverable_description' => 'Servicio de inscripción',
        ])->assertRedirect(route('projects.show', $project));

        $this->actingAs($manager)->post(route('projects.planning.wbs.store', $project), [
            'code' => '1.1.1',
            'name' => 'Validación de cupos',
            'deliverable_description' => 'API de cupos',
        ])->assertRedirect(route('projects.show', $project));

        $leaf = WbsItem::where('project_id', (string) $project->getKey())->where('code', '1.1.1')->firstOrFail();
        $this->assertSame('1.1', $leaf->parent_code);

        $project->refresh();
        $deliverables = collect($project->deliverablesFor(Phase::Planificacion))->keyBy('key');
        $this->assertTrue((bool) $deliverables['edt_backlog']['completed']);

        // Eliminar todos los nodos EDT reabre edt_backlog
        foreach (['1.1.1', '1.1', '1'] as $code) {
            $item = WbsItem::where('project_id', (string) $project->getKey())->where('code', $code)->firstOrFail();
            $this->actingAs($manager)
                ->delete(route('projects.planning.wbs.destroy', [$project, $item]))
                ->assertRedirect(route('projects.show', $project));
        }

        $project->refresh();
        $deliverablesAfter = collect($project->deliverablesFor(Phase::Planificacion))->keyBy('key');
        $this->assertFalse((bool) $deliverablesAfter['edt_backlog']['completed']);
    }

    public function test_agile_backlog_items_complete_edt_backlog(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::Planificacion->value]);

        $this->actingAs($manager)->post(route('projects.planning.approach.store', $project), [
            'approach' => 'agil',
            'justification' => 'Desarrollo iterativo en sprints de 2 semanas.',
        ]);

        $this->actingAs($manager)
            ->post(route('projects.planning.backlog.store', $project), [
                'code' => 'HU-01',
                'title' => 'Como estudiante quiero inscribir materias en línea',
                'description' => 'Incluye validación de prerrequisitos.',
                'priority' => 'alta',
                'story_points' => 8,
            ])
            ->assertRedirect(route('projects.show', $project));

        $story = BacklogItem::where('project_id', (string) $project->getKey())->where('code', 'HU-01')->firstOrFail();
        $this->assertSame(8, $story->story_points);

        $project->refresh();
        $deliverables = collect($project->deliverablesFor(Phase::Planificacion))->keyBy('key');
        $this->assertTrue((bool) $deliverables['edt_backlog']['completed']);
    }

    public function test_activities_milestones_gantt_and_cycle_detection(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::Planificacion->value]);

        $this->actingAs($manager)->post(route('projects.planning.approach.store', $project), [
            'approach' => 'predictivo',
            'justification' => 'Plan maestro.',
        ]);
        $this->actingAs($manager)->post(route('projects.planning.wbs.store', $project), [
            'code' => '1',
            'name' => 'Arquitectura y Desarrollo',
            'deliverable_description' => 'Código fuente probado',
        ]);
        $wbs = WbsItem::where('project_id', (string) $project->getKey())->where('code', '1')->firstOrFail();

        // Actividad A
        $this->actingAs($manager)->post(route('projects.planning.activities.store', $project), [
            'scope_ref' => 'wbs:'.$wbs->getKey(),
            'name' => 'Diseño de base de datos',
            'responsible' => 'Carlos Ruiz',
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-10',
            'is_milestone' => '0',
            'predecessor_ids' => [],
        ])->assertRedirect(route('projects.show', $project));

        $actA = Activity::where('project_id', (string) $project->getKey())->where('name', 'Diseño de base de datos')->firstOrFail();

        // Actividad B depende de A (A -> B)
        $this->actingAs($manager)->post(route('projects.planning.activities.store', $project), [
            'scope_ref' => 'wbs:'.$wbs->getKey(),
            'name' => 'Implementación de API',
            'responsible' => 'María López',
            'start_date' => '2026-09-11',
            'end_date' => '2026-09-20',
            'is_milestone' => '0',
            'predecessor_ids' => [(string) $actA->getKey()],
        ])->assertRedirect(route('projects.show', $project));

        $actB = Activity::where('project_id', (string) $project->getKey())->where('name', 'Implementación de API')->firstOrFail();

        // Hito C depende de B (B -> C)
        $this->actingAs($manager)->post(route('projects.planning.activities.store', $project), [
            'scope_ref' => 'wbs:'.$wbs->getKey(),
            'name' => 'Hito: Entrega de Backend',
            'responsible' => 'Ana Torres',
            'start_date' => '2026-09-20',
            'end_date' => '2026-09-20',
            'is_milestone' => '1',
            'predecessor_ids' => [(string) $actB->getKey()],
        ])->assertRedirect(route('projects.show', $project));

        $actC = Activity::where('project_id', (string) $project->getKey())->where('name', 'Hito: Entrega de Backend')->firstOrFail();

        $project->refresh();
        $deliverables = collect($project->deliverablesFor(Phase::Planificacion))->keyBy('key');
        $this->assertTrue((bool) $deliverables['cronograma']['completed']);

        // El diagrama de Gantt se renderiza en la vista del proyecto
        $this->actingAs($manager)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Diagrama de Gantt')
            ->assertSee('Diseño de base de datos')
            ->assertSee('Hito: Entrega de Backend');

        // Intentar cerrar un ciclo A -> B -> C -> A debe rechazarse con mensaje claro
        $this->actingAs($manager)
            ->patch(route('projects.planning.activities.update', [$project, $actA]), [
                'scope_ref' => 'wbs:'.$wbs->getKey(),
                'name' => 'Diseño de base de datos',
                'responsible' => 'Carlos Ruiz',
                'start_date' => '2026-09-01',
                'end_date' => '2026-09-10',
                'is_milestone' => '0',
                'predecessor_ids' => [(string) $actC->getKey()],
            ])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHasErrors('activity');

        $this->assertSame([], $actA->fresh()->predecessor_ids ?? []);
    }
}
