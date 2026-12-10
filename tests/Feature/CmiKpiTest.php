<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\AuditLog;
use App\Models\Baseline;
use App\Models\ChangeRequest;
use App\Models\ClientDeliverable;
use App\Models\EvmSnapshot;
use App\Models\Incident;
use App\Models\KpiDefinition;
use App\Models\KpiSnapshot;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\Risk;
use App\Models\SponsorSurvey;
use App\Models\Task;
use App\Models\TaskProgressLog;
use App\Models\TeamChange;
use App\Models\TeamMember;
use App\Models\Training;
use App\Services\CmiExportService;
use App\Services\EvmService;
use App\Services\KpiService;
use App\Services\ScorecardService;
use LogicException;
use Tests\TestCase;

class CmiKpiTest extends TestCase
{
    public function test_superadmin_configura_indicador_y_el_cambio_queda_auditado(): void
    {
        $admin = $this->superadmin();
        $this->actingAs($admin)->post(route('cmi.indicators.store'), [
            'code' => 'cpi', 'name' => 'CPI', 'perspective' => 'financiera',
            'formula' => 'EvmService.cpi', 'sense' => 'mas_es_mejor', 'goal' => 1,
            'thresholds' => ['green' => 1, 'yellow' => 0.85, 'red' => 0],
        ])->assertRedirect();

        $definition = KpiDefinition::where('code', 'cpi')->firstOrFail();
        $this->assertSame('financiera', $definition->perspective);
        $this->assertSame('EvmService.cpi', $definition->formula);
        $this->assertSame(1.0, $definition->goal);
        $this->assertSame(['green' => 1, 'yellow' => 0.85, 'red' => 0], $definition->thresholds);
        $this->assertSame('mas_es_mejor', $definition->sense);
        $this->assertSame('cmi.indicador.creado', AuditLog::where('entity_id', (string) $definition->getKey())->value('action'));

        $this->actingAs($this->gerente())->post(route('cmi.indicators.store'), [
            'code' => 'spi', 'name' => 'SPI', 'perspective' => 'procesos_internos',
            'formula' => 'EvmService.spi', 'sense' => 'mas_es_mejor',
        ])->assertForbidden();
    }

    public function test_registro_de_capacitacion_y_baja_requiere_miembro_del_proyecto(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create();
        $member = TeamMember::create(['project_id' => (string) $project->getKey(), 'name' => 'Ana', 'role' => 'QA', 'hourly_rate' => 10]);

        $this->actingAs($manager)->post('/proyectos/'.$project->getKey().'/cmi/capacitaciones', [
            'team_member_id' => (string) $member->getKey(), 'description' => 'Taller de seguridad', 'hours' => 3.5,
        ])->assertRedirect();
        $this->assertSame(3.5, (float) Training::where('project_id', (string) $project->getKey())->value('hours'));

        $this->actingAs($manager)->post('/proyectos/'.$project->getKey().'/cmi/bajas-equipo', [
            'team_member_id' => (string) $member->getKey(), 'effective_at' => '2026-12-07', 'reason' => 'Fin de asignación',
        ])->assertRedirect();
        $this->assertDatabaseHas('team_changes', ['project_id' => (string) $project->getKey(), 'team_member_id' => (string) $member->getKey(), 'change_type' => 'baja']);

        $this->actingAs($manager)->post('/proyectos/'.$project->getKey().'/cmi/bajas-equipo', [
            'team_member_id' => (string) $member->getKey(), 'effective_at' => '2026-12-07',
        ])->assertSessionHasErrors('team_member_id');

        $otherProject = Project::factory()->managedBy($this->gerente())->create();
        $otherMember = TeamMember::create(['project_id' => (string) $otherProject->getKey(), 'name' => 'Luis', 'role' => 'QA', 'hourly_rate' => 10]);
        $this->actingAs($manager)->post('/proyectos/'.$project->getKey().'/cmi/capacitaciones', [
            'team_member_id' => (string) $otherMember->getKey(), 'description' => 'Taller', 'hours' => 2,
        ])->assertSessionHasErrors('team_member_id');
    }

