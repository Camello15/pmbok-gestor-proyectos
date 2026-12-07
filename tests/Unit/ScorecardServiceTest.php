<?php

namespace Tests\Unit;

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\PhaseTemplate;
use App\Models\Project;
use App\Models\User;
use App\Services\PhaseService;
use App\Services\ScorecardService;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ScorecardServiceTest extends TestCase
{
    private const TIMEZONE = 'America/Guayaquil';

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_la_antiguedad_no_activa_amarillo_a_los_30_dias(): void
    {
        $health = $this->healthAfterDays(30);

        $this->assertSame('verde', $health['color']);
    }

    public function test_la_antiguedad_activa_amarillo_a_los_31_dias(): void
    {
        $health = $this->healthAfterDays(31);

        $this->assertSame('amarillo', $health['color']);
        $this->assertStringContainsString('31', implode(' ', $health['reasons']));
    }

    public function test_la_antiguedad_no_activa_rojo_a_los_60_dias(): void
    {
        $health = $this->healthAfterDays(60);

        $this->assertSame('amarillo', $health['color']);
        $this->assertStringContainsString('60', implode(' ', $health['reasons']));
    }

    public function test_la_antiguedad_activa_rojo_a_los_61_dias_y_prevalece_sobre_amarillo(): void
    {
        $health = $this->healthAfterDays(61);

        $this->assertSame('rojo', $health['color']);
        $this->assertStringContainsString('61', implode(' ', $health['reasons']));
    }

    public function test_la_fecha_prevista_vencida_activa_rojo(): void
    {
        $health = $this->healthWithFixture(['end_date' => '2026-12-06']);

        $this->assertSame('rojo', $health['color']);
        $this->assertNotEmpty($health['reasons']);
    }

    public function test_la_fecha_prevista_futura_no_activa_rojo_por_vencimiento(): void
    {
        $health = $this->healthWithFixture(['end_date' => '2027-01-01']);

        $this->assertSame('verde', $health['color']);
        $this->assertEmpty($health['reasons']);
    }

    public function test_la_fecha_prevista_nula_no_activa_rojo_por_vencimiento(): void
    {
        $health = $this->healthWithFixture(['end_date' => null]);

        $this->assertSame('verde', $health['color']);
        $this->assertEmpty($health['reasons']);
    }

    public function test_un_proyecto_suspendido_activa_amarillo(): void
    {
        $health = $this->healthWithFixture(['status' => ProjectStatus::Suspendido]);

        $this->assertSame('amarillo', $health['color']);
        $this->assertNotEmpty($health['reasons']);
    }

    public function test_un_proyecto_activo_no_activa_amarillo_por_suspension(): void
    {
        $health = $this->healthWithFixture(['status' => ProjectStatus::Activo]);

        $this->assertSame('verde', $health['color']);
        $this->assertEmpty($health['reasons']);
    }

    public function test_menos_del_50_por_ciento_de_obligatorios_completos_activa_amarillo_tras_15_dias(): void
    {
        $health = $this->healthWithFixture([
            'deliverables' => $this->deliverablesForPhase(
                phase: Phase::SeguimientoControl,
                completedRequired: 0,
                optionalCompleted: true,
            ),
        ], daysInPhase: 20, currentPhase: Phase::SeguimientoControl);

        $this->assertSame('amarillo', $health['color']);
        $this->assertNotEmpty($health['reasons']);
    }

    public function test_exactamente_el_50_por_ciento_de_obligatorios_no_activa_amarillo_por_porcentaje(): void
    {
        $health = $this->healthWithFixture([
            'deliverables' => $this->deliverablesForPhase(
                phase: Phase::SeguimientoControl,
                completedRequired: 1,
                optionalCompleted: false,
            ),
        ], daysInPhase: 20, currentPhase: Phase::SeguimientoControl);

        $this->assertSame('verde', $health['color']);
        $this->assertEmpty($health['reasons']);
    }

    public function test_mas_del_50_por_ciento_de_obligatorios_no_activa_amarillo_por_porcentaje(): void
    {
        $health = $this->healthWithFixture([
            'deliverables' => $this->deliverablesForPhase(
                phase: Phase::Ejecucion,
                completedRequired: 2,
                optionalCompleted: false,
            ),
        ], daysInPhase: 20);

        $this->assertSame('verde', $health['color']);
        $this->assertEmpty($health['reasons']);
    }

    public function test_el_porcentaje_bajo_no_activa_amarillo_a_los_14_dias(): void
    {
        $health = $this->healthWithFixture([
            'deliverables' => $this->deliverablesForPhase(
                phase: Phase::SeguimientoControl,
                completedRequired: 0,
                optionalCompleted: true,
            ),
        ], daysInPhase: 14, currentPhase: Phase::SeguimientoControl);

        $this->assertSame('verde', $health['color']);
        $this->assertEmpty($health['reasons']);
    }

    public function test_el_porcentaje_bajo_activa_amarillo_exactamente_a_los_15_dias(): void
    {
        $health = $this->healthWithFixture([
            'deliverables' => $this->deliverablesForPhase(
                phase: Phase::SeguimientoControl,
                completedRequired: 0,
                optionalCompleted: true,
            ),
        ], daysInPhase: 15, currentPhase: Phase::SeguimientoControl);

        $this->assertSame('amarillo', $health['color']);
        $this->assertNotEmpty($health['reasons']);
    }

    public function test_el_porcentaje_bajo_activa_amarillo_a_los_16_dias(): void
    {
        $health = $this->healthWithFixture([
            'deliverables' => $this->deliverablesForPhase(
                phase: Phase::SeguimientoControl,
                completedRequired: 0,
                optionalCompleted: true,
            ),
        ], daysInPhase: 16, currentPhase: Phase::SeguimientoControl);

        $this->assertSame('amarillo', $health['color']);
        $this->assertNotEmpty($health['reasons']);
    }

    public function test_un_rechazo_de_transicion_de_hace_3_dias_activa_rojo(): void
    {
        $health = $this->healthWithFixture([
            'transitions' => [$this->rejectedTransition(daysAgo: 3)],
        ]);

        $this->assertSame('rojo', $health['color']);
        $this->assertNotEmpty($health['reasons']);
    }

    public function test_un_rechazo_de_transicion_de_hace_10_dias_no_activa_rojo_por_rechazo_reciente(): void
    {
        $health = $this->healthWithFixture([
            'transitions' => [$this->rejectedTransition(daysAgo: 10)],
        ]);

        $this->assertSame('verde', $health['color']);
        $this->assertEmpty($health['reasons']);
    }

    public function test_un_rechazo_justo_antes_del_limite_de_7_dias_no_es_reciente(): void
    {
        $health = $this->healthWithFixture([
            'transitions' => [$this->rejectedTransitionAt(
                Carbon::parse('2026-11-30 11:59:59', self::TIMEZONE),
            )],
        ]);

        $this->assertSame('verde', $health['color']);
        $this->assertEmpty($health['reasons']);
    }

    public function test_un_rechazo_exactamente_en_el_limite_de_7_dias_es_reciente(): void
    {
        $health = $this->healthWithFixture([
            'transitions' => [$this->rejectedTransitionAt(
                Carbon::parse('2026-11-30 12:00:00', self::TIMEZONE),
            )],
        ]);

        $this->assertSame('rojo', $health['color']);
        $this->assertNotEmpty($health['reasons']);
    }

    public function test_un_rechazo_justo_despues_del_limite_de_7_dias_es_reciente(): void
    {
        $health = $this->healthWithFixture([
            'transitions' => [$this->rejectedTransitionAt(
                Carbon::parse('2026-11-30 12:00:01', self::TIMEZONE),
            )],
        ]);

        $this->assertSame('rojo', $health['color']);
        $this->assertNotEmpty($health['reasons']);
    }

    public function test_project_kpis_resume_fase_dias_entregables_obligatorios_y_avance_del_ciclo(): void
    {
        $project = $this->projectForKpis(
            phase: Phase::SeguimientoControl,
            daysInPhase: 12,
            completedRequired: 1,
            optionalCompleted: true,
        );

        $progress = app(PhaseService::class)->progress($project);
        $kpis = app(ScorecardService::class)->projectKpis($project);

        $this->assertCount(5, $progress);
        $this->assertSame('completada', $progress[0]['state']);
        $this->assertSame('en_curso', $progress[3]['state']);
        $this->assertSame(3, count(array_filter($progress, fn (array $phase): bool => $phase['state'] === 'completada')));

        $this->assertSame(Phase::SeguimientoControl, $kpis['phase']);
        $this->assertSame(12, $kpis['days_in_phase']);
        $this->assertSame([
            'total' => 2,
            'completed' => 1,
            'pending' => 1,
        ], $kpis['required_deliverables']);
        $this->assertSame([
            'completed_phases' => 3,
            'total_phases' => 5,
        ], $kpis['lifecycle']);
        $this->assertNull($kpis['pending_transition']);
    }

    public function test_project_kpis_incluyen_la_transicion_pendiente_del_proyecto(): void
    {
        $transition = [
            'id' => 'test-pending-transition',
            'from' => Phase::Ejecucion->value,
            'to' => Phase::SeguimientoControl->value,
            'status' => 'pendiente',
            'requested_by' => 'test-requester',
            'requested_by_name' => 'Test requester',
            'requested_at' => '2026-12-06T12:00:00-05:00',
            'request_comment' => null,
            'decided_by' => null,
            'decided_by_name' => null,
            'decided_at' => null,
            'decision_comment' => null,
        ];
        $project = $this->projectForKpis(
            phase: Phase::Ejecucion,
            daysInPhase: 5,
            completedRequired: 3,
            optionalCompleted: false,
            transitions: [$transition],
        );

        $kpis = app(ScorecardService::class)->projectKpis($project);

        $this->assertSame($transition, $kpis['pending_transition']);
    }

    public function test_portfolio_kpis_agregan_estados_fases_gerentes_alertas_y_aprobaciones(): void
    {
        $managerOne = $this->gerente();
        $managerTwo = $this->gerente();
        $superadmin = $this->superadmin();

        $activeProject = $this->projectForPortfolio(
            manager: $managerOne,
            phase: Phase::Inicio,
            status: ProjectStatus::Activo,
            completedRequired: 3,
        );
        $suspendedProject = $this->projectForPortfolio(
            manager: $managerOne,
            phase: Phase::Planificacion,
            status: ProjectStatus::Suspendido,
            completedRequired: 9,
            transitions: [['status' => 'pendiente']],
        );
        $overdueProject = $this->projectForPortfolio(
            manager: $managerTwo,
            phase: Phase::Ejecucion,
            status: ProjectStatus::Cerrado,
            endDate: '2026-12-06',
            completedRequired: 3,
        );

        $kpis = app(ScorecardService::class)->portfolioKpis($superadmin);

        $this->assertSame(3, $kpis['total_projects']);
        $this->assertSame([
            'activo' => 1,
            'suspendido' => 1,
            'cerrado' => 1,
        ], $kpis['projects_by_status']);
        $this->assertSame([
            'inicio' => 1,
            'planificacion' => 1,
            'ejecucion' => 1,
            'seguimiento_control' => 0,
            'cierre' => 0,
        ], $kpis['projects_by_phase']);

        $managerTotals = [];
        foreach ($kpis['projects_by_manager'] as $manager) {
            $managerTotals[$manager['manager_id']] = $manager['total'];
        }
        $this->assertSame(2, $managerTotals[(string) $managerOne->getKey()]);
        $this->assertSame(1, $managerTotals[(string) $managerTwo->getKey()]);

        $alertProjectIds = array_map(
            static fn (array $alert): string => (string) $alert['project']->getKey(),
            $kpis['projects_with_alerts'],
        );
        $this->assertEqualsCanonicalizing([
            (string) $suspendedProject->getKey(),
            (string) $overdueProject->getKey(),
        ], $alertProjectIds);
        $this->assertEqualsCanonicalizing(['amarillo', 'rojo'], array_values(array_unique(array_map(
            static fn (array $alert): string => $alert['health']['color'],
            $kpis['projects_with_alerts'],
        ))));

        $this->assertCount(1, $kpis['pending_approvals']);
        $this->assertSame($suspendedProject->getKey(), $kpis['pending_approvals'][0]->getKey());
        $this->assertNotContains((string) $activeProject->getKey(), $alertProjectIds);
    }

    public function test_portfolio_kpis_de_gerente_solo_incluyen_sus_proyectos_y_no_exponen_aprobaciones(): void
    {
        $manager = $this->gerente();
        $otherManager = $this->gerente();
        $this->projectForPortfolio(
            manager: $manager,
            phase: Phase::Inicio,
            status: ProjectStatus::Activo,
            completedRequired: 3,
            transitions: [['status' => 'pendiente']],
        );
        $this->projectForPortfolio(
            manager: $otherManager,
            phase: Phase::Planificacion,
            status: ProjectStatus::Suspendido,
            completedRequired: 9,
        );

        $kpis = app(ScorecardService::class)->portfolioKpis($manager);

        $this->assertSame(1, $kpis['total_projects']);
        $this->assertSame(1, $kpis['projects_by_status']['activo']);
        $this->assertSame(0, $kpis['projects_by_status']['suspendido']);
        $this->assertSame(1, $kpis['projects_by_phase']['inicio']);
        $this->assertSame(0, $kpis['projects_by_phase']['planificacion']);
        $this->assertCount(1, $kpis['projects_by_manager']);
        $this->assertSame((string) $manager->getKey(), $kpis['projects_by_manager'][0]['manager_id']);
        $this->assertSame([], $kpis['pending_approvals']);
        $this->assertSame([], $kpis['projects_with_alerts']);
    }

    /** @return array{color: string, reasons: list<string>} */
    private function healthAfterDays(int $days): array
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 12:00:00', self::TIMEZONE));

        $project = Project::factory()->create([
            'status' => ProjectStatus::Activo,
            'current_phase' => Phase::Inicio,
            'end_date' => '2027-06-07',
            'deliverables' => PhaseTemplate::query()->get()
                ->map(fn (PhaseTemplate $template): array => array_merge(
                    $template->toDeliverable(),
                    ['completed' => true],
                ))
                ->all(),
            'transitions' => [],
            'phase_history' => [
                Phase::Inicio->value => [
                    'started_at' => now()->subDays($days)->toIso8601String(),
                    'completed_at' => null,
                ],
            ],
        ]);

        return app(ScorecardService::class)->health($project);
    }

    /** @param array<string, mixed> $overrides
     * @return array{color: string, reasons: list<string>}
     */
    private function healthWithFixture(
        array $overrides = [],
        int $daysInPhase = 1,
        Phase $currentPhase = Phase::Ejecucion,
    ): array {
        Carbon::setTestNow(Carbon::parse('2026-12-07 12:00:00', self::TIMEZONE));

        $attributes = array_replace([
            'status' => ProjectStatus::Activo,
            'current_phase' => $currentPhase,
            'end_date' => '2027-06-07',
            'deliverables' => $this->deliverablesForPhase(
                phase: $currentPhase,
                completedRequired: 3,
                optionalCompleted: true,
            ),
            'transitions' => [],
            'phase_history' => [
                $currentPhase->value => [
                    'started_at' => now()->subDays($daysInPhase)->toIso8601String(),
                    'completed_at' => null,
                ],
            ],
        ], $overrides);

        $project = Project::factory()->create($attributes);

        return app(ScorecardService::class)->health($project);
    }

    /** @return array<int, array<string, mixed>> */
    private function deliverablesForPhase(Phase $phase, int $completedRequired, bool $optionalCompleted): array
    {
        $requiredIndex = 0;

        return PhaseTemplate::query()->orderBy('order')->get()->map(function (PhaseTemplate $template) use (
            $phase,
            $completedRequired,
            $optionalCompleted,
            &$requiredIndex,
        ): array {
            $deliverable = $template->toDeliverable();
            if ($template->phase !== $phase) {
                return $deliverable;
            }

            if ($template->required) {
                $deliverable['completed'] = $requiredIndex < $completedRequired;
                $requiredIndex++;
            } else {
                $deliverable['completed'] = $optionalCompleted;
            }

            return $deliverable;
        })->values()->all();
    }

    /** @param array<int, array<string, mixed>> $transitions */
    private function projectForKpis(
        Phase $phase,
        int $daysInPhase,
        int $completedRequired,
        bool $optionalCompleted,
        array $transitions = [],
    ): Project {
        Carbon::setTestNow(Carbon::parse('2026-12-07 12:00:00', self::TIMEZONE));

        return Project::factory()->create([
            'status' => ProjectStatus::Activo,
            'current_phase' => $phase,
            'end_date' => '2027-06-07',
            'deliverables' => $this->deliverablesForPhase($phase, $completedRequired, $optionalCompleted),
            'transitions' => $transitions,
            'phase_history' => [
                $phase->value => [
                    'started_at' => now(self::TIMEZONE)->subDays($daysInPhase)->toIso8601String(),
                    'completed_at' => null,
                ],
            ],
        ]);
    }

    /** @param array<int, array<string, mixed>> $transitions */
    private function projectForPortfolio(
        User $manager,
        Phase $phase,
        ProjectStatus $status,
        int $completedRequired,
        array $transitions = [],
        ?string $endDate = '2027-06-07',
    ): Project {
        Carbon::setTestNow(Carbon::parse('2026-12-07 12:00:00', self::TIMEZONE));

        return Project::factory()->managedBy($manager)->create([
            'status' => $status,
            'current_phase' => $phase,
            'end_date' => $endDate,
            'deliverables' => $this->deliverablesForPhase($phase, $completedRequired, true),
            'transitions' => $transitions,
            'phase_history' => [
                $phase->value => [
                    'started_at' => now(self::TIMEZONE)->subDay()->toIso8601String(),
                    'completed_at' => null,
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function rejectedTransition(int $daysAgo): array
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 12:00:00', self::TIMEZONE));

        return $this->rejectedTransitionAt(now(self::TIMEZONE)->subDays($daysAgo));
    }

    /** @return array<string, mixed> */
    private function rejectedTransitionAt(Carbon $decidedAt): array
    {
        return [
            'id' => 'test-rejected-transition',
            'from' => Phase::Ejecucion->value,
            'to' => Phase::SeguimientoControl->value,
            'status' => 'rechazada',
            'requested_by' => 'test-requester',
            'requested_by_name' => 'Test requester',
            'requested_at' => $decidedAt->copy()->subDay()->toIso8601String(),
            'request_comment' => null,
            'decided_by' => 'test-approver',
            'decided_by_name' => 'Test approver',
            'decided_at' => $decidedAt->toIso8601String(),
            'decision_comment' => 'Test rejection',
        ];
    }
}
