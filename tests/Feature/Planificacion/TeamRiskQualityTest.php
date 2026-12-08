<?php

namespace Tests\Feature\Planificacion;

use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\Baseline;
use App\Models\CommunicationItem;
use App\Models\Project;
use App\Models\QualityCriterion;
use App\Models\RaciAssignment;
use App\Models\Risk;
use App\Models\Stakeholder;
use App\Models\TeamMember;
use App\Models\User;
use Tests\TestCase;

/**
 * Spec 006 · entrega 3 (T010): equipo y RACI, riesgos, comunicaciones y calidad.
 */
class TeamRiskQualityTest extends TestCase
{
    private function planningProject(User $manager): Project
    {
        return Project::factory()->managedBy($manager)->create(['current_phase' => Phase::Planificacion->value]);
    }

    private function deliverableCompleted(Project $project, string $key): bool
    {
        $project->refresh();

        return (bool) collect($project->deliverablesFor(Phase::Planificacion))->keyBy('key')[$key]['completed'];
    }

    /**
     * @return array<int, string>
     */
    private function team(Project $project): array
    {
        return collect([['Carla', 'Líder', 28], ['Jorge', 'Dev', 20], ['Paola', 'QA', 16]])
            ->map(fn ($m) => (string) TeamMember::create([
                'project_id' => (string) $project->getKey(), 'name' => $m[0], 'role' => $m[1], 'hourly_rate' => $m[2],
            ])->getKey())->all();
    }

    private function riskData(int $probability, int $impact): array
    {
        return [
            'description' => 'Cambios de requisitos',
            'category' => 'alcance',
            'probability' => $probability,
            'impact' => $impact,
            'response_strategy' => 'mitigar',
            'owner' => 'Gerente',
        ];
    }

    public function test_el_equipo_se_registra_en_planificacion_con_su_tarifa(): void
    {
        $manager = $this->gerente();
        $project = $this->planningProject($manager);

        $this->actingAs($manager)->post(route('projects.execution.team-members.store', $project), [
            'name' => 'Carla Ruiz', 'role' => 'Líder técnica', 'hourly_rate' => 28.5,
        ])->assertRedirect(route('projects.show', $project))->assertSessionHasNoErrors();

        $member = TeamMember::where('project_id', (string) $project->getKey())->firstOrFail();
        $this->assertSame(28.5, $member->hourly_rate);
    }

    public function test_la_fila_raci_exige_exactamente_un_aprobador(): void
    {
        $manager = $this->gerente();
        $project = $this->planningProject($manager);
        [$carla, $jorge, $paola] = $this->team($project);

        $this->actingAs($manager)->post(route('projects.planning.raci.store', $project), [
            'item_label' => 'Diseño', 'assignments' => [$carla => 'R', $jorge => 'C', $paola => 'I'],
        ])->assertSessionHasErrors('raci');

        $this->actingAs($manager)->post(route('projects.planning.raci.store', $project), [
            'item_label' => 'Diseño', 'assignments' => [$carla => 'A', $jorge => 'A', $paola => 'R'],
        ])->assertSessionHasErrors('raci');

        $this->assertSame(0, RaciAssignment::count());
        $this->assertFalse($this->deliverableCompleted($project, 'matriz_raci'));

        $this->actingAs($manager)->post(route('projects.planning.raci.store', $project), [
            'item_label' => 'Diseño', 'assignments' => [$carla => 'A', $jorge => 'R', $paola => ''],
        ])->assertSessionHasNoErrors();

        $row = RaciAssignment::firstOrFail();
        $this->assertSame([$carla => 'A', $jorge => 'R'], $row->assignments);
        $this->assertTrue($this->deliverableCompleted($project, 'matriz_raci'));
        $this->assertTrue(AuditLog::where('action', 'planificacion.raci_registrada')->exists());
    }

    public function test_la_raci_rechaza_miembros_de_otro_proyecto(): void
    {
        $manager = $this->gerente();
        $project = $this->planningProject($manager);
        $this->team($project);
        [$ajeno] = $this->team($this->planningProject($manager));

        $this->actingAs($manager)->post(route('projects.planning.raci.store', $project), [
            'item_label' => 'Diseño', 'assignments' => [$ajeno => 'A'],
        ])->assertSessionHasErrors('raci');
    }

