<?php

namespace Tests\Feature;

use App\Enums\Phase;
use App\Models\Baseline;
use App\Models\ChangeRequest;
use App\Models\EvmSnapshot;
use App\Models\Project;
use Tests\TestCase;

/**
 * Regresiones detectadas en el recorrido integral con datos ficticios
 * (Specs 005, 008, 010 y 012).
 */
class QaRecorridoRegressionTest extends TestCase
{
    public function test_spec008_el_formulario_de_riesgos_envia_claves_de_categoria_validas(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::SeguimientoControl->value]);

        $page = $this->actingAs($manager)->get(route('projects.risks.index', $project))->assertOk();
        $page->assertSee('<option value="tecnico"', false)->assertSee('Técnico');
        $page->assertDontSee('<option value="Técnico"', false);
    }

    public function test_spec008_no_admite_fecha_de_corte_evm_futura(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::SeguimientoControl->value]);

        $this->actingAs($manager)
            ->post(route('projects.evm.store', $project), ['cutoff_date' => now()->addDay()->toDateString()])
            ->assertSessionHasErrors('cutoff_date');

        $this->assertSame(0, EvmSnapshot::where('project_id', (string) $project->getKey())->count());
    }

    public function test_spec008_valida_actividades_afectadas_al_registrar_y_traduce_atributos(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::SeguimientoControl->value]);
        Baseline::create([
            'project_id' => (string) $project->getKey(), 'version' => 1,
            'approved_at' => '2026-12-01T00:00:00+00:00', 'approved_by' => 'Gerente', 'reason' => 'Fixture',
            'bac' => 1000, 'wbs_snapshot' => [], 'backlog_snapshot' => [],
            'activities' => [['id' => 'a-1', 'name' => 'Desarrollar portal', 'start' => '2026-12-01', 'end' => '2026-12-10', 'planned_cost' => 1000, 'milestone' => false]],
            'planned_value_by_month' => ['2026-12' => 1000],
        ]);
        $payload = ['description' => 'Mover entrega', 'justification' => 'Proveedor', 'type' => 'cronograma', 'impact_days' => 5, 'impact_cost' => 0];

        $this->actingAs($manager)
            ->post(route('projects.changes.store', $project), $payload + ['affected_deliverables_text' => 'Portal'])
            ->assertSessionHasErrors('affected_deliverables');
        $this->assertSame(0, ChangeRequest::where('project_id', (string) $project->getKey())->count());

        $this->actingAs($manager)
            ->post(route('projects.changes.store', $project), ['type' => 'cronograma'])
            ->assertSessionHasErrors(['justification' => 'El campo justificación es obligatorio.']);

        $this->actingAs($manager)
            ->post(route('projects.changes.store', $project), $payload + ['affected_deliverables_text' => 'Desarrollar portal'])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, ChangeRequest::where('project_id', (string) $project->getKey())->count());
    }

    public function test_spec008_textos_de_seguimiento_sin_ingles_ni_referencias_internas(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::SeguimientoControl->value]);
        Baseline::create([
            'project_id' => (string) $project->getKey(), 'version' => 1,
            'approved_at' => '2026-12-01T00:00:00+00:00', 'approved_by' => 'Gerente', 'reason' => 'Fixture',
            'bac' => 1000, 'wbs_snapshot' => [], 'backlog_snapshot' => [], 'activities' => [],
            'planned_value_by_month' => ['2026-12' => 1000],
        ]);

        $this->actingAs($manager)->get(route('projects.show', $project))->assertOk()->assertDontSee('Spec 007');
        $this->actingAs($manager)->get(route('projects.evm.history', $project))->assertOk()->assertDontSee('Snapshots');
        $this->actingAs($manager)->get(route('projects.risks.index', $project))->assertOk()
            ->assertSee('Probabilidad (1–5) <span aria-hidden="true" class="text-red-700">*</span>', false);
        $this->actingAs($manager)->get(route('projects.lessons.index', $project))->assertOk()
            ->assertSee('Situación <span aria-hidden="true" class="text-red-700">*</span>', false);
        $this->actingAs($manager)->get(route('projects.changes.index', $project))->assertOk()
            ->assertSee('Justificación <span aria-hidden="true" class="text-red-700">*</span>', false);
    }
}
