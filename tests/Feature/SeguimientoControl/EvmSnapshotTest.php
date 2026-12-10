<?php

namespace Tests\Feature\SeguimientoControl;

use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\Baseline;
use App\Models\EvmSnapshot;
use App\Models\Project;
use App\Models\User;
use App\Services\EvmSnapshotService;
use App\Services\ScorecardService;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

class EvmSnapshotTest extends TestCase
{
    public function test_registra_snapshot_relacionado_con_proyecto_y_baseline_y_audita(): void
    {
        $manager = $this->gerente();
        $project = $this->projectFor($manager);
        $baseline = $this->baselineFor($project);

        $snapshot = $this->recordSnapshot($project, $baseline, '2026-12-06', 50_000, 40_000, 45_000, $manager);

        $this->assertSame((string) $project->getKey(), $snapshot->project_id);
        $this->assertSame((string) $baseline->getKey(), $snapshot->baseline_id);
        $this->assertSame(1, $snapshot->baseline_version);
        $this->assertSame('2026-12-06', $snapshot->cutoff_date->toDateString());
        $this->assertEqualsWithDelta(-5_000, $snapshot->indicators['cv'], 0.000001);
        $this->assertSame((string) $project->getKey(), (string) $snapshot->project->getKey());
        $this->assertSame((string) $baseline->getKey(), (string) $snapshot->baseline->getKey());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'seguimiento.informe_valor_ganado_guardado',
            'project_id' => (string) $project->getKey(),
        ]);
        $this->assertInstanceOf(AuditLog::class, AuditLog::where('action', 'seguimiento.informe_valor_ganado_guardado')->first());
    }

    public function test_guarda_snapshots_sin_sobrescribir_y_devuelve_historial_descendente(): void
    {
        $manager = $this->gerente();
        $project = $this->projectFor($manager);
        $baseline = $this->baselineFor($project);

        $this->recordSnapshot($project, $baseline, '2026-11-01', 10_000, 8_000, 9_000, $manager);
        $this->recordSnapshot($project, $baseline, '2026-12-01', 20_000, 18_000, 19_000, $manager);

        $history = app(EvmSnapshotService::class)->history($project);

        $this->assertCount(2, $history);
        $this->assertSame(['2026-12-01', '2026-11-01'], $history->map(fn (EvmSnapshot $snapshot) => $snapshot->cutoff_date->toDateString())->all());
        $this->assertSame(2, EvmSnapshot::where('project_id', (string) $project->getKey())->count());
    }

    public function test_con_la_misma_fecha_de_corte_el_informe_mas_reciente_va_primero_y_alimenta_el_cmi(): void
    {
        $manager = $this->gerente();
        $project = $this->projectFor($manager);

        Carbon::setTestNow('2026-12-09 10:00:00');
        $this->recordSnapshot($project, $this->baselineFor($project), '2026-12-09', 50_000, 40_000, 45_000, $manager);
        Carbon::setTestNow('2026-12-09 10:05:00');
        $this->recordSnapshot($project, $this->baselineFor($project, 2), '2026-12-09', 50_000, 90_000, 45_000, $manager);
        Carbon::setTestNow();

        $history = app(EvmSnapshotService::class)->history($project);
        $this->assertSame([2, 1], $history->map(fn (EvmSnapshot $snapshot) => $snapshot->baseline_version)->all());

        $cpi = app(ScorecardService::class)->projectKpis($project)['cmi_signals']['financiera']['cpi'];
        $this->assertEqualsWithDelta(2.0, $cpi, 0.000001);
    }

    public function test_rechaza_actualizar_o_eliminar_un_snapshot(): void
    {
        $manager = $this->gerente();
        $project = $this->projectFor($manager);
        $snapshot = $this->recordSnapshot($project, $this->baselineFor($project), '2026-12-06', 50_000, 40_000, 45_000, $manager);

        try {
            $snapshot->update(['indicators' => []]);
            $this->fail('Se esperaba que la actualización fuera rechazada.');
        } catch (LogicException $exception) {
            $this->assertSame('Los snapshots EVM son inmutables.', $exception->getMessage());
        }

        try {
            $snapshot->delete();
            $this->fail('Se esperaba que la eliminación fuera rechazada.');
        } catch (LogicException $exception) {
            $this->assertSame('Los snapshots EVM no se pueden eliminar.', $exception->getMessage());
        }

        $this->assertSame(1, EvmSnapshot::where('project_id', (string) $project->getKey())->count());
    }

    public function test_no_asocia_snapshot_con_una_baseline_de_otro_proyecto(): void
    {
        $manager = $this->gerente();
        $project = $this->projectFor($manager);
        $otherProject = $this->projectFor($manager, 'PRY-OTHER');
        $baseline = $this->baselineFor($otherProject);

        $this->expectException(InvalidArgumentException::class);
        app(EvmSnapshotService::class)->record($project, $baseline, Carbon::parse('2026-12-06'), 50_000, 40_000, 45_000, $manager);
    }

    public function test_rechaza_snapshot_sin_pv_ev_o_ac_verificables(): void
    {
        $manager = $this->gerente();
        $project = $this->projectFor($manager);
        $baseline = $this->baselineFor($project);

        foreach ([
            [null, 40_000, 45_000],
            [50_000, null, 45_000],
            [50_000, 40_000, null],
        ] as [$pv, $ev, $ac]) {
            try {
                app(EvmSnapshotService::class)->record($project, $baseline, Carbon::parse('2026-12-06'), $pv, $ev, $ac, $manager);
                $this->fail('Se esperaba rechazar datos EVM incompletos.');
            } catch (InvalidArgumentException $exception) {
                $this->assertSame('El informe EVM requiere PV, EV y AC verificables.', $exception->getMessage());
            }
        }

        $this->assertSame(0, EvmSnapshot::count());
    }

    public function test_rechaza_snapshot_con_una_baseline_anterior_a_la_vigente(): void
    {
        $manager = $this->gerente();
        $project = $this->projectFor($manager);
        $oldBaseline = $this->baselineFor($project);
        $currentBaseline = $this->baselineFor($project, 2);

        try {
            app(EvmSnapshotService::class)->record($project, $oldBaseline, Carbon::parse('2026-12-06'), 50_000, 40_000, 45_000, $manager);
            $this->fail('Se esperaba rechazar una baseline que ya no está vigente.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame('El informe EVM debe usar la línea base vigente del proyecto.', $exception->getMessage());
        }

        $snapshot = $this->recordSnapshot($project, $currentBaseline, '2026-12-07', 50_000, 40_000, 45_000, $manager);
        $this->assertSame(2, $snapshot->baseline_version);
        $this->assertSame(1, EvmSnapshot::count());
    }

    public function test_historial_respeta_autorizacion_y_muestra_cortes(): void
    {
        $manager = $this->gerente();
        $stranger = $this->gerente();
        $project = $this->projectFor($manager);
        $otherProject = $this->projectFor($stranger, 'PRY-OTHER');
        $this->recordSnapshot($project, $this->baselineFor($project), '2026-12-06', 50_000, 40_000, 45_000, $manager);

        $this->actingAs($manager)
            ->get(route('projects.evm.history', $project))
            ->assertOk()
            ->assertSee('Historial de valor ganado')
            ->assertSee('06/12/2026')
            ->assertSee('v1')
            ->assertSee('Amarillo')
            ->assertSee('Rojo');

        $this->actingAs($stranger)
            ->get(route('projects.evm.history', $project))
            ->assertForbidden();

        $this->actingAs($manager)
            ->get(route('projects.evm.history', $otherProject))
            ->assertForbidden();
    }

    private function projectFor(User $manager, string $code = 'PRY-EVM'): Project
    {
        return Project::factory()->create([
            'code' => $code,
            'manager_id' => (string) $manager->getKey(),
            'current_phase' => Phase::SeguimientoControl->value,
        ]);
    }

    private function baselineFor(Project $project, int $version = 1): Baseline
    {
        return Baseline::create([
            'project_id' => (string) $project->getKey(),
            'version' => $version,
            'approved_at' => '2026-12-01T00:00:00+00:00',
            'approved_by' => 'Gerente de prueba',
            'reason' => 'Fixture para prueba EVM',
            'bac' => 100_000,
            'wbs_snapshot' => [],
            'backlog_snapshot' => [],
            'activities' => [],
            'planned_value_by_month' => [],
        ]);
    }

    private function recordSnapshot(
        Project $project,
        Baseline $baseline,
        string $cutoffDate,
        float $pv,
        float $ev,
        float $ac,
        User $actor,
    ): EvmSnapshot {
        return app(EvmSnapshotService::class)->record(
            $project,
            $baseline,
            Carbon::parse($cutoffDate),
            $pv,
            $ev,
            $ac,
            $actor,
        );
    }
}