    public function test_encuesta_exige_hito_del_proyecto_y_calificacion_de_uno_a_cinco(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create();
        $milestone = Activity::create([
            'project_id' => (string) $project->getKey(), 'name' => 'Hito 1', 'responsible' => 'Ana',
            'start_date' => '2026-12-01', 'end_date' => '2026-12-07', 'is_milestone' => true,
        ]);

        $this->actingAs($manager)->post('/proyectos/'.$project->getKey().'/cmi/encuestas-sponsor', [
            'activity_id' => (string) $milestone->getKey(), 'sponsor_name' => 'Sponsor', 'rating' => 5,
        ])->assertRedirect();
        $this->assertDatabaseHas('sponsor_surveys', ['project_id' => (string) $project->getKey(), 'activity_id' => (string) $milestone->getKey(), 'rating' => 5]);
        KpiDefinition::create(['code' => 'satisfaccion_sponsor', 'name' => 'Satisfacción sponsor', 'perspective' => 'clientes_interesados', 'formula' => 'Encuesta 1-5', 'sense' => 'mas_es_mejor', 'goal' => 4, 'thresholds' => ['green' => 5, 'yellow' => 3, 'red' => 1]]);
        $sponsorSignal = app(ScorecardService::class)->projectKpis($project)['cmi_signals']['clientes_interesados']['encuestas_sponsor'][0];
        $this->assertSame('verde', $sponsorSignal['status']);
        $this->actingAs($manager)->get('/proyectos/'.$project->getKey().'/cmi-completo')->assertOk()
            ->assertSee('Verde')->assertSee('Semáforo no disponible')->assertSee('Meta satisfacción sponsor: 4/5');

        $this->actingAs($manager)->post('/proyectos/'.$project->getKey().'/cmi/encuestas-sponsor', [
            'activity_id' => (string) $milestone->getKey(), 'sponsor_name' => 'Sponsor', 'rating' => 6,
        ])->assertSessionHasErrors('rating');
    }

    public function test_snapshots_se_aislan_por_proyecto_y_no_se_pueden_editar_ni_eliminar(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create();
        $other = Project::factory()->managedBy($this->gerente())->create();
        $service = app(KpiService::class);
        $snapshot = $service->snapshot($project, ['financiera' => ['cpi' => 1.1]]);

        $this->assertCount(1, $service->history($project));
        $this->assertCount(0, $service->history($other));
        $this->assertSame(['financiera' => ['cpi' => 1.1]], $snapshot->indicators);
        $this->assertSame('manual', $snapshot->source);
        $this->assertNotNull($snapshot->captured_at);
        $this->expectException(LogicException::class);
        $snapshot->delete();
    }

    public function test_historial_cmi_admite_rango_de_fechas_y_conserva_aislamiento(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create();
        $otherProject = Project::factory()->managedBy($this->gerente())->create();
        $projectId = (string) $project->getKey();

        foreach (['2026-12-01 10:00:00', '2026-12-07 15:30:00', '2026-12-08 09:00:00'] as $capturedAt) {
            KpiSnapshot::create([
                'project_id' => $projectId,
                'captured_at' => $capturedAt,
                'source' => 'manual',
                'indicators' => ['financiera' => ['cpi' => 1.0]],
            ]);
        }
        KpiSnapshot::create([
            'project_id' => (string) $otherProject->getKey(),
            'captured_at' => '2026-12-07 12:00:00',
            'source' => 'manual',
            'indicators' => ['financiera' => ['cpi' => 9.0]],
        ]);

        $this->actingAs($manager)
            ->get(route('projects.cmi.full', [$project, 'from' => '2026-12-07', 'to' => '2026-12-07']))
            ->assertOk()
            ->assertSee('07/12/2026 15:30')
            ->assertDontSee('01/12/2026 10:00')
            ->assertDontSee('08/12/2026 09:00')
            ->assertDontSee('9.0');

        $this->actingAs($manager)
            ->get(route('projects.cmi.full', [$project, 'from' => '2026-12-08', 'to' => '2026-12-07']))
            ->assertSessionHasErrors('to');
    }

