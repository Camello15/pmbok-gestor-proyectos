<?php

namespace Tests\Feature\SeguimientoControl;

use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\Risk;
use App\Models\User;
use Tests\TestCase;

class RiskTrackingTest extends TestCase
{
    public function test_manager_creates_and_consults_project_risk_with_computed_severity(): void
    {
        $manager = $this->gerente();
        $project = $this->projectFor($manager);

        $this->actingAs($manager)
            ->post(route('projects.risks.store', $project), $this->validRisk())
            ->assertRedirect(route('projects.risks.index', $project));

        $risk = Risk::where('project_id', (string) $project->getKey())->first();
        $this->assertNotNull($risk);
        $this->assertSame(3, $risk->probability);
        $this->assertSame(5, $risk->impact);
        $this->assertSame(15, $risk->severity);
        $this->assertSame('alta', $risk->severity_level);
        $this->assertSame('abierto', $risk->status);
        $this->assertSame((string) $project->getKey(), (string) $risk->project->getKey());

        $audit = AuditLog::where('action', 'seguimiento.riesgo_creado')->first();
        $this->assertNotNull($audit);
        $this->assertSame((string) $manager->getKey(), $audit->user_id);

        $this->actingAs($manager)
            ->get(route('projects.risks.index', $project))
            ->assertOk()
            ->assertSee('Riesgo técnico de integración')
            ->assertSee('3 × 5 = 15')
            ->assertSee('Alta');
    }

    public function test_manager_status_change_is_audited_and_completes_risk_follow_up(): void
    {
        $manager = $this->gerente();
        $project = $this->projectFor($manager);
        $risk = $this->createRisk($manager, $project);

        $this->actingAs($manager)
            ->patch(route('projects.risks.status.update', [$project, $risk]), ['status' => 'en_seguimiento'])
            ->assertRedirect(route('projects.risks.index', $project));

        $risk->refresh();
        $this->assertSame('en_seguimiento', $risk->status);
        $audit = AuditLog::where('action', 'seguimiento.riesgo_estado_actualizado')->first();
        $this->assertNotNull($audit);
        $this->assertSame(['status' => 'abierto'], $audit->old_values);
        $this->assertSame(['status' => 'en_seguimiento'], $audit->new_values);

        $project->refresh();
        $followUp = collect($project->deliverables)->firstWhere('key', 'seguimiento_riesgos');
        $this->assertTrue($followUp['completed']);
        $this->assertTrue($followUp['auto']);
    }

    public function test_risk_follow_up_cannot_be_marked_manually(): void
    {
        $manager = $this->gerente();
        $project = $this->projectFor($manager);

        $this->actingAs($manager)
            ->patch(route('projects.deliverables.update', [$project, 'seguimiento_riesgos']), [
                'completed' => true,
                'evidence' => 'Sin actualización real',
            ])
            ->assertSessionHasErrors('deliverable');

        $this->assertFalse(collect($project->fresh()->deliverables)->firstWhere('key', 'seguimiento_riesgos')['completed']);
    }

    public function test_solo_el_gerente_asignado_puede_crear_y_actualizar_riesgos(): void
    {
        $manager = $this->gerente();
        $otherManager = $this->gerente();
        $superadmin = $this->superadmin();
        $project = $this->projectFor($manager);
        $otherProject = $this->projectFor($otherManager, 'PRY-RISK-OTHER');
        $risk = $this->createRisk($manager, $project);

        $this->actingAs($otherManager)
            ->get(route('projects.risks.index', $project))
            ->assertForbidden();
        $this->actingAs($otherManager)
            ->post(route('projects.risks.store', $project), $this->validRisk())
            ->assertForbidden();
        $this->actingAs($otherManager)
            ->patch(route('projects.risks.status.update', [$project, $risk]), ['status' => 'cerrado'])
            ->assertForbidden();
        $this->actingAs($superadmin)
            ->patch(route('projects.risks.status.update', [$project, $risk]), ['status' => 'cerrado'])
            ->assertForbidden();
        $this->actingAs($manager)
            ->get(route('projects.risks.index', $otherProject))
            ->assertForbidden();

        $this->assertSame('abierto', $risk->fresh()->status);
    }

    public function test_rechaza_categoria_escala_y_estado_fuera_de_lo_especificado(): void
    {
        $manager = $this->gerente();
        $project = $this->projectFor($manager);
        $invalid = $this->validRisk();
        $invalid['category'] = 'legal';
        $invalid['probability'] = 6;
        $invalid['impact'] = 0;
        $invalid['response_strategy'] = 'compartir';
        $invalid['status'] = 'mitigado';

        $this->actingAs($manager)
            ->post(route('projects.risks.store', $project), $invalid)
            ->assertSessionHasErrors(['category', 'probability', 'impact', 'response_strategy', 'status']);
        $this->assertSame(0, Risk::count());
    }

    public function test_un_riesgo_de_otro_proyecto_no_se_puede_actualizar_por_ruta_anidada(): void
    {
        $manager = $this->gerente();
        $otherManager = $this->gerente();
        $project = $this->projectFor($manager);
        $otherProject = $this->projectFor($otherManager, 'PRY-RISK-2');
        $risk = $this->createRisk($manager, $project);

        $this->actingAs($otherManager)
            ->patch(route('projects.risks.status.update', [$otherProject, $risk]), ['status' => 'cerrado'])
            ->assertNotFound();

        $this->assertSame('abierto', $risk->fresh()->status);
    }

    /** @return array<string, mixed> */
    private function validRisk(): array
    {
        return [
            'description' => 'Riesgo técnico de integración',
            'category' => 'tecnico',
            'probability' => 3,
            'impact' => 5,
            'response_strategy' => 'mitigar',
            'response_plan' => 'Preparar una prueba de integración temprana.',
            'owner' => 'Líder técnico',
            'trigger' => 'Falla de comunicación con el servicio externo.',
            'status' => 'abierto',
        ];
    }

    private function projectFor(User $manager, string $code = 'PRY-RISK'): Project
    {
        return Project::factory()->create([
            'code' => $code,
            'manager_id' => (string) $manager->getKey(),
            'current_phase' => Phase::SeguimientoControl->value,
        ]);
    }

    private function createRisk(User $manager, Project $project): Risk
    {
        $this->actingAs($manager)
            ->post(route('projects.risks.store', $project), $this->validRisk())
            ->assertRedirect(route('projects.risks.index', $project));

        return Risk::where('project_id', (string) $project->getKey())->firstOrFail();
    }
}
