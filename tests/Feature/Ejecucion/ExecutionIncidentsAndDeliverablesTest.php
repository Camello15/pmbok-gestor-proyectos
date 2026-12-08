<?php

namespace Tests\Feature\Ejecucion;

use App\Enums\Phase;
use App\Models\ClientDeliverable;
use App\Models\Incident;
use App\Models\Project;
use Tests\TestCase;

class ExecutionIncidentsAndDeliverablesTest extends TestCase
{
    public function test_creates_updates_and_filters_incidents_including_client_reported(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::Ejecucion->value]);

        // Incidente interno de prioridad media
        $this->actingAs($manager)
            ->post(route('projects.execution.incidents.store', $project), [
                'title' => 'Latencia en consultas de reportes',
                'description' => 'El tiempo de respuesta supera 3 segundos en horas pico.',
                'priority' => 'media',
                'owner' => 'Carlos Ruiz',
                'status' => 'abierto',
                'reported_by_client' => '0',
            ])
            ->assertRedirect(route('projects.show', $project));

        // Incidente crítico reportado por el cliente
        $this->actingAs($manager)
            ->post(route('projects.execution.incidents.store', $project), [
                'title' => 'Error de cálculo en factura electrónica',
                'description' => 'El cliente reporta diferencia de centavos en el redondeo del IVA.',
                'priority' => 'critica',
                'owner' => 'Elena Mora',
                'status' => 'abierto',
                'reported_by_client' => '1',
            ])
            ->assertRedirect(route('projects.show', $project));

        $clientIncident = Incident::where('project_id', (string) $project->getKey())
            ->where('reported_by_client', true)
            ->first();
        $this->assertNotNull($clientIncident);
        $this->assertSame('critica', $clientIncident->priority);

        // Filtrar en la vista por reportados por el cliente
        $this->actingAs($manager)
            ->get(route('projects.show', [$project, 'incident_client' => '1']))
            ->assertOk()
            ->assertSee('Error de cálculo en factura electrónica')
            ->assertDontSee('Latencia en consultas de reportes');

        // Actualizar incidente a resuelto con resolución documentada
        $this->actingAs($manager)
            ->patch(route('projects.execution.incidents.update', [$project, $clientIncident]), [
                'priority' => 'critica',
                'owner' => 'Elena Mora',
                'status' => 'resuelto',
                'resolution' => 'Se ajustó el redondeo a 2 decimales antes de sumar impuestos.',
                'reported_by_client' => '1',
            ])
            ->assertRedirect(route('projects.show', $project));

        $clientIncident->refresh();
        $this->assertSame('resuelto', $clientIncident->status);
        $this->assertStringContainsString('redondeo', (string) $clientIncident->resolution);
    }

    public function test_client_deliverables_presentation_rejection_with_reason_and_acceptance_flow(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::Ejecucion->value]);

        // 1. Crear entregable del producto
        $this->actingAs($manager)
            ->post(route('projects.execution.client-deliverables.store', $project), [
                'name' => 'Portal de autogestión v1.0',
                'description' => 'Módulo web desplegado en ambiente de homologación.',
                'scope_ref_type' => 'wbs',
                'scope_ref_id' => '1.2',
            ])
            ->assertRedirect(route('projects.show', $project));

        $deliverable = ClientDeliverable::where('project_id', (string) $project->getKey())->first();
        $this->assertNotNull($deliverable);
        $this->assertSame('en_trabajo', $deliverable->status);

        // 2. Presentar al cliente -> pasa a en_revision_cliente y completa entregables_presentados
        $this->actingAs($manager)
            ->post(route('projects.execution.client-deliverables.present', [$project, $deliverable]))
            ->assertRedirect(route('projects.show', $project));

        $deliverable->refresh();
        $this->assertSame('en_revision_cliente', $deliverable->status);

        $project->refresh();
        $phaseDeliverables = collect($project->deliverablesFor(Phase::Ejecucion))->keyBy('key');
        $this->assertTrue((bool) $phaseDeliverables['entregables_presentados']['completed']);

        // 3. Rechazar sin motivo obligatorio -> falla validación
        $this->actingAs($manager)
            ->post(route('projects.execution.client-deliverables.reject', [$project, $deliverable]), [
                'rejection_reason' => '',
            ])
            ->assertSessionHasErrors('rejection_reason');

        // 4. Rechazar con motivo obligatorio -> vuelve a en_trabajo y el motivo queda visible
        $this->actingAs($manager)
            ->post(route('projects.execution.client-deliverables.reject', [$project, $deliverable]), [
                'reviewed_by' => 'Patricio Vélez (Sponsor)',
                'reviewed_at' => '2026-09-20',
                'rejection_reason' => 'Falta incluir exportación a PDF en el historial de pagos.',
            ])
            ->assertRedirect(route('projects.show', $project));

        $deliverable->refresh();
        $this->assertSame('en_trabajo', $deliverable->status);
        $this->assertSame('Falta incluir exportación a PDF en el historial de pagos.', $deliverable->last_rejection_reason);

        $this->actingAs($manager)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Falta incluir exportación a PDF en el historial de pagos.');

        // 5. Volver a presentar y registrar aceptación formal del cliente
        $this->actingAs($manager)
            ->post(route('projects.execution.client-deliverables.present', [$project, $deliverable]))
            ->assertRedirect(route('projects.show', $project));

        $this->actingAs($manager)
            ->post(route('projects.execution.client-deliverables.accept', [$project, $deliverable]), [
                'reviewed_by' => 'Patricio Vélez (Sponsor)',
                'reviewed_at' => '2026-09-25',
                'review_comment' => 'Entregable conforme con los criterios de aceptación.',
            ])
            ->assertRedirect(route('projects.show', $project));

        $deliverable->refresh();
        $this->assertSame('aceptado', $deliverable->status);
        $this->assertSame('Patricio Vélez (Sponsor)', $deliverable->reviewed_by);
        $this->assertSame('2026-09-25', $deliverable->reviewed_at);
    }
}