    public function test_vista_cmi_extendida_respeta_aislamiento_y_muestra_registros(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create();
        TeamMember::create(['project_id' => (string) $project->getKey(), 'name' => 'Miembro visible', 'role' => 'QA', 'hourly_rate' => 10]);
        app(KpiService::class)->snapshot($project, ['financiera' => ['cpi' => 10]]);
        app(KpiService::class)->snapshot($project, ['financiera' => ['cpi' => 11]]);
        $milestone = Activity::create([
            'project_id' => (string) $project->getKey(), 'name' => 'Hito visible', 'responsible' => 'Ana',
            'start_date' => '2026-12-01', 'end_date' => '2026-12-07', 'is_milestone' => true,
        ]);
        SponsorSurvey::create([
            'project_id' => (string) $project->getKey(), 'activity_id' => (string) $milestone->getKey(),
            'sponsor_name' => 'Sponsor visible', 'rating' => 4, 'recorded_at' => now(),
        ]);
        app(KpiService::class)->snapshot($project, ['clientes_interesados' => ['encuestas_sponsor' => [['milestone' => 'Hito visible', 'rating' => 4]]]]);
        EvmSnapshot::create([
            'project_id' => (string) $project->getKey(), 'baseline_id' => 'view-baseline', 'baseline_version' => 1,
            'cutoff_date' => '2026-12-07', 'indicators' => app(EvmService::class)->calculate(100, 100, 100, 100),
            'inputs' => ['pv' => 100, 'ev' => 100, 'ac' => 100],
        ]);
        ChangeRequest::create(['project_id' => (string) $project->getKey(), 'description' => 'Cambio aprobado', 'type' => 'costo', 'status' => 'aprobada']);
        ChangeRequest::create(['project_id' => (string) $project->getKey(), 'description' => 'Cambio rechazado', 'type' => 'costo', 'status' => 'rechazada']);
        LessonLearned::create(['project_id' => (string) $project->getKey(), 'situation' => 'Prueba', 'what_worked_or_not' => 'Funcionó', 'recommendation' => 'Repetir', 'domain' => 'equipo']);
        ClientDeliverable::create([
            'project_id' => (string) $project->getKey(), 'name' => 'Entregable presentado', 'status' => 'aceptado',
            'presented_at' => '2026-12-05',
        ]);

        $this->actingAs($manager)->get('/proyectos/'.$project->getKey().'/cmi-completo')
            ->assertOk()
            ->assertSee('Indicadores disponibles del CMI')
            ->assertSee('Registrar capacitación')
            ->assertSee('Instantáneas disponibles')
            ->assertSee('Tendencia:')
            ->assertSee('10')
            ->assertSee('11')
            ->assertSee('Hito visible: 4/5')
            ->assertSee('rating')
            ->assertSee('CPI')
            ->assertSee('Verde')
            ->assertSee('Cambios aprobados')
            ->assertSee('Cambios rechazados')
            ->assertSee('Lecciones registradas')
            ->assertSee('Entregables aceptados (%)')
            ->assertSee('Miembro visible');

        $this->actingAs($this->gerente())->get('/proyectos/'.$project->getKey().'/cmi-completo')->assertForbidden();
    }

