<?php

namespace Tests\Feature\Cierre;

use App\Enums\Phase;
use App\Models\ClientDeliverable;
use App\Models\Project;
use Tests\TestCase;

/**
 * Spec 012 sobre la pantalla de Cierre (spec 009): el bloqueo se anuncia al foco y
 * las decisiones de cierre piden confirmación (heurística de Nielsen n.º 5).
 */
class ClosureAccessibilityTest extends TestCase
{
    public function test_blocked_formal_acceptance_button_stays_focusable_and_describes_the_reason(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::Cierre->value]);
        ClientDeliverable::create([
            'project_id' => (string) $project->getKey(),
            'name' => 'Portal de pagos',
            'status' => 'en_revision_cliente',
        ]);

        $html = $this->actingAs($manager)->get(route('projects.show', $project))->assertOk()->getContent();

        $this->assertStringContainsString('id="cierre-bloqueo"', $html);
        $this->assertMatchesRegularExpression(
            '/<button type="button"[^>]*aria-disabled="true"[^>]*aria-describedby="cierre-bloqueo"[^>]*>\s*Confirmar aceptación formal/',
            $html,
        );
    }

    public function test_formal_acceptance_button_is_a_normal_submit_when_nothing_blocks_it(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::Cierre->value]);
        ClientDeliverable::create([
            'project_id' => (string) $project->getKey(),
            'name' => 'Portal de pagos',
            'status' => 'aceptado',
        ]);

        $this->actingAs($manager)->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('<button type="submit" class="btn-primary">Confirmar aceptación formal</button>', false)
            ->assertDontSee('aria-describedby="cierre-bloqueo"', false);
    }

    public function test_closure_decision_buttons_ask_for_confirmation(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create([
            'code' => 'PRJ-A11Y',
            'current_phase' => Phase::Cierre->value,
        ]);
        ClientDeliverable::create([
            'project_id' => (string) $project->getKey(),
            'name' => 'Portal de pagos',
            'status' => 'aceptado',
        ]);

        $this->actingAs($manager)->post(route('projects.closure.formal-acceptance', $project), ['note' => 'Conforme']);
        $this->actingAs($manager)->post(route('projects.closure.final-report.store', $project), ['conclusion' => 'Proyecto cumplido.']);
        $this->actingAs($manager)->post(route('projects.closure.lessons.store', $project), [
            'what_went_well' => 'Buena coordinación.',
            'what_to_improve' => 'Documentar antes.',
            'recommendation' => 'Revisar contratos en Planificación.',
            'domain' => 'planificacion',
        ]);
        $this->actingAs($manager)
            ->post(route('projects.closure.request', $project), ['comment' => 'Listo para cerrar'])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->superadmin())->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('data-confirm="¿Aprobar el cierre de PRJ-A11Y? El proyecto quedará archivado en solo lectura y no se podrá reabrir."', false)
            ->assertSee('data-confirm="¿Rechazar el cierre de PRJ-A11Y?', false);
    }
}
