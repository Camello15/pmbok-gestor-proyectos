<?php

namespace Tests\Feature;

use App\Enums\Phase;
use App\Models\Incident;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\WbsItem;
use Tests\TestCase;

/**
 * Cada fase solo acepta sus propios artefactos mientras el proyecto está en ella.
 */
class PhaseGuardTest extends TestCase
{
    public function test_no_se_crea_una_edt_en_un_proyecto_que_sigue_en_inicio(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::Inicio->value]);

        $this->actingAs($manager)->post(route('projects.planning.wbs.store', $project), [
            'code' => '1', 'name' => 'Sistema', 'deliverable_description' => 'x',
        ])->assertRedirect(route('projects.show', $project))
            ->assertSessionHasErrors(['phase' => 'Esta acción corresponde a la fase de Planificación, y el proyecto está en Inicio.']);

        $this->assertSame(0, WbsItem::count());
        $project->refresh();
        $this->assertFalse((bool) collect($project->deliverablesFor(Phase::Planificacion))->keyBy('key')['edt_backlog']['completed']);
    }

    public function test_no_se_registran_incidentes_fuera_de_ejecucion(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::Planificacion->value]);

        $this->actingAs($manager)->post(route('projects.execution.incidents.store', $project), [
            'title' => 'Falla', 'description' => 'x', 'priority' => 'alta',
        ])->assertSessionHasErrors('phase');

        $this->assertSame(0, Incident::count());
    }

    public function test_el_acta_no_se_edita_despues_de_inicio(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::Ejecucion->value]);

        $this->actingAs($manager)->post(route('projects.charter.store', $project), ['objective' => 'x'])
            ->assertSessionHasErrors('phase');
    }

    public function test_el_cierre_solo_se_registra_en_cierre(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::SeguimientoControl->value]);

        $this->actingAs($manager)->post(route('projects.closure.formal-acceptance', $project), ['note' => 'x'])
            ->assertSessionHasErrors('phase');
    }

    public function test_el_equipo_se_puede_registrar_en_planificacion_y_en_ejecucion(): void
    {
        $manager = $this->gerente();
        $data = ['name' => 'Dev', 'role' => 'Desarrollador', 'hourly_rate' => 20];

        foreach ([Phase::Planificacion, Phase::Ejecucion] as $phase) {
            $project = Project::factory()->managedBy($manager)->create(['current_phase' => $phase->value]);
            $this->actingAs($manager)->post(route('projects.execution.team-members.store', $project), $data)
                ->assertSessionHasNoErrors();
        }

        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::Inicio->value]);
        $this->actingAs($manager)->post(route('projects.execution.team-members.store', $project), $data)
            ->assertSessionHasErrors('phase');
    }

    public function test_las_lecciones_de_seguimiento_no_se_registran_en_inicio(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::Inicio->value]);

        $this->actingAs($manager)->post(route('projects.lessons.store', $project), [
            'situation' => 'x', 'what_worked_or_not' => 'x', 'recommendation' => 'x', 'domain' => 'equipo',
        ])->assertSessionHasErrors('phase');

        $this->assertSame(0, LessonLearned::count());
        $project->refresh();
        $this->assertFalse((bool) collect($project->deliverablesFor(Phase::SeguimientoControl))->keyBy('key')['lecciones_en_curso']['completed']);
    }

    public function test_los_registros_de_seguimiento_se_aceptan_desde_ejecucion(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['current_phase' => Phase::Ejecucion->value]);

        $this->actingAs($manager)->post(route('projects.lessons.store', $project), [
            'situation' => 'x', 'what_worked_or_not' => 'x', 'recommendation' => 'x', 'domain' => 'equipo',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, LessonLearned::count());
    }

    public function test_un_gerente_ajeno_sigue_recibiendo_403_aunque_la_fase_no_coincida(): void
    {
        $project = Project::factory()->managedBy($this->gerente())->create(['current_phase' => Phase::Inicio->value]);

        $this->actingAs($this->gerente())->post(route('projects.planning.wbs.store', $project), [
            'code' => '1', 'name' => 'x', 'deliverable_description' => 'x',
        ])->assertForbidden();
    }
}