    public function test_senales_reutilizan_fuentes_verificables_de_006_007_y_008(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create();
        $values = app(EvmService::class)->calculate(1000, 300, 250, 500);
        EvmSnapshot::create([
            'project_id' => (string) $project->getKey(),
            'baseline_id' => 'baseline-1',
            'baseline_version' => 1,
            'cutoff_date' => '2026-12-07',
            'indicators' => $values,
            'inputs' => ['pv' => 300.0, 'ev' => 250.0, 'ac' => 500.0],
        ]);

        ClientDeliverable::create(['project_id' => (string) $project->getKey(), 'name' => 'D1', 'status' => 'aceptado', 'presented_at' => '2026-12-01']);
        ClientDeliverable::create(['project_id' => (string) $project->getKey(), 'name' => 'D2', 'status' => 'en_trabajo', 'presented_at' => '2026-12-02']);
        ClientDeliverable::create(['project_id' => (string) $project->getKey(), 'name' => 'D3', 'status' => 'en_trabajo']);
        Incident::create(['project_id' => (string) $project->getKey(), 'title' => 'Cliente', 'description' => 'Abierto', 'reported_by_client' => true, 'status' => 'abierto']);
        Incident::create(['project_id' => (string) $project->getKey(), 'title' => 'Interno', 'description' => 'No cliente', 'reported_by_client' => false, 'status' => 'abierto']);
        Risk::create(['project_id' => (string) $project->getKey(), 'description' => 'Riesgo alto', 'probability' => 5, 'impact' => 5, 'severity' => 25, 'severity_level' => 'alta', 'status' => 'abierto']);
        Risk::create(['project_id' => (string) $project->getKey(), 'description' => 'Cerrado', 'probability' => 5, 'impact' => 5, 'severity' => 25, 'severity_level' => 'alta', 'status' => 'cerrado']);
        ChangeRequest::create(['project_id' => (string) $project->getKey(), 'description' => 'Aprobada', 'type' => 'costo', 'status' => 'aprobada']);
        ChangeRequest::create(['project_id' => (string) $project->getKey(), 'description' => 'Rechazada', 'type' => 'costo', 'status' => 'rechazada']);
        LessonLearned::create(['project_id' => (string) $project->getKey(), 'situation' => 'S', 'what_worked_or_not' => 'W', 'recommendation' => 'R', 'domain' => 'equipo']);
        $member = TeamMember::create(['project_id' => (string) $project->getKey(), 'name' => 'Ana', 'role' => 'QA', 'hourly_rate' => 10]);
        Training::create(['project_id' => (string) $project->getKey(), 'team_member_id' => (string) $member->getKey(), 'description' => 'Curso', 'hours' => 4]);
        TeamChange::create(['project_id' => (string) $project->getKey(), 'team_member_id' => (string) $member->getKey(), 'change_type' => 'baja', 'effective_at' => '2026-12-07']);

        $signals = app(ScorecardService::class)->projectKpis($project)['cmi_signals'];
        $this->assertEquals($values['cpi'], $signals['financiera']['cpi']);
        $this->assertSame($values['cpi_status'], $signals['financiera']['cpi_status']);
        $this->assertEquals($values['spi'], $signals['procesos_internos']['spi']);
        $this->assertSame($values['spi_status'], $signals['procesos_internos']['spi_status']);
        $this->assertEquals($values['eac'], $signals['financiera']['eac']);
        $this->assertEquals($values['bac'], $signals['financiera']['bac']);
        $this->assertEquals($values['vac'], $signals['financiera']['vac']);
        $this->assertEqualsWithDelta(2 / 3, $signals['financiera']['desviacion_ac_pv'], 0.000001);
        $this->assertSame(1, $signals['clientes_interesados']['entregables_aceptados']);
        $this->assertSame(2, $signals['clientes_interesados']['entregables_presentados']);
        $this->assertEquals(50.0, $signals['clientes_interesados']['porcentaje_entregables_aceptados']);
        $this->assertSame(3, $signals['clientes_interesados']['entregables_total']);
        $this->assertSame(1, $signals['clientes_interesados']['incidentes_abiertos_cliente']);
        $this->assertSame(1, $signals['procesos_internos']['riesgos_altos_abiertos']);
        $this->assertSame(1, $signals['procesos_internos']['cambios_aprobados']);
        $this->assertSame(1, $signals['procesos_internos']['cambios_rechazados']);
        $this->assertSame(1, $signals['aprendizaje_crecimiento']['lecciones_registradas']);
        $this->assertSame(4.0, $signals['aprendizaje_crecimiento']['horas_capacitacion']);
        $this->assertSame(1, $signals['aprendizaje_crecimiento']['bajas_registradas']);

        $zeroPvProject = Project::factory()->managedBy($this->gerente())->create();
        EvmSnapshot::create([
            'project_id' => (string) $zeroPvProject->getKey(),
            'baseline_id' => 'baseline-zero-pv',
            'baseline_version' => 1,
            'cutoff_date' => '2026-12-07',
            'indicators' => app(EvmService::class)->calculate(100, 0, 0, 5),
            'inputs' => ['pv' => 0.0, 'ev' => 0.0, 'ac' => 5.0],
        ]);
        $zeroPvSignals = app(ScorecardService::class)->projectKpis($zeroPvProject)['cmi_signals'];
        $this->assertNull($zeroPvSignals['financiera']['desviacion_ac_pv']);
        $this->assertNull($zeroPvSignals['procesos_internos']['spi']);
        $this->assertNull($zeroPvSignals['procesos_internos']['porcentaje_hitos_a_tiempo']);
        $this->assertNull($zeroPvSignals['clientes_interesados']['porcentaje_entregables_aceptados']);
        Activity::create(['project_id' => (string) $zeroPvProject->getKey(), 'name' => 'Hito futuro', 'responsible' => 'Ana', 'start_date' => '2026-12-11', 'end_date' => '2026-12-15', 'is_milestone' => true]);
        $futureOnly = app(ScorecardService::class)->projectKpis($zeroPvProject)['cmi_signals']['procesos_internos'];
        $this->assertNull($futureOnly['porcentaje_hitos_a_tiempo']);
        $this->assertSame(0, $futureOnly['hitos_evaluables_a_fecha_corte']);
    }

