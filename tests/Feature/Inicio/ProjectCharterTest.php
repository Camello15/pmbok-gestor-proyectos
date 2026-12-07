<?php

namespace Tests\Feature\Inicio;

use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use App\Services\PhaseService;
use DomainException;
use Tests\TestCase;

class ProjectCharterTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function validCharterPayload(array $overrides = []): array
    {
        return array_merge([
            'objective' => 'Implementar portal web de gestión académica con acceso unificado.',
            'business_justification' => 'Reducir en 40 % los tiempos de matrícula y trámites estudiantiles.',
            'high_level_scope' => 'Módulos de autenticación, inscripción en línea, pagos y reportes.',
            'preliminary_budget' => 52000,
            'preliminary_start_date' => '2026-02-01',
            'preliminary_end_date' => '2026-08-31',
            'sponsor_name' => 'Dra. Elena Viteri (Vicerrectorado)',
            'assumptions' => 'Disponibilidad de API institucional desde el mes 1.',
            'constraints' => 'Presupuesto máximo aprobado para el ejercicio fiscal 2026.',
            'success_criteria' => '95 % de matrículas procesadas en línea sin incidencias críticas.',
        ], $overrides);
    }

    public function test_unassigned_manager_and_superadmin_receive_403_on_charter_actions(): void
    {
        $owner = $this->gerente();
        $otherManager = $this->gerente();
        $superadmin = $this->superadmin();
        $project = Project::factory()->managedBy($owner)->create();

        $this->actingAs($otherManager)
            ->post(route('projects.charter.store', $project), $this->validCharterPayload())
            ->assertForbidden();

        $this->actingAs($superadmin)
            ->post(route('projects.charter.store', $project), $this->validCharterPayload())
            ->assertForbidden();

        $this->actingAs($otherManager)
            ->post(route('projects.charter.submit', $project))
            ->assertForbidden();

        $this->actingAs($otherManager)
            ->post(route('projects.charter.approve', $project), [
                'approved_by_name' => 'Sponsor',
                'approved_at' => '2026-02-02',
                'comment' => 'Aprobado',
            ])
            ->assertForbidden();

        $this->actingAs($otherManager)
            ->post(route('projects.charter.reject', $project), [
                'rejection_reason' => 'Falta detalle',
            ])
            ->assertForbidden();
    }

    public function test_manager_can_save_and_edit_charter_draft_with_audit_trail(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['budget' => 10000]);

        $this->actingAs($manager)
            ->post(route('projects.charter.store', $project), $this->validCharterPayload())
            ->assertRedirect(route('projects.show', $project));

        $charter = ProjectCharter::where('project_id', (string) $project->getKey())->first();
        $this->assertNotNull($charter);
        $this->assertSame('borrador', $charter->status);
        $this->assertSame(52000.0, (float) $charter->preliminary_budget);

        // Editar borrador registra valores anterior y nuevo en auditoría
        $this->actingAs($manager)
            ->post(route('projects.charter.store', $project), $this->validCharterPayload([
                'objective' => 'Objetivo actualizado del portal académico.',
                'preliminary_budget' => 58000,
            ]))
            ->assertRedirect(route('projects.show', $project));

        $charter->refresh();
        $this->assertSame('Objetivo actualizado del portal académico.', $charter->objective);
        $this->assertSame(58000.0, (float) $charter->preliminary_budget);

        $audit = AuditLog::where('project_id', (string) $project->getKey())
            ->where('action', 'acta.actualizada')
            ->latest()
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame(52000.0, (float) ($audit->old_values['preliminary_budget'] ?? 0));
        $this->assertSame(58000.0, (float) ($audit->new_values['preliminary_budget'] ?? 0));
    }

    public function test_validation_errors_are_returned_when_required_fields_are_missing(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create();

        $this->actingAs($manager)
            ->from(route('projects.show', $project))
            ->post(route('projects.charter.store', $project), [
                'objective' => '',
                'preliminary_budget' => -50,
                'preliminary_start_date' => '2026-05-10',
                'preliminary_end_date' => '2026-05-01',
            ])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHasErrors([
                'objective',
                'business_justification',
                'high_level_scope',
                'preliminary_budget',
                'preliminary_end_date',
                'sponsor_name',
                'success_criteria',
            ]);
    }

    public function test_submit_reject_and_approve_charter_completes_deliverables_and_syncs_budget(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['budget' => 10000]);

        // 1. Guardar borrador y enviar al sponsor
        $this->actingAs($manager)->post(route('projects.charter.store', $project), $this->validCharterPayload(['preliminary_budget' => 64500]));
        $this->actingAs($manager)->post(route('projects.charter.submit', $project))->assertRedirect();

        $charter = ProjectCharter::where('project_id', (string) $project->getKey())->firstOrFail();
        $this->assertSame('pendiente_aprobacion', $charter->status);

        // No se puede editar mientras está pendiente de aprobación
        $this->actingAs($manager)
            ->post(route('projects.charter.store', $project), $this->validCharterPayload(['objective' => 'Intento de cambio']))
            ->assertSessionHasErrors('charter');

        // 2. Rechazo del sponsor devuelve a borrador con motivo visible
        $this->actingAs($manager)
            ->post(route('projects.charter.reject', $project), ['rejection_reason' => 'Ajustar hitos del tercer trimestre'])
            ->assertRedirect();

        $charter->refresh();
        $this->assertSame('borrador', $charter->status);
        $this->assertSame('Ajustar hitos del tercer trimestre', $charter->rejection_reason);

        $this->actingAs($manager)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Ajustar hitos del tercer trimestre');

        // 3. Reenviar y aprobar por el sponsor
        $this->actingAs($manager)->post(route('projects.charter.submit', $project));
        $this->actingAs($manager)
            ->post(route('projects.charter.approve', $project), [
                'approved_by_name' => 'Dra. Elena Viteri',
                'approved_at' => '2026-02-05',
                'comment' => 'Acta aprobada conforme al presupuesto institucional.',
                'evidence' => 'Oficio VIC-2026-019',
            ])
            ->assertRedirect();

        $charter->refresh();
        $project->refresh();

        $this->assertSame('aprobada', $charter->status);
        $this->assertSame(64500.0, (float) $project->budget);

        $deliverables = collect($project->deliverablesFor(Phase::Inicio))->keyBy('key');
        $this->assertTrue((bool) $deliverables['acta_constitucion']['completed']);
        $this->assertTrue((bool) $deliverables['aprobacion_sponsor']['completed']);
        $this->assertFalse((bool) $deliverables['registro_interesados']['completed']);

        // No se puede solicitar paso a Planificación sin al menos 1 interesado
        $this->expectException(DomainException::class);
        app(PhaseService::class)->requestAdvance($project, $manager);
    }

    public function test_cannot_request_advance_to_planificacion_without_approved_charter(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create();

        Stakeholder::create([
            'project_id' => (string) $project->getKey(),
            'name' => 'Carlos Méndez',
            'role_or_organization' => 'Sponsor técnico',
            'power' => 4,
            'interest' => 5,
            'quadrant' => 'gestionar_de_cerca',
            'engagement_strategy' => 'Reuniones semanales',
        ]);
        app(PhaseService::class)->completeDeliverable($project, 'registro_interesados', $manager);

        $this->expectException(DomainException::class);
        app(PhaseService::class)->requestAdvance($project->fresh(), $manager);
    }
}
