<?php

namespace Tests\Feature;

use App\Enums\Phase;
use App\Models\Activity;
use App\Models\Baseline;
use App\Models\ChangeRequest;
use App\Models\EvmSnapshot;
use App\Models\KpiDefinition;
use App\Models\Project;
use App\Models\SponsorSurvey;
use App\Models\TeamMember;
use App\Models\Training;
use App\Services\ScorecardService;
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

    public function test_spec010_horas_y_calificacion_se_guardan_como_numero_y_suman(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create();
        $member = TeamMember::create(['project_id' => (string) $project->getKey(), 'name' => 'Ana', 'role' => 'QA', 'hourly_rate' => 10]);
        $milestone = Activity::create([
            'project_id' => (string) $project->getKey(), 'name' => 'Hito', 'responsible' => 'Ana',
            'start_date' => '2026-12-01', 'end_date' => '2026-12-07', 'is_milestone' => true,
        ]);

        // Los formularios envían cadenas, como en el navegador.
        foreach (['12', '3.5'] as $hours) {
            $this->actingAs($manager)->post(route('projects.cmi.trainings.store', $project), [
                'team_member_id' => (string) $member->getKey(), 'description' => 'Curso', 'hours' => $hours,
            ])->assertSessionHasNoErrors();
        }
        $this->actingAs($manager)->post(route('projects.cmi.surveys.store', $project), [
            'activity_id' => (string) $milestone->getKey(), 'sponsor_name' => 'Sponsor', 'rating' => '4',
        ])->assertSessionHasNoErrors();

        $this->assertIsFloat(Training::where('project_id', (string) $project->getKey())->first()->getAttributes()['hours']);
        $this->assertIsInt(SponsorSurvey::where('project_id', (string) $project->getKey())->first()->getAttributes()['rating']);

        // Un registro antiguo guardado como cadena también cuenta.
        Training::create(['project_id' => (string) $project->getKey(), 'team_member_id' => (string) $member->getKey(), 'description' => 'Legado', 'hours' => '0.5']);

        $hours = app(ScorecardService::class)->projectKpis($project)['cmi_signals']['aprendizaje_crecimiento']['horas_capacitacion'];
        $this->assertSame(16.0, $hours);
    }

    public function test_spec010_no_admite_baja_con_fecha_futura(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create();
        $member = TeamMember::create(['project_id' => (string) $project->getKey(), 'name' => 'Ana', 'role' => 'QA', 'hourly_rate' => 10]);

        $this->actingAs($manager)->post(route('projects.cmi.departures.store', $project), [
            'team_member_id' => (string) $member->getKey(), 'effective_at' => now()->addYear()->toDateString(),
        ])->assertSessionHasErrors('effective_at');
    }

    public function test_spec010_el_catalogo_solo_admite_indicadores_conocidos_en_su_perspectiva(): void
    {
        $admin = $this->superadmin();
        $base = ['name' => 'X', 'sense' => 'mas_es_mejor', 'formula' => 'f'];

        $this->actingAs($admin)->post(route('cmi.indicators.store'), $base + ['code' => 'cpii', 'perspective' => 'financiera'])
            ->assertSessionHasErrors(['code' => 'Seleccione un indicador del catálogo del CMI.']);
        $this->actingAs($admin)->post(route('cmi.indicators.store'), $base + ['code' => 'spi', 'perspective' => 'aprendizaje_crecimiento'])
            ->assertSessionHasErrors(['perspective' => 'El indicador pertenece a la perspectiva Procesos internos.']);
        $this->assertSame(0, KpiDefinition::count());

        $this->actingAs($admin)->post(route('cmi.indicators.store'), $base + ['code' => 'spi'])->assertSessionHasNoErrors();
        $this->assertSame('procesos_internos', KpiDefinition::where('code', 'spi')->first()->perspective);
    }

    public function test_spec010_umbrales_desordenados_se_rechazan_y_los_validos_se_guardan_como_numero(): void
    {
        $admin = $this->superadmin();
        $data = ['code' => 'lecciones_registradas', 'name' => 'Lecciones', 'sense' => 'mas_es_mejor', 'formula' => 'conteo', 'goal' => '3'];

        $this->actingAs($admin)->post(route('cmi.indicators.store'), $data + ['thresholds' => ['green' => '1', 'yellow' => '5', 'red' => '0']])
            ->assertSessionHasErrors(['thresholds' => 'Con «más es mejor» los umbrales deben cumplir verde > amarillo ≥ rojo.']);

        $this->actingAs($admin)->post(route('cmi.indicators.store'), $data + ['thresholds' => ['green' => '5', 'yellow' => '2', 'red' => '0']])
            ->assertSessionHasNoErrors();
        $definition = KpiDefinition::where('code', 'lecciones_registradas')->first();
        $this->assertEquals(['green' => 5, 'yellow' => 2, 'red' => 0], $definition->thresholds);
        $this->assertSame([], array_filter($definition->thresholds, 'is_string'), 'Los umbrales no deben guardarse como texto.');
        $this->assertSame(3.0, $definition->goal);

        $this->actingAs($admin)->patch(route('cmi.indicators.update', $definition), ['thresholds' => ['green' => '1', 'yellow' => '2', 'red' => '3']])
            ->assertSessionHasErrors('thresholds');
        $this->actingAs($admin)->get(route('cmi.indicators.index'))->assertOk()
            ->assertSee('Aprendizaje y crecimiento')->assertSee('Más es mejor')->assertDontSee('mas_es_mejor ·', false);
    }

    public function test_spec005_el_dashboard_usa_singular_y_textos_en_espanol(): void
    {
        $manager = $this->gerente();
        Project::factory()->managedBy($manager)->create();

        $this->actingAs($manager)->get(route('dashboard'))->assertOk()
            ->assertSee('1 proyecto asignado.')->assertDontSee('1 proyectos asignados');

        $this->actingAs($this->superadmin())->get(route('dashboard'))->assertOk()
            ->assertSee('1 proyecto en el portafolio.')
            ->assertSee(route('cmi.indicators.index'), false)
            ->assertDontSee('snapshots')->assertDontSee('score CMI');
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

    public function test_spec010_umbrales_rechazados_conservan_lo_escrito_solo_en_su_formulario(): void
    {
        $admin = $this->superadmin();
        $base = ['sense' => 'mas_es_mejor', 'formula' => 'conteo', 'thresholds' => ['green' => '2', 'yellow' => '1', 'red' => '0']];
        $this->actingAs($admin)->post(route('cmi.indicators.store'), $base + ['code' => 'lecciones_registradas', 'name' => 'Lecciones'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('cmi.indicators.store'), $base + ['code' => 'cambios_aprobados', 'name' => 'Cambios'])->assertSessionHasNoErrors();
        $lessons = KpiDefinition::where('code', 'lecciones_registradas')->first();

        $this->actingAs($admin)->from(route('cmi.indicators.index'))
            ->patch(route('cmi.indicators.update', $lessons), [
                'definition_id' => (string) $lessons->getKey(),
                'thresholds' => ['green' => '0', 'yellow' => '1', 'red' => '7'],
            ])->assertSessionHasErrors('thresholds');

        $html = $this->actingAs($admin)->get(route('cmi.indicators.index'))->assertOk()
            ->assertSee('verde &gt; amarillo ≥ rojo', false)->assertDontSee('&gt;=', false)->getContent();
        $this->assertSame(1, substr_count($html, 'name="thresholds[red]" value="7"'), 'Solo el formulario editado conserva lo escrito.');
        $this->assertSame(0, KpiDefinition::where('code', 'lecciones_registradas')->first()->thresholds['red']);
    }
}