    public function test_hitos_muestran_estado_y_solo_reconocen_cierre_con_evidencia_real(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create();
        $milestones = [];
        foreach (['No iniciado', 'En curso', 'Completado', 'En límite', 'Cierre tarde', 'Cierre sin fecha', 'Cierre posterior', 'Futuro'] as $name) {
            $milestones[$name] = Activity::create([
                'project_id' => (string) $project->getKey(), 'name' => $name, 'responsible' => 'Ana',
                'start_date' => '2026-12-01',
                'end_date' => match ($name) {
                    'Futuro' => '2026-12-11',
                    'Cierre tarde' => '2026-12-09',
                    default => '2026-12-10',
                },
                'is_milestone' => true,
            ]);
        }

        Task::create(['project_id' => (string) $project->getKey(), 'activity_id' => (string) $milestones['En curso']->getKey(), 'title' => 'Progreso', 'status' => 'en_curso', 'percent_complete' => 40, 'actual_start_date' => '2026-12-02']);
        $completedTask = Task::create(['project_id' => (string) $project->getKey(), 'activity_id' => (string) $milestones['Completado']->getKey(), 'title' => 'Cierre válido', 'status' => 'hecho', 'percent_complete' => 100, 'actual_start_date' => '2026-12-02', 'actual_end_date' => '2026-12-09']);
        TaskProgressLog::create(['project_id' => (string) $project->getKey(), 'task_id' => (string) $completedTask->getKey(), 'date' => '2026-12-09', 'percent_complete' => 100, 'recorded_by' => 'Tester']);
        $onBoundaryTask = Task::create(['project_id' => (string) $project->getKey(), 'activity_id' => (string) $milestones['En límite']->getKey(), 'title' => 'Cierre en fecha límite', 'status' => 'hecho', 'percent_complete' => 100, 'actual_end_date' => '2026-12-10']);
        TaskProgressLog::create(['project_id' => (string) $project->getKey(), 'task_id' => (string) $onBoundaryTask->getKey(), 'date' => '2026-12-10', 'percent_complete' => 100, 'recorded_by' => 'Tester']);
        $lateTask = Task::create(['project_id' => (string) $project->getKey(), 'activity_id' => (string) $milestones['Cierre tarde']->getKey(), 'title' => 'Cierre tarde', 'status' => 'hecho', 'percent_complete' => 100, 'actual_end_date' => '2026-12-10']);
        TaskProgressLog::create(['project_id' => (string) $project->getKey(), 'task_id' => (string) $lateTask->getKey(), 'date' => '2026-12-10', 'percent_complete' => 100, 'recorded_by' => 'Tester']);
        Task::create(['project_id' => (string) $project->getKey(), 'activity_id' => (string) $milestones['Cierre sin fecha']->getKey(), 'title' => 'Sin fecha real', 'status' => 'hecho', 'percent_complete' => 100]);
        Task::create(['project_id' => (string) $project->getKey(), 'activity_id' => (string) $milestones['Cierre posterior']->getKey(), 'title' => 'Cierre posterior al corte', 'status' => 'hecho', 'percent_complete' => 100, 'actual_end_date' => '2026-12-11']);
        $baseline = Baseline::create([
            'project_id' => (string) $project->getKey(), 'version' => 1, 'approved_at' => '2026-12-01T00:00:00Z',
            'approved_by' => 'Tester', 'reason' => 'Test', 'bac' => 1000,
            'activities' => collect($milestones)->map(fn (Activity $activity): array => [
                'id' => (string) $activity->getKey(), 'name' => $activity->name, 'start' => $activity->start_date,
                'end' => $activity->end_date, 'planned_cost' => 0, 'milestone' => true,
            ])->values()->all(),
        ]);
        $milestones['En límite']->end_date = '2026-12-08';
        $milestones['En límite']->save();
        EvmSnapshot::create([
            'project_id' => (string) $project->getKey(), 'baseline_id' => (string) $baseline->getKey(), 'baseline_version' => 1,
            'cutoff_date' => '2026-12-10', 'indicators' => app(EvmService::class)->calculate(100, 100, 100, 100),
            'inputs' => ['pv' => 100, 'ev' => 100, 'ac' => 100],
        ]);

        $signals = app(ScorecardService::class)->projectKpis($project)['cmi_signals']['procesos_internos'];
        $states = collect($signals['hitos'])->keyBy('name')->map(fn (array $milestone) => $milestone['state']);

        $this->assertSame('no_iniciado', $states['No iniciado']);
        $this->assertSame('en_curso', $states['En curso']);
        $this->assertSame('completado_con_evidencia', $states['Completado']);
        $this->assertSame('completado_con_evidencia', $states['En límite']);
        $this->assertSame('completado_con_evidencia', $states['Cierre tarde']);
        $this->assertSame('cierre_sin_fecha_real', $states['Cierre sin fecha']);
        $this->assertSame('cierre_posterior_al_corte', $states['Cierre posterior']);
        $this->assertSame(2, $signals['hitos_no_iniciados']);
        $this->assertSame(3, $signals['hitos_en_curso']);
        $this->assertSame(3, $signals['hitos_completados_con_evidencia']);
        $this->assertSame('2026-12-10', $signals['fecha_corte_hitos']);
        $this->assertSame(7, $signals['hitos_evaluables_a_fecha_corte']);
        $this->assertSame(2, $signals['hitos_a_tiempo']);
        $this->assertEqualsWithDelta(200 / 7, $signals['porcentaje_hitos_a_tiempo'], 0.0001);
        $this->assertTrue($signals['porcentaje_hitos_a_tiempo_disponible']);

        $this->actingAs($manager)->get('/proyectos/'.$project->getKey().'/cmi-completo')
            ->assertOk()->assertSee('No iniciado')->assertSee('Completado con evidencia')
            ->assertSee('Cierre posterior al corte')->assertSee('Cierre sin fecha real')->assertSee('Hitos cumplidos a tiempo (%)')->assertSee('28.57')->assertDontSee('28.571');
    }

