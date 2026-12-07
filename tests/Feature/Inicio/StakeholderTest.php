<?php

namespace Tests\Feature\Inicio;

use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\Stakeholder;
use Tests\TestCase;

class StakeholderTest extends TestCase
{
    public function test_unassigned_manager_receives_403_on_stakeholder_endpoints(): void
    {
        $owner = $this->gerente();
        $otherManager = $this->gerente();
        $project = Project::factory()->managedBy($owner)->create();

        $stakeholder = Stakeholder::create([
            'project_id' => (string) $project->getKey(),
            'name' => 'Ana Ruiz',
            'role_or_organization' => 'Directora TI',
            'power' => 5,
            'interest' => 4,
            'quadrant' => 'gestionar_de_cerca',
            'engagement_strategy' => 'Comité quincenal',
        ]);

        $this->actingAs($otherManager)
            ->post(route('projects.stakeholders.store', $project), [
                'name' => 'Intruso',
                'role_or_organization' => 'Externo',
                'power' => 3,
                'interest' => 3,
                'engagement_strategy' => 'Correo',
            ])
            ->assertForbidden();

        $this->actingAs($otherManager)
            ->patch(route('projects.stakeholders.update', [$project, $stakeholder]), [
                'name' => 'Editado',
                'role_or_organization' => 'Externo',
                'power' => 2,
                'interest' => 2,
                'engagement_strategy' => 'Correo',
            ])
            ->assertForbidden();

        $this->actingAs($otherManager)
            ->delete(route('projects.stakeholders.destroy', [$project, $stakeholder]))
            ->assertForbidden();
    }

    public function test_stakeholder_quadrant_calculation_and_deliverable_lifecycle(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create();

        // 1. Crear primer interesado (Poder 5, Interés 4 -> Gestionar de cerca)
        $this->actingAs($manager)
            ->post(route('projects.stakeholders.store', $project), [
                'name' => 'Laura Gómez',
                'role_or_organization' => 'Decana',
                'contact' => 'lgomez@utpl.edu.ec',
                'power' => 5,
                'interest' => 4,
                'engagement_strategy' => 'Sesiones ejecutivas quincenales',
            ])
            ->assertRedirect(route('projects.show', $project));

        $project->refresh();
        $deliverables = collect($project->deliverablesFor(Phase::Inicio))->keyBy('key');
        $this->assertTrue((bool) $deliverables['registro_interesados']['completed']);

        // 2. Crear los otros 3 cuadrantes (umbral >= 3 es alto)
        $cases = [
            ['name' => 'Gerente Financiero', 'power' => 3, 'interest' => 2, 'expected' => 'mantener_satisfecho'],
            ['name' => 'Representante Estudiantil', 'power' => 2, 'interest' => 3, 'expected' => 'mantener_informado'],
            ['name' => 'Proveedor Externo', 'power' => 1, 'interest' => 2, 'expected' => 'monitorear'],
        ];

        foreach ($cases as $c) {
            $this->actingAs($manager)->post(route('projects.stakeholders.store', $project), [
                'name' => $c['name'],
                'role_or_organization' => 'Organización',
                'power' => $c['power'],
                'interest' => $c['interest'],
                'engagement_strategy' => 'Boletín mensual',
            ]);

            $saved = Stakeholder::where('project_id', (string) $project->getKey())
                ->where('name', $c['name'])
                ->firstOrFail();
            $this->assertSame($c['expected'], $saved->quadrant);
        }

        // 3. Editar interesado cambia cuadrante y audita
        $first = Stakeholder::where('project_id', (string) $project->getKey())
            ->where('name', 'Laura Gómez')
            ->firstOrFail();

        $this->actingAs($manager)
            ->patch(route('projects.stakeholders.update', [$project, $first]), [
                'name' => 'Laura Gómez',
                'role_or_organization' => 'Decana',
                'contact' => 'lgomez@utpl.edu.ec',
                'power' => 2,
                'interest' => 2,
                'engagement_strategy' => 'Seguimiento trimestral',
            ])
            ->assertRedirect(route('projects.show', $project));

        $first->refresh();
        $this->assertSame('monitorear', $first->quadrant);
        $this->assertTrue(AuditLog::where('project_id', (string) $project->getKey())->where('action', 'interesado.actualizado')->exists());

        // 4. Eliminar todos los interesados reabre el entregable registro_interesados
        $all = Stakeholder::where('project_id', (string) $project->getKey())->get();
        foreach ($all as $item) {
            $this->actingAs($manager)
                ->delete(route('projects.stakeholders.destroy', [$project, $item]))
                ->assertRedirect(route('projects.show', $project));
        }

        $project->refresh();
        $deliverablesAfterDelete = collect($project->deliverablesFor(Phase::Inicio))->keyBy('key');
        $this->assertFalse((bool) $deliverablesAfterDelete['registro_interesados']['completed']);
        $this->assertTrue(AuditLog::where('project_id', (string) $project->getKey())->where('action', 'interesado.eliminado')->exists());
    }
}
