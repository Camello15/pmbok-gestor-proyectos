<?php

namespace Tests\Feature;

use App\Enums\Phase;
use App\Models\PhaseTemplate;
use App\Models\Project;
use App\Services\PhaseService;
use Tests\TestCase;

/**
 * Criterio de aceptación §8.2: no se avanza de fase sin entregables y aprobación registrada.
 */
class PhaseFlowTest extends TestCase
{
    public function test_flujo_completo_de_paso_de_fase_por_http(): void
    {
        $manager = $this->gerente();
        $pmo = $this->superadmin();
        $project = Project::factory()->managedBy($manager)->create();

        $this->actingAs($manager);

        // Con entregables pendientes la solicitud se rechaza.
        $this->post("/proyectos/{$project->id}/paso-de-fase")->assertSessionHasErrors('transition');

        $phaseService = app(PhaseService::class);
        foreach (['acta_constitucion', 'registro_interesados', 'aprobacion_sponsor'] as $key) {
            $phaseService->completeDeliverable($project, $key, $manager, 'doc');
        }

        $this->post("/proyectos/{$project->id}/paso-de-fase", ['comment' => 'Inicio terminado'])
            ->assertSessionHasNoErrors();

        // El gerente no puede aprobar su propia solicitud.
        $this->post("/proyectos/{$project->id}/paso-de-fase/decision", ['decision' => 'aprobar', 'comment' => 'Me apruebo'])
            ->assertForbidden();

        $this->actingAs($pmo)
            ->post("/proyectos/{$project->id}/paso-de-fase/decision", ['decision' => 'aprobar', 'comment' => 'Conforme con el acta'])
            ->assertSessionHasNoErrors();

        $this->assertSame(Phase::Planificacion, $project->fresh()->current_phase);
    }

    public function test_la_decision_requiere_comentario(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($this->superadmin())
            ->post("/proyectos/{$project->id}/paso-de-fase/decision", ['decision' => 'aprobar', 'comment' => ''])
            ->assertSessionHasErrors('comment');
    }

    public function test_no_se_marcan_a_mano_entregables_automaticos_ni_de_otra_fase(): void
    {
        $manager = $this->gerente();
        PhaseTemplate::where('key', 'acta_constitucion')->update(['auto' => true]);
        $project = Project::factory()->managedBy($manager)->create();

        $this->actingAs($manager);

        $this->patch("/proyectos/{$project->id}/entregables/acta_constitucion", ['completed' => 1])
            ->assertSessionHasErrors('deliverable');
        $this->patch("/proyectos/{$project->id}/entregables/cronograma", ['completed' => 1])
            ->assertSessionHasErrors('deliverable');
        $this->patch("/proyectos/{$project->id}/entregables/no_existe", ['completed' => 1])
            ->assertNotFound();
    }

    public function test_el_superadmin_configura_la_plantilla(): void
    {
        $this->actingAs($this->superadmin());

        $this->post('/admin/plantillas-de-fase', [
            'phase' => 'ejecucion', 'key' => 'plan_pruebas', 'name' => 'Plan de pruebas',
            'domain' => 'entrega', 'required' => '1',
        ])->assertSessionHasNoErrors();

        $template = PhaseTemplate::where('key', 'plan_pruebas')->first();
        $this->assertNotNull($template);
        $this->assertTrue($template->required);

        $this->patch("/admin/plantillas-de-fase/{$template->id}", ['required' => '0']);
        $this->assertFalse($template->fresh()->required);

        $this->delete("/admin/plantillas-de-fase/{$template->id}");
        $this->assertNull(PhaseTemplate::where('key', 'plan_pruebas')->first());

        // Un proyecto nuevo copia la plantilla vigente.
        $project = Project::factory()->create();
        $this->assertNull(collect($project->deliverables)->firstWhere('key', 'plan_pruebas'));
    }
}