    public function test_umbrales_configurables_respetan_sentido_y_recalculan_semaforos(): void
    {
        $admin = $this->superadmin();
        $project = Project::factory()->managedBy($this->gerente())->create();
        $indicators = app(EvmService::class)->calculate(1000, 100, 95, 100);
        EvmSnapshot::create([
            'project_id' => (string) $project->getKey(), 'baseline_id' => 'thresholds', 'baseline_version' => 1,
            'cutoff_date' => '2026-12-10', 'indicators' => $indicators,
            'inputs' => ['pv' => 100, 'ev' => 95, 'ac' => 100],
        ]);
        Incident::create(['project_id' => (string) $project->getKey(), 'title' => 'Uno', 'description' => 'Cliente', 'reported_by_client' => true, 'status' => 'abierto']);
        Incident::create(['project_id' => (string) $project->getKey(), 'title' => 'Dos', 'description' => 'Cliente', 'reported_by_client' => true, 'status' => 'abierto']);
        Incident::create(['project_id' => (string) $project->getKey(), 'title' => 'Tres', 'description' => 'Cliente', 'reported_by_client' => true, 'status' => 'abierto']);
        $cpi = KpiDefinition::create(['code' => 'cpi', 'name' => 'CPI', 'perspective' => 'financiera', 'formula' => 'EVM CPI', 'sense' => 'mas_es_mejor', 'thresholds' => ['green' => 0.96, 'yellow' => 0.90, 'red' => 0.80]]);
        KpiDefinition::create(['code' => 'incidentes_abiertos_cliente', 'name' => 'Incidentes', 'perspective' => 'clientes_interesados', 'formula' => 'Conteo', 'sense' => 'menos_es_mejor', 'thresholds' => ['green' => 0, 'yellow' => 3, 'red' => 5]]);
        KpiDefinition::create(['code' => 'riesgos_altos_abiertos', 'name' => 'Riesgos altos', 'perspective' => 'procesos_internos', 'formula' => 'Conteo', 'sense' => 'menos_es_mejor', 'thresholds' => ['green' => 0, 'yellow' => 2, 'red' => 5]]);
        KpiDefinition::create(['code' => 'horas_capacitacion', 'name' => 'Capacitación', 'perspective' => 'aprendizaje_crecimiento', 'formula' => 'Suma horas', 'sense' => 'mas_es_mejor', 'thresholds' => ['green' => 20, 'yellow' => 10, 'red' => 0]]);

        $signals = app(ScorecardService::class)->projectKpis($project)['cmi_signals'];
        $this->assertSame('amarillo', $signals['financiera']['cpi_status']);
        $this->assertSame('amarillo', $signals['clientes_interesados']['incidentes_abiertos_cliente_status']);
        Incident::create(['project_id' => (string) $project->getKey(), 'title' => 'Cuatro', 'description' => 'Cliente', 'reported_by_client' => true, 'status' => 'abierto']);
        Incident::create(['project_id' => (string) $project->getKey(), 'title' => 'Cinco', 'description' => 'Cliente', 'reported_by_client' => true, 'status' => 'abierto']);
        $redSignals = app(ScorecardService::class)->projectKpis($project)['cmi_signals'];
        $this->assertSame('rojo', $redSignals['clientes_interesados']['incidentes_abiertos_cliente_status']);

        app(KpiService::class)->saveDefinition([
            'thresholds' => ['green' => 0.94, 'yellow' => 0.90, 'red' => 0.80],
        ], $admin, $cpi);
        $updated = app(ScorecardService::class)->projectKpis($project)['cmi_signals'];
        $this->assertSame('verde', $updated['financiera']['cpi_status']);

        $invalid = KpiDefinition::create(['code' => 'cambios_aprobados', 'name' => 'Cambios', 'perspective' => 'procesos_internos', 'formula' => 'Conteo', 'sense' => 'mas_es_mejor', 'thresholds' => ['green' => 1, 'yellow' => 2, 'red' => 0]]);
        $invalidSignals = app(ScorecardService::class)->projectKpis($project)['cmi_signals'];
        $this->assertArrayNotHasKey('cambios_aprobados_status', $invalidSignals['procesos_internos']);
        $this->assertNotNull($invalid);

        $zeroIncidentProject = Project::factory()->managedBy($this->gerente())->create();
        $zeroIncidentSignals = app(ScorecardService::class)->projectKpis($zeroIncidentProject)['cmi_signals'];
        $this->assertSame('verde', $zeroIncidentSignals['clientes_interesados']['incidentes_abiertos_cliente_status']);
    }