    /**
     * SC-001: la severidad y su nivel se calculan bien en los 25 casos de probabilidad × impacto.
     */
    public function test_severidad_en_los_25_casos(): void
    {
        for ($p = 1; $p <= 5; $p++) {
            for ($i = 1; $i <= 5; $i++) {
                $expected = $p * $i;
                $level = $expected <= 6 ? 'baja' : ($expected <= 12 ? 'media' : 'alta');
                $this->assertSame(['severity' => $expected, 'level' => $level], Risk::assess($p, $i), "P={$p} I={$i}");
            }
        }

        $this->assertSame('baja', Risk::assess(2, 3)['level']);
        $this->assertSame('media', Risk::assess(2, 4)['level']);
        $this->assertSame('media', Risk::assess(3, 4)['level']);
        $this->assertSame('alta', Risk::assess(3, 5)['level']);
    }

    public function test_registrar_y_reevaluar_un_riesgo(): void
    {
        $manager = $this->gerente();
        $project = $this->planningProject($manager);

        $this->actingAs($manager)->post(route('projects.planning.risks.store', $project), $this->riskData(4, 5))
            ->assertSessionHasNoErrors();

        $risk = Risk::firstOrFail();
        $this->assertSame(20, $risk->severity);
        $this->assertSame('alta', $risk->severity_level);
        $this->assertTrue($this->deliverableCompleted($project, 'registro_riesgos'));

        $this->actingAs($manager)->patch(route('projects.planning.risks.update', [$project, $risk]), [
            'probability' => 2, 'impact' => 3, 'response_strategy' => 'aceptar', 'owner' => 'Gerente',
        ])->assertSessionHasNoErrors();

        $risk->refresh();
        $this->assertSame(6, $risk->severity);
        $this->assertSame('baja', $risk->severity_level);
        $this->assertSame('Cambios de requisitos', $risk->description);

        $this->actingAs($manager)->post(route('projects.planning.risks.store', $project), $this->riskData(6, 1))
            ->assertSessionHasErrors('probability');
    }

    public function test_borrar_el_ultimo_riesgo_reabre_el_entregable(): void
    {
        $manager = $this->gerente();
        $project = $this->planningProject($manager);
        $this->actingAs($manager)->post(route('projects.planning.risks.store', $project), $this->riskData(3, 3));
        $risk = Risk::firstOrFail();

        $this->actingAs($manager)->delete(route('projects.planning.risks.destroy', [$project, $risk]))
            ->assertSessionHasNoErrors();

        $this->assertSame(0, Risk::count());
        $this->assertFalse($this->deliverableCompleted($project, 'registro_riesgos'));
    }

    public function test_el_plan_de_comunicaciones_se_vincula_a_interesados_del_proyecto(): void
    {
        $manager = $this->gerente();
        $project = $this->planningProject($manager);
        $other = $this->planningProject($manager);
        $make = fn (Project $p) => Stakeholder::create([
            'project_id' => (string) $p->getKey(), 'name' => 'Sponsor', 'role_or_organization' => 'Rectorado',
            'power' => 5, 'interest' => 4, 'quadrant' => Stakeholder::QUADRANT_MANAGE_CLOSELY, 'engagement_strategy' => 'x',
        ]);
        $own = $make($project);
        $foreign = $make($other);
        $data = ['information' => 'Informe de avance', 'frequency' => 'quincenal', 'channel' => 'Correo', 'responsible' => 'Gerente'];

        $this->actingAs($manager)->post(route('projects.planning.communications.store', $project), [
            'stakeholder_id' => (string) $foreign->getKey(), ...$data,
        ])->assertSessionHasErrors('communication');

        $this->actingAs($manager)->post(route('projects.planning.communications.store', $project), [
            'stakeholder_id' => (string) $own->getKey(), ...$data,
        ])->assertSessionHasNoErrors();

        $this->assertSame((string) $own->getKey(), CommunicationItem::firstOrFail()->stakeholder_id);
        $this->assertTrue($this->deliverableCompleted($project, 'plan_comunicaciones'));
    }

