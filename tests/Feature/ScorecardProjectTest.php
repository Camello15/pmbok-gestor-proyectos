<?php

namespace Tests\Feature;

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\PhaseTemplate;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ScorecardProjectTest extends TestCase
{
    private const TIMEZONE = 'America/Guayaquil';

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_superadmin_ve_el_cmi_con_kpis_coherentes_con_la_ficha(): void
    {
        $this->freezeClock();
        $manager = $this->gerente();
        $project = $this->scorecardProject($manager);

        $this->assertAuthorizedCmiMatchesProjectSheet($this->superadmin(), $project);
    }

    public function test_gerente_asignado_ve_el_cmi_con_kpis_coherentes_con_la_ficha(): void
    {
        $this->freezeClock();
        $manager = $this->gerente();
        $project = $this->scorecardProject($manager);

        $this->assertAuthorizedCmiMatchesProjectSheet($manager, $project);
    }

    public function test_gerente_no_puede_ver_el_cmi_ajeno_ni_sus_kpis(): void
    {
        $this->freezeClock();
        $owner = $this->gerente();
        $project = $this->scorecardProject($owner);
        $otherManager = $this->gerente();

        $this->actingAs($otherManager)
            ->get('/proyectos/'.$project->getKey().'/cmi')
            ->assertForbidden()
            ->assertDontSee('CMI-T016-PRIVADO')
            ->assertDontSee('Proyecto privado T016')
            ->assertDontSee('Amarillo: proyecto suspendido')
            ->assertDontSee('Comentario privado de transición T016');
    }

    private function assertAuthorizedCmiMatchesProjectSheet(User $user, Project $project): void
    {
        $sheet = $this->actingAs($user)
            ->get('/proyectos/'.$project->getKey())
            ->assertOk();
        $cmi = $this->get('/proyectos/'.$project->getKey().'/cmi')->assertOk();

        foreach ([
            'Ejecución',
            '2 de 3 entregables obligatorios',
            'Inicio',
            'Planificación',
            'Seguimiento y control',
            'Cierre',
        ] as $sharedValue) {
            $sheet->assertSee($sharedValue);
            $cmi->assertSee($sharedValue);
        }

        $cmi->assertSee('Días en fase')
            ->assertSee('12')
            ->assertSee('Entregables obligatorios')
            ->assertSee('2 de 3 entregables obligatorios completados;')
            ->assertSee('1 pendientes.')
            ->assertSee('Avance del ciclo de vida')
            ->assertSee('2 de 5 fases completadas.')
            ->assertSee('Tareas en tablero Kanban')
            ->assertSee('Registro de horas y costos reales')
            ->assertSee('Entregables presentados al cliente')
            ->assertSee('Comentario privado de transición T016')
            ->assertSee('Amarillo')
            ->assertSee('proyecto suspendido');
    }

    private function scorecardProject(User $manager): Project
    {
        $this->assertNotSame(0, PhaseTemplate::query()->count(), 'El seeder debe entregar el catálogo completo de fases.');

        $deliverables = PhaseTemplate::query()->orderBy('order')->get()->map(
            function (PhaseTemplate $template) use ($manager): array {
                $deliverable = $template->toDeliverable();
                $completed = $template->phase->order() < Phase::Ejecucion->order()
                    || in_array($template->key, ['tablero_tareas', 'registro_horas_costos', 'registro_incidentes'], true);

                if ($completed) {
                    return array_merge($deliverable, [
                        'completed' => true,
                        'completed_at' => now()->subDay()->toIso8601String(),
                        'completed_by' => (string) $manager->getKey(),
                        'completed_by_name' => $manager->name,
                        'evidence' => 'Fixture T016',
                    ]);
                }

                return $deliverable;
            },
        )->values()->all();

        $phaseHistory = [];
        foreach ([Phase::Inicio, Phase::Planificacion] as $phase) {
            $phaseHistory[$phase->value] = [
                'started_at' => now()->subDays(30)->toIso8601String(),
                'completed_at' => now()->subDays(18)->toIso8601String(),
            ];
        }
        $phaseHistory[Phase::Ejecucion->value] = [
            'started_at' => now()->subDays(12)->toIso8601String(),
            'completed_at' => null,
        ];

        return Project::factory()->managedBy($manager)->create([
            'code' => 'CMI-T016-PRIVADO',
            'name' => 'Proyecto privado T016',
            'status' => ProjectStatus::Suspendido->value,
            'current_phase' => Phase::Ejecucion->value,
            'end_date' => '2027-01-01',
            'deliverables' => $deliverables,
            'phase_history' => $phaseHistory,
            'transitions' => [[
                'id' => 'transition-t016-pending',
                'from' => Phase::Ejecucion->value,
                'to' => Phase::SeguimientoControl->value,
                'status' => 'pendiente',
                'requested_by' => (string) $manager->getKey(),
                'requested_by_name' => $manager->name,
                'requested_at' => now()->subDay()->toIso8601String(),
                'request_comment' => 'Comentario privado de transición T016',
                'decided_by' => null,
                'decided_by_name' => null,
                'decided_at' => null,
                'decision_comment' => null,
            ]],
        ]);
    }

    private function freezeClock(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 12:00:00', self::TIMEZONE));
    }
}