    public function test_rotacion_se_muestra_no_disponible_y_portafolio_expone_cobertura(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create();
        $signals = app(ScorecardService::class)->projectKpis($project)['cmi_signals'];

        $this->assertNull($signals['aprendizaje_crecimiento']['rotacion_porcentaje']);
        $this->assertFalse($signals['aprendizaje_crecimiento']['rotacion_disponible']);
        $this->assertStringContainsString('fecha de alta', $signals['aprendizaje_crecimiento']['rotacion_motivo_no_disponible']);
        $this->actingAs($manager)->get('/proyectos/'.$project->getKey().'/cmi-completo')
            ->assertOk()->assertSee('Rotación del equipo (%)')->assertSee('Faltan fecha de alta de cada miembro');

        $portfolio = app(ScorecardService::class)->portfolioKpis($manager);
        $item = collect($portfolio['cmi_projects'])->first();
        $this->assertSame(2, $item['availability']['aprendizaje_crecimiento']['available']);
        $this->actingAs($manager)->get('/')->assertOk()->assertSee('Disponibilidad por perspectiva')->assertSee('2/3 indicadores disponibles');
    }

    public function test_ranking_promedia_cuatro_perspectivas_y_resuelve_empates_por_nombre(): void
    {
        $admin = $this->superadmin();
        $alpha = Project::factory()->managedBy($this->gerente())->create(['name' => 'Alpha portfolio']);
        $beta = Project::factory()->managedBy($this->gerente())->create(['name' => 'Beta portfolio']);
        $ineligible = Project::factory()->managedBy($this->gerente())->create(['name' => 'Sin financiera']);
        foreach ([$alpha, $beta] as $project) {
            $evm = app(EvmService::class)->calculate(1000, 100, 100, 100);
            EvmSnapshot::create([
                'project_id' => (string) $project->getKey(), 'baseline_id' => 'rank-'.$project->getKey(), 'baseline_version' => 1,
                'cutoff_date' => '2026-12-10', 'indicators' => $evm,
                'inputs' => ['pv' => 100, 'ev' => 100, 'ac' => 100],
            ]);
            ClientDeliverable::create(['project_id' => (string) $project->getKey(), 'name' => 'Entrega', 'status' => 'aceptado', 'presented_at' => '2026-12-01']);
            LessonLearned::create(['project_id' => (string) $project->getKey(), 'situation' => 'S', 'what_worked_or_not' => 'W', 'recommendation' => 'R', 'domain' => 'equipo']);
        }
        KpiDefinition::create(['code' => 'porcentaje_entregables_aceptados', 'name' => 'Aceptación', 'perspective' => 'clientes_interesados', 'formula' => 'Aceptados/presentados', 'sense' => 'mas_es_mejor', 'thresholds' => ['green' => 100, 'yellow' => 50, 'red' => 0]]);
        KpiDefinition::create(['code' => 'lecciones_registradas', 'name' => 'Lecciones', 'perspective' => 'aprendizaje_crecimiento', 'formula' => 'Conteo', 'sense' => 'mas_es_mejor', 'thresholds' => ['green' => 2, 'yellow' => 1, 'red' => 0]]);

        $portfolio = app(ScorecardService::class)->portfolioKpis($admin);
        $this->assertCount(2, $portfolio['cmi_ranked_projects']);
        $this->assertSame(['Alpha portfolio', 'Beta portfolio'], array_map(fn (array $item): string => $item['project']->name, $portfolio['cmi_ranked_projects']));
        $this->assertSame([1, 2], array_column($portfolio['cmi_ranked_projects'], 'rank'));
        $this->assertEquals(87.5, $portfolio['cmi_ranked_projects'][0]['score']);
        $this->assertSame(['applicable' => 1, 'total' => 5], $portfolio['cmi_ranked_projects'][0]['score_coverage']['financiera']);
        $this->assertNotContains((string) $ineligible->getKey(), array_map(fn (array $item): string => (string) $item['project']->getKey(), $portfolio['cmi_ranked_projects']));
        $exportRows = app(CmiExportService::class)->portfolioRows($admin)['rows'];
        $rankingRow = collect($exportRows)->first(fn (array $row): bool => $row[0] === 'Ranking de salud CMI');
        $this->assertNotNull($rankingRow);
        $this->assertStringContainsString('Alpha portfolio', $rankingRow[1]);
        $this->assertSame('87.50', $rankingRow[2]);
        $this->assertStringContainsString('financiera', $rankingRow[3]);
        $this->actingAs($admin)->get('/')->assertOk()->assertSee('Ranking de salud CMI')->assertSee('Alpha portfolio')->assertSee('87.50/100');
    }