    public function test_criterios_de_calidad(): void
    {
        $manager = $this->gerente();
        $project = $this->planningProject($manager);

        $this->actingAs($manager)->post(route('projects.planning.quality.store', $project), [
            'deliverable_name' => 'Módulo principal',
            'quality_standard' => 'Cobertura ≥ 80 %',
            'acceptance_criteria' => 'El usuario completa los flujos sin ayuda',
            'verification_method' => 'Pruebas automatizadas',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, QualityCriterion::count());
        $this->assertTrue($this->deliverableCompleted($project, 'criterios_calidad'));
    }

    public function test_los_cuatro_entregables_son_automaticos(): void
    {
        $manager = $this->gerente();
        $project = $this->planningProject($manager);

        $this->actingAs($manager)->patch(route('projects.deliverables.update', [$project, 'registro_riesgos']), [
            'completed' => '1', 'evidence' => 'x',
        ])->assertSessionHasErrors('deliverable');

        $this->assertFalse($this->deliverableCompleted($project, 'registro_riesgos'));
    }

    public function test_siguen_editables_despues_de_la_linea_base(): void
    {
        $manager = $this->gerente();
        $project = $this->planningProject($manager);
        Baseline::create(['project_id' => (string) $project->getKey(), 'version' => 1, 'bac' => 1000, 'activities' => [], 'planned_value_by_month' => []]);

        $this->actingAs($manager)->post(route('projects.planning.risks.store', $project), $this->riskData(2, 2))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Risk::count());
    }

    public function test_un_gerente_ajeno_recibe_403_en_cada_ruta(): void
    {
        $owner = $this->gerente();
        $project = $this->planningProject($owner);
        [$member] = $this->team($project);
        $pid = (string) $project->getKey();
        $raci = RaciAssignment::create(['project_id' => $pid, 'item_label' => 'x', 'assignments' => [$member => 'A']]);
        $risk = Risk::create(['project_id' => $pid, ...$this->riskData(1, 1), 'severity' => 1, 'severity_level' => 'baja']);
        $com = CommunicationItem::create(['project_id' => $pid, 'stakeholder_id' => 'x', 'information' => 'x', 'frequency' => 'diaria', 'channel' => 'x', 'responsible' => 'x']);
        $qc = QualityCriterion::create(['project_id' => $pid, 'deliverable_name' => 'x', 'quality_standard' => 'x', 'acceptance_criteria' => 'x']);

        $intruder = $this->gerente();
        $this->actingAs($intruder);

        $this->post(route('projects.planning.raci.store', $project), ['item_label' => 'x', 'assignments' => [$member => 'A']])->assertForbidden();
        $this->delete(route('projects.planning.raci.destroy', [$project, $raci]))->assertForbidden();
        $this->post(route('projects.planning.risks.store', $project), $this->riskData(1, 1))->assertForbidden();
        $this->patch(route('projects.planning.risks.update', [$project, $risk]), $this->riskData(1, 1))->assertForbidden();
        $this->delete(route('projects.planning.risks.destroy', [$project, $risk]))->assertForbidden();
        $this->post(route('projects.planning.communications.store', $project), [])->assertForbidden();
        $this->delete(route('projects.planning.communications.destroy', [$project, $com]))->assertForbidden();
        $this->post(route('projects.planning.quality.store', $project), [])->assertForbidden();
        $this->delete(route('projects.planning.quality.destroy', [$project, $qc]))->assertForbidden();
        $this->post(route('projects.execution.team-members.store', $project), ['name' => 'x', 'role' => 'x', 'hourly_rate' => 1])->assertForbidden();

        $this->assertSame(1, Risk::count());
    }

    public function test_la_vista_de_planificacion_muestra_las_cuatro_secciones(): void
    {
        $manager = $this->gerente();
        $project = $this->planningProject($manager);
        $this->team($project);

        $this->actingAs($manager)->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('6. Equipo y matriz RACI')
            ->assertSee('7. Registro de riesgos')
            ->assertSee('8. Plan de comunicaciones')
            ->assertSee('9. Criterios de calidad y aceptación')
            ->assertSee('Carla');
    }
}
