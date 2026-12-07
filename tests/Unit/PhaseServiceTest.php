<?php

namespace Tests\Unit;

use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use App\Services\PhaseService;
use DomainException;
use Tests\TestCase;

class PhaseServiceTest extends TestCase
{
    private PhaseService $service;

    private User $manager;

    private User $pmo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(PhaseService::class);
        $this->manager = $this->gerente();
        $this->pmo = $this->superadmin();
    }

    private function completeCurrentPhase(Project $project): void
    {
        foreach ($project->deliverablesFor($project->current_phase) as $d) {
            if ($d['required']) {
                $this->service->completeDeliverable($project, $d['key'], $this->manager);
            }
        }
    }

    public function test_no_se_puede_solicitar_el_paso_con_entregables_obligatorios_pendientes(): void
    {
        $project = Project::factory()->managedBy($this->manager)->create();

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('faltan entregables obligatorios');

        $this->service->requestAdvance($project, $this->manager);
    }

    public function test_solicitud_y_aprobacion_avanzan_la_fase_y_quedan_registradas(): void
    {
        $project = Project::factory()->managedBy($this->manager)->create();
        $this->completeCurrentPhase($project);

        $this->service->requestAdvance($project, $this->manager, 'Listo');
        $this->assertNotNull($project->pendingTransition());
        $this->assertSame(Phase::Inicio, $project->current_phase);

        $this->service->approveAdvance($project, $this->pmo, 'Aprobado en comité');

        $project->refresh();
        $this->assertSame(Phase::Planificacion, $project->current_phase);
        $this->assertNull($project->pendingTransition());

        $t = $project->transitions[0];
        $this->assertSame('aprobada', $t['status']);
        $this->assertSame($this->pmo->name, $t['decided_by_name']);
        $this->assertSame('Aprobado en comité', $t['decision_comment']);
        $this->assertNotNull($t['decided_at']);
        $this->assertNotNull($project->phase_history['inicio']['completed_at']);
        $this->assertNotNull($project->phase_history['planificacion']['started_at']);

        $this->assertTrue(AuditLog::where('action', 'fase.paso_aprobado')->exists());
    }

    public function test_el_rechazo_mantiene_la_fase(): void
    {
        $project = Project::factory()->managedBy($this->manager)->create();
        $this->completeCurrentPhase($project);
        $this->service->requestAdvance($project, $this->manager);

        $this->service->rejectAdvance($project, $this->pmo, 'Falta detalle del alcance');

        $project->refresh();
        $this->assertSame(Phase::Inicio, $project->current_phase);
        $this->assertSame('rechazada', $project->transitions[0]['status']);
        $this->assertNull($project->pendingTransition());
    }

    public function test_la_decision_exige_comentario(): void
    {
        $project = Project::factory()->managedBy($this->manager)->create();
        $this->completeCurrentPhase($project);
        $this->service->requestAdvance($project, $this->manager);

        $this->expectException(DomainException::class);
        $this->service->approveAdvance($project, $this->pmo, '   ');
    }

    public function test_no_se_admiten_dos_solicitudes_pendientes(): void
    {
        $project = Project::factory()->managedBy($this->manager)->create();
        $this->completeCurrentPhase($project);
        $this->service->requestAdvance($project, $this->manager);

        $this->expectException(DomainException::class);
        $this->service->requestAdvance($project, $this->manager);
    }

    public function test_no_se_aprueba_si_se_reabrio_un_entregable(): void
    {
        $project = Project::factory()->managedBy($this->manager)->create();
        $this->completeCurrentPhase($project);
        $this->service->requestAdvance($project, $this->manager);
        $this->service->reopenDeliverable($project, 'acta_constitucion', $this->manager);

        $this->expectException(DomainException::class);
        $this->service->approveAdvance($project, $this->pmo, 'Aprobado');
    }

    public function test_no_se_puede_decidir_sin_solicitud(): void
    {
        $project = Project::factory()->managedBy($this->manager)->create();

        $this->expectException(DomainException::class);
        $this->service->approveAdvance($project, $this->pmo, 'Aprobado');
    }

    public function test_desde_cierre_no_hay_paso_de_fase(): void
    {
        $project = Project::factory()->managedBy($this->manager)->create(['current_phase' => Phase::Cierre->value]);

        $this->expectException(DomainException::class);
        $this->service->requestAdvance($project, $this->manager);
    }

    public function test_entregable_inexistente(): void
    {
        $project = Project::factory()->managedBy($this->manager)->create();

        $this->expectException(DomainException::class);
        $this->service->completeDeliverable($project, 'no_existe', $this->manager);
    }

    public function test_un_proyecto_cerrado_no_admite_cambios(): void
    {
        $project = Project::factory()->managedBy($this->manager)->closed()->create();

        $this->expectException(DomainException::class);
        $this->service->completeDeliverable($project, 'informe_final', $this->manager);
    }

    public function test_completar_un_entregable_guarda_quien_cuando_y_evidencia(): void
    {
        $project = Project::factory()->managedBy($this->manager)->create();

        $this->service->completeDeliverable($project, 'acta_constitucion', $this->manager, 'https://drive/acta.pdf');

        $d = collect($project->fresh()->deliverables)->firstWhere('key', 'acta_constitucion');
        $this->assertTrue($d['completed']);
        $this->assertSame($this->manager->name, $d['completed_by_name']);
        $this->assertSame('https://drive/acta.pdf', $d['evidence']);
        $this->assertTrue(AuditLog::where('action', 'entregable.completado')->exists());
    }

    public function test_progreso_del_ciclo_de_vida(): void
    {
        $project = Project::factory()->managedBy($this->manager)->create();
        $this->service->completeDeliverable($project, 'acta_constitucion', $this->manager);

        $progress = $this->service->progress($project);

        $this->assertCount(5, $progress);
        $this->assertSame('en_curso', $progress[0]['state']);
        $this->assertSame(3, $progress[0]['required_total']);
        $this->assertSame(1, $progress[0]['required_done']);
        $this->assertContains('Registro de interesados (poder/interés)', $progress[0]['pending']);
        $this->assertSame('pendiente', $progress[1]['state']);
    }

    public function test_los_entregables_opcionales_no_bloquean(): void
    {
        $project = Project::factory()->managedBy($this->manager)->create(['current_phase' => Phase::Ejecucion->value]);
        $this->completeCurrentPhase($project);

        // registro_incidentes es opcional y sigue pendiente.
        $this->service->requestAdvance($project, $this->manager);

        $this->assertNotNull($project->pendingTransition());
    }
}