    public function test_captura_semanal_es_idempotente_por_proyecto_y_semana(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 7)->setTime(12, 0));
        $first = Project::factory()->managedBy($this->gerente())->create();
        $second = Project::factory()->managedBy($this->gerente())->create();
        $service = app(KpiService::class);

        $this->assertSame(2, $service->captureWeeklySnapshots());
        $service->captureWeeklySnapshots();
        $this->assertSame(2, KpiSnapshot::where('source', 'weekly')->count());
        $this->assertCount(1, $service->history($first));
        $this->assertCount(1, $service->history($second));

        $this->travel(1)->week();
        $this->assertSame(2, $service->captureWeeklySnapshots());
        $this->assertSame(4, KpiSnapshot::where('source', 'weekly')->count());
    }

    public function test_consolidado_de_portafolio_usa_solo_proyectos_visibles(): void
    {
        $manager = $this->gerente();
        $visible = Project::factory()->managedBy($manager)->create(['name' => 'Proyecto visible']);
        Project::factory()->managedBy($manager)->create(['name' => 'Proyecto sin snapshot']);
        Project::factory()->managedBy($this->gerente())->create(['name' => 'Proyecto privado']);
        $indicators = app(EvmService::class)->calculate(1000, 300, 250, 500);
        EvmSnapshot::create([
            'project_id' => (string) $visible->getKey(), 'baseline_id' => 'portfolio-baseline', 'baseline_version' => 1,
            'cutoff_date' => '2026-12-07', 'indicators' => $indicators,
            'inputs' => ['pv' => 300, 'ev' => 250, 'ac' => 500],
        ]);

        $portfolio = app(ScorecardService::class)->portfolioKpis($manager);
        $this->assertCount(2, $portfolio['cmi_projects']);
        $visibleItem = collect($portfolio['cmi_projects'])->first(fn (array $item): bool => (string) $item['project']->getKey() === (string) $visible->getKey());
        $this->assertNotNull($visibleItem);
        $this->assertSame(['financiera', 'clientes_interesados', 'procesos_internos', 'aprendizaje_crecimiento'], array_keys($visibleItem['signals']));
        $this->assertSame(1000.0, $portfolio['cmi_financial_totals']['bac']);
        $this->assertSame(500.0, $portfolio['cmi_financial_totals']['ac']);
        $this->assertSame(1, $portfolio['cmi_financial_totals']['bac_projects']);
        $this->assertSame(1, $portfolio['cmi_financial_totals']['ac_projects']);
        $this->assertSame(2, $portfolio['cmi_financial_totals']['portfolio_projects']);

        $this->actingAs($manager)->get('/')->assertOk()->assertSee('CMI del portafolio · señales disponibles por proyecto')
            ->assertSee('Proyecto visible')->assertDontSee('Proyecto privado');
        $this->assertStringContainsString('BAC total de los informes EVM guardados', $this->get('/')->getContent());
        $this->assertStringContainsString('1/2 proyectos con fuente', $this->get('/')->getContent());
    }
}
