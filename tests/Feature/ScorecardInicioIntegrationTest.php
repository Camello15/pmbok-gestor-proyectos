<?php

namespace Tests\Feature;

use App\Enums\Phase;
use App\Models\Project;
use Tests\TestCase;

class ScorecardInicioIntegrationTest extends TestCase
{
    public function test_el_cmi_refleja_los_entregables_completados_por_el_flujo_real_de_inicio(): void
    {
        $manager = $this->gerente();
        $endDate = now()->addMonths(3)->format('Y-m-d');
        $project = Project::factory()->managedBy($manager)->create([
            'current_phase' => Phase::Inicio->value,
            'end_date' => $endDate,
        ]);

        $this->actingAs($manager)
            ->post(route('projects.charter.store', $project), [
                'objective' => 'Poner en marcha el portal institucional.',
                'business_justification' => 'Reducir el tiempo de atención a estudiantes.',
                'high_level_scope' => 'Portal web con autenticación y trámites principales.',
                'preliminary_budget' => 25000,
                'preliminary_start_date' => now()->format('Y-m-d'),
                'preliminary_end_date' => $endDate,
                'sponsor_name' => 'Sponsor Institucional',
                'assumptions' => 'Los equipos estarán disponibles.',
                'constraints' => 'Presupuesto aprobado para el periodo vigente.',
                'success_criteria' => 'El portal estará disponible para sus usuarios.',
            ])
            ->assertRedirect(route('projects.show', $project));

        $this->actingAs($manager)
            ->post(route('projects.charter.submit', $project))
            ->assertRedirect();

        $this->actingAs($manager)
            ->post(route('projects.charter.approve', $project), [
                'approved_by_name' => 'Sponsor Institucional',
                'approved_at' => now()->format('Y-m-d'),
                'comment' => 'Acta aprobada para iniciar el proyecto.',
            ])
            ->assertRedirect();

        $this->actingAs($manager)
            ->post(route('projects.stakeholders.store', $project), [
                'name' => 'Sponsor Institucional',
                'role_or_organization' => 'Patrocinador',
                'power' => 5,
                'interest' => 5,
                'engagement_strategy' => 'Revisión ejecutiva periódica.',
            ])
            ->assertRedirect(route('projects.show', $project));

        $project->refresh();
        $deliverables = collect($project->deliverablesFor(Phase::Inicio))->keyBy('key');
        foreach (['acta_constitucion', 'aprobacion_sponsor', 'registro_interesados'] as $key) {
            $this->assertTrue((bool) $deliverables[$key]['completed'], "El entregable {$key} debe estar completo.");
        }

        $this->actingAs($manager)
            ->get(route('projects.scorecard', $project))
            ->assertOk()
            ->assertSee('3 de 3 entregables obligatorios completados;')
            ->assertSee('0 pendientes.')
            ->assertSee('Acta de constitución')
            ->assertSee('Aprobación del acta por el sponsor')
            ->assertSee('Registro de interesados (poder/interés)');
    }
}
