<?php

namespace Tests\Feature\SeguimientoControl;

use App\Enums\Phase;
use App\Models\Activity;
use App\Models\AuditLog;
use App\Models\Baseline;
use App\Models\BudgetItem;
use App\Models\ChangeRequest;
use App\Models\EvmSnapshot;
use App\Models\Project;
use App\Models\User;
use App\Services\ChangeRequestService;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class ChangeRequestTest extends TestCase
{
    public function test_manager_creates_and_consults_a_pending_change_request(): void
    {
        $manager = $this->gerente();
        $project = $this->projectFor($manager);
        $this->baselineFor($project);

        $this->actingAs($manager)
            ->post(route('projects.changes.store', $project), $this->validPayload())
            ->assertRedirect(route('projects.changes.index', $project));

        $request = ChangeRequest::where('project_id', (string) $project->getKey())->first();
        $this->assertNotNull($request);
        $this->assertSame(ChangeRequest::STATUS_PENDING, $request->status);
        $this->assertSame('alcance', $request->type);
        $this->assertSame(['Entregable A', 'Entregable B'], $request->affected_deliverables);

        $audit = AuditLog::where('action', 'seguimiento.solicitud_cambio_creada')->first();
        $this->assertNotNull($audit);
        $this->assertSame((string) $manager->getKey(), $audit->user_id);
        $this->assertSame('Requisito validado con el cliente', $audit->new_values['justification']);
        $this->assertSame('add', $audit->new_values['scope_change']['operation']);
        $this->assertSame('add', $request->scope_change['operation']);

        $this->actingAs($manager)
            ->get(route('projects.changes.index', $project))
            ->assertOk()
            ->assertSee('Cambio de alcance')
            ->assertSee('Entregable A');
    }

    public function test_manager_cannot_create_a_request_without_an_approved_baseline(): void
    {
        $manager = $this->gerente();
        $project = $this->projectFor($manager);

        $this->actingAs($manager)
            ->post(route('projects.changes.store', $project), $this->validPayload())
            ->assertRedirect()
            ->assertSessionHasErrors('change_request');

        $this->assertSame(0, ChangeRequest::count());
    }

    public function test_superadmin_approval_is_audited_and_preserves_existing_baseline_and_snapshot(): void
    {
        $manager = $this->gerente();
        $superadmin = $this->superadmin();
        $project = $this->projectFor($manager);
        $baseline = $this->baselineFor($project);
        $snapshot = EvmSnapshot::create([
            'project_id' => (string) $project->getKey(),
            'baseline_id' => (string) $baseline->getKey(),
            'baseline_version' => 1,
            'cutoff_date' => '2026-12-01',
            'indicators' => ['bac' => 100_000.0, 'ev' => 40_000.0],
        ]);
        $request = $this->createRequest($manager, $project, ['type' => 'costo', 'impact_days' => 0]);

        $this->actingAs($superadmin)
            ->post(route('projects.changes.approve', [$project, $request]), ['comment' => 'Aprobada por la PMO'])
            ->assertRedirect(route('projects.changes.index', $project));

        $request->refresh();
        $baseline->refresh();
        $snapshot->refresh();
        $this->assertSame(ChangeRequest::STATUS_APPROVED, $request->status);
        $this->assertSame('Aprobada por la PMO', $request->decision_comment);
        $this->assertSame(2, Baseline::where('project_id', (string) $project->getKey())->count());
        $this->assertSame(1, $baseline->version);
        $this->assertSame(100_000.0, $baseline->bac);
        $this->assertSame(100_000.0, (float) $snapshot->indicators['bac']);

        $newBaseline = Baseline::where('project_id', (string) $project->getKey())->orderByDesc('version')->firstOrFail();
        $this->assertSame(2, $newBaseline->version);
        $this->assertSame(102_500.0, $newBaseline->bac);
        $this->assertSame((string) $newBaseline->getKey(), $request->applied_baseline_id);
        $this->assertSame(2, $request->applied_baseline_version);
        $this->assertSame(102_500.0, (float) array_sum($newBaseline->planned_value_by_month));

        $audit = AuditLog::where('action', 'seguimiento.solicitud_cambio_aprobada')->first();
        $this->assertNotNull($audit);
        $this->assertSame((string) $superadmin->getKey(), $audit->user_id);
        $this->assertSame('Aprobada por la PMO', $audit->new_values['comment']);
        $this->assertSame((string) $request->getKey(), $newBaseline->getAttribute('change_request_id'));

        $project->refresh();
        $controlChanges = collect($project->deliverables)->firstWhere('key', 'control_cambios');
        $this->assertTrue($controlChanges['completed']);
    }

    public function test_superadmin_rejection_records_reason_without_changing_baseline(): void
    {
        $manager = $this->gerente();
        $superadmin = $this->superadmin();
        $project = $this->projectFor($manager);
        $baseline = $this->baselineFor($project);
        $request = $this->createRequest($manager, $project, ['type' => 'costo', 'impact_days' => 0]);

        $this->actingAs($superadmin)
            ->post(route('projects.changes.reject', [$project, $request]), ['reason' => 'Impacto sin sustento'])
            ->assertRedirect(route('projects.changes.index', $project));

        $request->refresh();
        $baseline->refresh();
        $this->assertSame(ChangeRequest::STATUS_REJECTED, $request->status);
        $this->assertSame('Impacto sin sustento', $request->rejection_reason);
        $this->assertSame(1, Baseline::where('project_id', (string) $project->getKey())->count());
        $this->assertSame(1, $baseline->version);
        $this->assertSame(100_000.0, $baseline->bac);

        $audit = AuditLog::where('action', 'seguimiento.solicitud_cambio_rechazada')->first();
        $this->assertNotNull($audit);
        $this->assertSame((string) $superadmin->getKey(), $audit->user_id);
        $this->assertSame('Impacto sin sustento', $audit->new_values['reason']);
        $this->actingAs($superadmin)
            ->post(route('projects.changes.approve', [$project, $request]), ['comment' => 'No debe aplicar'])
            ->assertRedirect()
            ->assertSessionHasErrors('change_request');
        $this->assertSame(1, Baseline::where('project_id', (string) $project->getKey())->count());

        $controlChanges = collect($project->fresh()->deliverables)->firstWhere('key', 'control_cambios');
        $this->assertTrue($controlChanges['completed']);
        $this->assertTrue($controlChanges['auto']);

        $this->actingAs($manager)
            ->patch(route('projects.deliverables.update', [$project, 'control_cambios']), [
                'completed' => false,
                'evidence' => 'Intento de reapertura manual',
            ])
            ->assertSessionHasErrors('deliverable');
    }

    public function test_aprobacion_de_cronograma_desplaza_actividad_y_crea_baseline_inmutable(): void
    {
        $manager = $this->gerente();
        $superadmin = $this->superadmin();
        $project = $this->projectFor($manager);
        $baseline = $this->baselineFor($project);
        $request = $this->createRequest($manager, $project, [
            'type' => 'cronograma',
            'impact_days' => 5,
            'impact_cost' => 0,
            'affected_deliverables' => ['Actividad'],
        ]);

        $this->actingAs($superadmin)
            ->post(route('projects.changes.approve', [$project, $request]), ['comment' => 'Aprobada por la PMO'])
            ->assertRedirect(route('projects.changes.index', $project));

        $newBaseline = Baseline::where('project_id', (string) $project->getKey())->orderByDesc('version')->firstOrFail();
        $this->assertSame('2026-12-15', $newBaseline->activities[0]['end']);
        $this->assertSame('2026-12-10', $baseline->activities[0]['end']);
        $this->assertSame(100_000.0, $newBaseline->bac);
        $this->assertSame(2, Baseline::where('project_id', (string) $project->getKey())->count());
    }

    public function test_no_aprueba_cambio_de_alcance_sin_operacion_definida(): void
    {
        $manager = $this->gerente();
        $superadmin = $this->superadmin();
        $project = $this->projectFor($manager);
        $this->baselineFor($project);
        $this->actingAs($manager)
            ->post(route('projects.changes.store', $project), array_merge($this->validPayload(), ['scope_change' => ['operation' => '', 'kind' => 'wbs']]))
            ->assertRedirect()
            ->assertSessionHasErrors('scope_change.operation');

        $missingItemField = $this->validPayload();
        unset($missingItemField['scope_change']['new_item']['name']);
        $this->actingAs($manager)
            ->post(route('projects.changes.store', $project), $missingItemField)
            ->assertRedirect()
            ->assertSessionHasErrors('scope_change.new_item.name');

        $missingTarget = $this->validPayload();
        $missingTarget['scope_change']['operation'] = 'replace';
        $this->actingAs($manager)
            ->post(route('projects.changes.store', $project), $missingTarget)
            ->assertRedirect()
            ->assertSessionHasErrors('scope_change.target_ref');

        $this->assertSame(0, ChangeRequest::count());
        $this->assertSame(1, Baseline::where('project_id', (string) $project->getKey())->count());
    }

    public function test_no_retira_wbs_referenciado_por_actividad_o_presupuesto(): void
    {
        $manager = $this->gerente();
        $superadmin = $this->superadmin();
        $project = $this->projectFor($manager);
        $this->baselineFor($project);
        Activity::create([
            'project_id' => (string) $project->getKey(),
            'scope_ref_type' => 'wbs',
            'scope_ref_id' => 'wbs-1',
            'name' => 'Actividad vinculada',
            'responsible' => 'Gerente',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-10',
        ]);
        BudgetItem::create([
            'project_id' => (string) $project->getKey(),
            'category' => 'personal',
            'description' => 'Costo del WBS',
            'activity_id' => null,
            'wbs_item_id' => 'wbs-1',
            'month' => '2026-12',
            'amount' => 100,
        ]);
        $request = $this->createRequest($manager, $project, [
            'scope_change' => ['operation' => 'remove', 'kind' => 'wbs', 'target_ref' => 'wbs:wbs-1'],
        ]);

        $this->actingAs($superadmin)
            ->post(route('projects.changes.approve', [$project, $request]), ['comment' => 'Retiro inválido'])
            ->assertRedirect()
            ->assertSessionHasErrors('change_request');

        $this->assertSame(ChangeRequest::STATUS_PENDING, $request->fresh()->status);
        $this->assertSame(1, Baseline::where('project_id', (string) $project->getKey())->count());
    }

    public function test_no_retira_wbs_con_subelementos(): void
    {
        $manager = $this->gerente();
        $superadmin = $this->superadmin();
        $project = $this->projectFor($manager);
        $baseline = $this->baselineFor($project);
        $baseline->forceFill(['wbs_snapshot' => [
            ...$baseline->wbs_snapshot,
            ['id' => 'wbs-1-1', 'code' => '1.1', 'name' => 'Subelemento'],
        ]])->save();
        $request = $this->createRequest($manager, $project, [
            'scope_change' => ['operation' => 'remove', 'kind' => 'wbs', 'target_ref' => 'wbs:wbs-1'],
        ]);

        $this->actingAs($superadmin)
            ->post(route('projects.changes.approve', [$project, $request]), ['comment' => 'Retiro con hijo'])
            ->assertRedirect()
            ->assertSessionHasErrors('change_request');

        $this->assertSame(ChangeRequest::STATUS_PENDING, $request->fresh()->status);
        $this->assertSame(1, Baseline::where('project_id', (string) $project->getKey())->count());
    }

    public function test_no_aplica_objetivo_ambiguo_en_snapshot_de_baseline(): void
    {
        $manager = $this->gerente();
        $superadmin = $this->superadmin();
        $project = $this->projectFor($manager);
        $baseline = $this->baselineFor($project);
        $baseline->forceFill(['wbs_snapshot' => [
            ...$baseline->wbs_snapshot,
            ['id' => 'wbs-1', 'code' => '2', 'name' => 'Duplicado de ID'],
        ]])->save();
        $request = $this->createRequest($manager, $project, [
            'scope_change' => ['operation' => 'remove', 'kind' => 'wbs', 'target_ref' => 'wbs:wbs-1'],
        ]);

        $this->actingAs($superadmin)
            ->post(route('projects.changes.approve', [$project, $request]), ['comment' => 'Objetivo ambiguo'])
            ->assertRedirect()
            ->assertSessionHasErrors('change_request');

        $this->assertSame(ChangeRequest::STATUS_PENDING, $request->fresh()->status);
        $this->assertSame(1, Baseline::where('project_id', (string) $project->getKey())->count());
    }

    public function test_agrega_entregable_wbs_a_n_mas_1_con_referencia_a_solicitud(): void
    {
        $manager = $this->gerente();
        $superadmin = $this->superadmin();
        $project = $this->projectFor($manager);
        $baseline = $this->baselineFor($project);
        $request = $this->createRequest($manager, $project, [
            'scope_change' => [
                'operation' => 'add',
                'kind' => 'wbs',
                'new_item' => ['code' => '2', 'name' => 'Nuevo paquete', 'deliverable_description' => 'Resultado nuevo'],
            ],
        ]);

        $this->actingAs($superadmin)
            ->post(route('projects.changes.approve', [$project, $request]), ['comment' => 'Agregar alcance aprobado'])
            ->assertRedirect(route('projects.changes.index', $project));

        $newBaseline = Baseline::where('project_id', (string) $project->getKey())->orderByDesc('version')->firstOrFail();
        $this->assertSame(2, $newBaseline->version);
        $this->assertCount(2, $newBaseline->wbs_snapshot);
        $added = collect($newBaseline->wbs_snapshot)->firstWhere('code', '2');
        $this->assertSame('Nuevo paquete', $added['name']);
        $this->assertSame((string) $request->getKey(), $added['change_request_id']);
        $this->assertCount(1, $baseline->wbs_snapshot);
        $this->assertSame(1, $baseline->version);
        $this->assertSame(1, AuditLog::where('action', 'seguimiento.baseline_n_mas_1_creada')->count());
    }

    public function test_retira_entregable_wbs_existente_sin_alterar_baseline_anterior(): void
    {
        $manager = $this->gerente();
        $superadmin = $this->superadmin();
        $project = $this->projectFor($manager);
        $baseline = $this->baselineFor($project);
        $request = $this->createRequest($manager, $project, [
            'scope_change' => ['operation' => 'remove', 'kind' => 'wbs', 'target_ref' => 'wbs:wbs-1'],
        ]);

        $this->actingAs($superadmin)
            ->post(route('projects.changes.approve', [$project, $request]), ['comment' => 'Retirar alcance aprobado'])
            ->assertRedirect(route('projects.changes.index', $project));

        $newBaseline = Baseline::where('project_id', (string) $project->getKey())->orderByDesc('version')->firstOrFail();
        $this->assertSame(2, $newBaseline->version);
        $this->assertSame([], $newBaseline->wbs_snapshot);
        $this->assertCount(1, $baseline->wbs_snapshot);
        $this->assertSame('wbs-1', $baseline->wbs_snapshot[0]['id']);
        $this->assertSame('wbs:wbs-1', $newBaseline->getAttribute('scope_change')['target_ref']);
    }

    public function test_sustituye_entregable_backlog_y_no_duplica_codigos(): void
    {
        $manager = $this->gerente();
        $superadmin = $this->superadmin();
        $project = $this->projectFor($manager);
        $baseline = $this->baselineFor($project);
        $request = $this->createRequest($manager, $project, [
            'scope_change' => [
                'operation' => 'replace',
                'kind' => 'backlog',
                'target_ref' => 'backlog:backlog-1',
                'new_item' => ['code' => 'HU-02', 'title' => 'Historia sustituta', 'priority' => 'alta', 'story_points' => 5],
            ],
        ]);

        $this->actingAs($superadmin)
            ->post(route('projects.changes.approve', [$project, $request]), ['comment' => 'Sustitución aprobada'])
            ->assertRedirect(route('projects.changes.index', $project));

        $newBaseline = Baseline::where('project_id', (string) $project->getKey())->orderByDesc('version')->firstOrFail();
        $this->assertCount(1, $newBaseline->backlog_snapshot);
        $this->assertSame('HU-02', $newBaseline->backlog_snapshot[0]['code']);
        $this->assertSame('Historia sustituta', $newBaseline->backlog_snapshot[0]['title']);
        $this->assertSame((string) $request->getKey(), $newBaseline->backlog_snapshot[0]['change_request_id']);
        $this->assertSame('HU-01', $baseline->backlog_snapshot[0]['code']);
    }

    public function test_no_retira_entregable_ausente_ni_agrega_codigo_duplicado(): void
    {
        $manager = $this->gerente();
        $superadmin = $this->superadmin();
        $project = $this->projectFor($manager);
        $this->baselineFor($project);

        $missing = $this->createRequest($manager, $project, [
            'scope_change' => ['operation' => 'remove', 'kind' => 'wbs', 'target_ref' => 'wbs:no-existe'],
        ]);
        $this->actingAs($superadmin)
            ->post(route('projects.changes.approve', [$project, $missing]), ['comment' => 'Retiro inválido'])
            ->assertRedirect()
            ->assertSessionHasErrors('change_request');
        $this->assertSame(ChangeRequest::STATUS_PENDING, $missing->fresh()->status);

        $duplicate = $this->createRequest($manager, $project, [
            'scope_change' => [
                'operation' => 'add',
                'kind' => 'wbs',
                'new_item' => ['code' => '1', 'name' => 'Duplicado', 'deliverable_description' => 'No válido'],
            ],
        ]);
        $this->actingAs($superadmin)
            ->post(route('projects.changes.approve', [$project, $duplicate]), ['comment' => 'Duplicado'])
            ->assertRedirect()
            ->assertSessionHasErrors('change_request');

        $this->assertSame(1, Baseline::where('project_id', (string) $project->getKey())->count());
    }

    public function test_recupera_aplicacion_interrumpida_sin_crear_otra_baseline(): void
    {
        $manager = $this->gerente();
        $superadmin = $this->superadmin();
        $project = $this->projectFor($manager);
        $baseline = $this->baselineFor($project);
        $request = $this->createRequest($manager, $project, ['type' => 'costo', 'impact_days' => 0]);
        $request->forceFill([
            'status' => ChangeRequest::STATUS_APPLYING,
            'decision_comment' => 'Aprobación recuperable',
            'apply_token' => 'token-vencido',
            'apply_started_at' => now()->subMinutes(6),
        ])->save();
        Project::where('_id', (string) $project->getKey())->update([
            'change_application_request_id' => (string) $request->getKey(),
            'change_application_token' => 'token-vencido',
            'change_application_started_at' => now()->subMinutes(6),
        ]);
        Baseline::forceCreate([
            'project_id' => (string) $project->getKey(),
            'version' => 2,
            'approved_at' => now()->toIso8601String(),
            'approved_by' => $superadmin->name,
            'reason' => 'N+1 creada antes de interrupción',
            'bac' => 102_500,
            'wbs_snapshot' => $baseline->wbs_snapshot,
            'backlog_snapshot' => $baseline->backlog_snapshot,
            'activities' => $baseline->activities,
            'planned_value_by_month' => ['2026-12' => 102_500],
            'change_request_id' => (string) $request->getKey(),
        ]);

        app(ChangeRequestService::class)->approve($project, $request, $superadmin, 'Aprobación recuperable');

        $this->assertSame(ChangeRequest::STATUS_APPROVED, $request->fresh()->status);
        $this->assertSame(2, Baseline::where('project_id', (string) $project->getKey())->count());
        $this->assertSame(2, $request->fresh()->applied_baseline_version);
        $this->assertNull(Project::where('_id', (string) $project->getKey())->value('change_application_request_id'));
    }

    public function test_bloquea_otra_aplicacion_mientras_hay_un_cambio_activo_en_el_proyecto(): void
    {
        $manager = $this->gerente();
        $superadmin = $this->superadmin();
        $project = $this->projectFor($manager);
        $this->baselineFor($project);
        $active = $this->createRequest($manager, $project, ['type' => 'costo', 'impact_days' => 0]);
        $active->forceFill([
            'status' => ChangeRequest::STATUS_APPLYING,
            'decision_comment' => 'Aprobación en curso',
            'apply_token' => 'token-activo',
            'apply_started_at' => now(),
        ])->save();
        Project::where('_id', (string) $project->getKey())->update([
            'change_application_request_id' => (string) $active->getKey(),
            'change_application_token' => 'token-activo',
            'change_application_started_at' => now(),
        ]);
        $pending = $this->createRequest($manager, $project, ['type' => 'cronograma', 'impact_days' => 2, 'impact_cost' => 0]);

        $this->actingAs($superadmin)
            ->post(route('projects.changes.approve', [$project, $pending]), ['comment' => 'Segunda aplicación'])
            ->assertRedirect()
            ->assertSessionHasErrors('change_request');

        $this->assertSame(ChangeRequest::STATUS_PENDING, $pending->fresh()->status);
        $this->assertSame(ChangeRequest::STATUS_APPLYING, $active->fresh()->status);
        $this->assertSame(1, Baseline::where('project_id', (string) $project->getKey())->count());
        $this->assertSame(0, AuditLog::where('action', 'seguimiento.baseline_n_mas_1_creada')->count());
    }

    public function test_solo_superadmin_puede_resolver_y_una_solicitud_se_resuelve_una_vez(): void
    {
        $manager = $this->gerente();
        $superadmin = $this->superadmin();
        $project = $this->projectFor($manager);
        $this->baselineFor($project);
        $request = $this->createRequest($manager, $project, ['type' => 'costo', 'impact_days' => 0]);

        $this->actingAs($manager)
            ->post(route('projects.changes.approve', [$project, $request]), ['comment' => 'No autorizado'])
            ->assertForbidden();
        $this->actingAs($manager)
            ->post(route('projects.changes.reject', [$project, $request]), ['reason' => 'No autorizado'])
            ->assertForbidden();

        $this->actingAs($superadmin)
            ->post(route('projects.changes.approve', [$project, $request]), ['comment' => 'Primera decisión'])
            ->assertRedirect(route('projects.changes.index', $project));
        $this->actingAs($superadmin)
            ->post(route('projects.changes.reject', [$project, $request]), ['reason' => 'Segunda decisión'])
            ->assertRedirect()
            ->assertSessionHasErrors('change_request')
            ->assertSessionHas('errors', static fn (ViewErrorBag $errors): bool => $errors->getBag('default')->first('change_request') === 'Solo se pueden rechazar solicitudes pendientes.');
        $this->actingAs($superadmin)
            ->post(route('projects.changes.approve', [$project, $request]), ['comment' => 'Segunda aprobación'])
            ->assertRedirect()
            ->assertSessionHasErrors('change_request')
            ->assertSessionHas('errors', static fn (ViewErrorBag $errors): bool => $errors->getBag('default')->first('change_request') === 'La solicitud ya fue aplicada y aprobada.');

        $this->assertSame(ChangeRequest::STATUS_APPROVED, $request->fresh()->status);
        $this->assertSame(2, Baseline::where('project_id', (string) $project->getKey())->count());
        $this->assertSame(1, AuditLog::where('action', 'seguimiento.solicitud_cambio_aprobada')->count());
        $this->assertSame(0, AuditLog::where('action', 'seguimiento.solicitud_cambio_rechazada')->count());
    }

    public function test_valida_tipo_impactos_y_comentario_o_motivo_de_decision(): void
    {
        $manager = $this->gerente();
        $superadmin = $this->superadmin();
        $project = $this->projectFor($manager);
        $this->baselineFor($project);
        $invalid = $this->validPayload();
        $invalid['type'] = 'calidad';
        unset($invalid['impact_days']);

        $this->actingAs($manager)
            ->post(route('projects.changes.store', $project), $invalid)
            ->assertSessionHasErrors(['type', 'impact_days']);
        $this->assertSame(0, ChangeRequest::count());

        $request = $this->createRequest($manager, $project);
        $this->actingAs($superadmin)
            ->post(route('projects.changes.approve', [$project, $request]), ['comment' => ''])
            ->assertSessionHasErrors('comment');
        $this->actingAs($superadmin)
            ->post(route('projects.changes.reject', [$project, $request]), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertSame(ChangeRequest::STATUS_PENDING, $request->fresh()->status);
    }

    public function test_no_expone_solicitudes_de_otro_proyecto_en_rutas_anidadas(): void
    {
        $manager = $this->gerente();
        $otherManager = $this->gerente();
        $superadmin = $this->superadmin();
        $project = $this->projectFor($manager, 'PRY-CR-1');
        $otherProject = $this->projectFor($otherManager, 'PRY-CR-2');
        $this->baselineFor($project);
        $request = $this->createRequest($manager, $project);

        $this->actingAs($manager)
            ->get(route('projects.changes.index', $otherProject))
            ->assertForbidden();
        $this->actingAs($superadmin)
            ->post(route('projects.changes.approve', [$otherProject, $request]), ['comment' => 'Prueba'])
            ->assertNotFound();
    }

    /** @return array<string, mixed> */
    private function validPayload(): array
    {
        return [
            'description' => 'Cambio de alcance',
            'justification' => 'Requisito validado con el cliente',
            'type' => 'alcance',
            'impact_days' => 0,
            'impact_cost' => 0,
            'affected_deliverables_text' => "Entregable A\nEntregable B",
            'scope_change' => [
                'operation' => 'add',
                'kind' => 'wbs',
                'new_item' => ['code' => '2', 'name' => 'Entregable nuevo', 'deliverable_description' => 'Descripción del nuevo entregable'],
            ],
        ];
    }

    private function projectFor(User $manager, string $code = 'PRY-CR'): Project
    {
        return Project::factory()->create([
            'code' => $code,
            'manager_id' => (string) $manager->getKey(),
            'current_phase' => Phase::SeguimientoControl->value,
        ]);
    }

    private function baselineFor(Project $project): Baseline
    {
        return Baseline::create([
            'project_id' => (string) $project->getKey(),
            'version' => 1,
            'approved_at' => '2026-12-01T00:00:00+00:00',
            'approved_by' => 'Gerente de prueba',
            'reason' => 'Fixture para solicitud de cambio',
            'bac' => 100_000,
            'wbs_snapshot' => [['id' => 'wbs-1', 'code' => '1', 'name' => 'Alcance original']],
            'backlog_snapshot' => [['id' => 'backlog-1', 'code' => 'HU-01', 'title' => 'Historia original', 'priority' => 'media', 'story_points' => 3, 'order' => 1]],
            'activities' => [['id' => 'activity-1', 'name' => 'Actividad', 'start' => '2026-12-01', 'end' => '2026-12-10', 'planned_cost' => 100_000, 'milestone' => false]],
            'planned_value_by_month' => ['2026-12' => 100_000],
        ]);
    }

    private function createRequest(User $manager, Project $project, array $overrides = []): ChangeRequest
    {
        $data = array_merge($this->validPayload(), $overrides);
        if (($data['type'] ?? null) !== 'alcance') {
            unset($data['scope_change']);
        }
        if (($data['type'] ?? null) === 'costo' && ! array_key_exists('impact_cost', $overrides)) {
            $data['impact_cost'] = 2500;
        }
        unset($data['affected_deliverables_text']);
        $data['affected_deliverables'] ??= ['Entregable A', 'Entregable B'];

        return app(ChangeRequestService::class)->create($project, $data, $manager);
    }
}
