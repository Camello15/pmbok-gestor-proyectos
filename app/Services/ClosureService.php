<?php

namespace App\Services;

use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\BacklogItem;
use App\Models\Baseline;
use App\Models\ClientDeliverable;
use App\Models\ConsolidatedLesson;
use App\Models\Incident;
use App\Models\Project;
use App\Models\ProjectClosure;
use App\Models\QualityCriterion;
use App\Models\Task;
use App\Models\User;
use App\Models\WbsItem;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ClosureService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly PhaseService $phases,
        private readonly ExecutionDataService $executionData,
        private readonly SimplePdfService $pdf,
    ) {}

    public function forProject(Project $project): ProjectClosure
    {
        $projectId = (string) $project->getKey();

        return ProjectClosure::firstOrCreate(
            ['project_id' => $projectId],
            ['closure_status' => 'ninguna'],
        );
    }

    /**
     * Evalúa los requisitos de aceptación formal (entregables del cliente aceptados y 0 cambios pendientes).
     *
     * @return array{
     *     deliverables: Collection<int, ClientDeliverable>,
     *     unaccepted_deliverables: Collection<int, ClientDeliverable>,
     *     pending_changes: list<array<string, mixed>>,
     *     can_confirm: bool,
     *     blocking_reasons: list<string>
     * }
     */
    public function checklistStatus(Project $project): array
    {
        $projectId = (string) $project->getKey();
        $deliverables = ClientDeliverable::where('project_id', $projectId)->get();
        $unaccepted = $deliverables->filter(static fn (ClientDeliverable $d): bool => $d->status !== 'aceptado')->values();
        $pendingChanges = $this->pendingChangeRequests($projectId);

        $reasons = [];
        if ($unaccepted->isNotEmpty()) {
            $names = $unaccepted->pluck('name')->implode(', ');
            $reasons[] = "Hay {$unaccepted->count()} entregable(s) del cliente sin aceptar: {$names}.";
        }
        if ($pendingChanges !== []) {
            $reasons[] = 'Hay '.count($pendingChanges).' solicitud(es) de cambio pendientes de resolución.';
        }

        return [
            'deliverables' => $deliverables,
            'unaccepted_deliverables' => $unaccepted,
            'pending_changes' => $pendingChanges,
            'can_confirm' => $reasons === [],
            'blocking_reasons' => $reasons,
        ];
    }

    /**
     * Historia 1: Confirma la aceptación formal y completa `aceptacion_formal`.
     */
    public function confirmFormalAcceptance(Project $project, User $actor, ?string $note = null): ProjectClosure
    {
        $this->assertProjectWritable($project);
        $this->assertInClosurePhase($project);

        $status = $this->checklistStatus($project);
        if (! $status['can_confirm']) {
            throw new DomainException(implode(' ', $status['blocking_reasons']));
        }

        $closure = $this->forProject($project);
        $closure->fill([
            'formal_acceptance_confirmed_at' => now()->toIso8601String(),
            'formal_acceptance_confirmed_by' => $actor->name,
            'formal_acceptance_note' => $note !== null && trim($note) !== '' ? trim($note) : null,
        ]);
        $closure->save();

        $this->audit->record(
            'cierre.aceptacion_formal_confirmada',
            $closure,
            [],
            [
                'confirmed_by' => $actor->name,
                'deliverables_count' => $status['deliverables']->count(),
                'note' => $closure->formal_acceptance_note,
            ],
            $actor,
            (string) $project->getKey(),
        );

        $this->phases->completeDeliverable($project, 'aceptacion_formal', $actor);

        return $closure;
    }

    /**
     * Calcula las 4 comparaciones frente a la última línea base para el informe final.
     *
     * @return array{
     *     baseline_version: ?int,
     *     scope: array{planned_items: int, total_deliverables: int, accepted_deliverables: int, tasks_done: int, tasks_total: int},
     *     schedule: array{planned_end_date: ?string, actual_end_date: ?string, pv: float, ev: float, spi: ?float},
     *     cost: array{bac: float, ac: float, variance: float, cpi: ?float},
     *     quality: array{criteria_defined: bool, criteria_evidence: ?string, incidents_total: int, incidents_resolved: int, incidents_open: int, client_incidents: int}
     * }
     */
    public function buildComparisonMetrics(Project $project): array
    {
        $projectId = (string) $project->getKey();
        $baseline = Baseline::where('project_id', $projectId)->orderByDesc('version')->first();

        $deliverables = ClientDeliverable::where('project_id', $projectId)->get();
        $acceptedDeliverables = $deliverables->where('status', 'aceptado')->count();
        $tasks = Task::where('project_id', $projectId)->get();
        $tasksDone = $tasks->where('status', 'hecho')->count();

        $plannedScopeItems = $baseline !== null
            ? count($baseline->wbs_snapshot ?? []) + count($baseline->backlog_snapshot ?? [])
            : WbsItem::where('project_id', $projectId)->count() + BacklogItem::where('project_id', $projectId)->count();

        // Cronograma & EVM
        $cutoff = now();
        $baselineActivities = $baseline !== null ? ($baseline->activities ?? []) : [];
        $pv = 0.0;
        $maxBaselineEnd = null;
        foreach ($baselineActivities as $act) {
            $plannedCost = (float) ($act['planned_cost'] ?? 0.0);
            $endStr = $act['end'] ?? null;
            if ($endStr !== null && $endStr !== '') {
                if ($maxBaselineEnd === null || $endStr > $maxBaselineEnd) {
                    $maxBaselineEnd = (string) $endStr;
                }
                if (Carbon::parse((string) $endStr)->startOfDay()->lte($cutoff->copy()->startOfDay())) {
                    $pv += $plannedCost;
                }
            } else {
                $pv += $plannedCost;
            }
        }
        $pv = round($pv, 2);
        $ev = $this->executionData->earnedValue($project, $cutoff);
        $ac = $this->executionData->actualCost($project, $cutoff);

        $bac = $baseline !== null && (float) $baseline->bac > 0
            ? round((float) $baseline->bac, 2)
            : round((float) $project->budget, 2);

        $spi = $pv > 0 ? round($ev / $pv, 3) : null;
        $cpi = $ac > 0 ? round($ev / $ac, 3) : null;

        $plannedEndDate = $maxBaselineEnd ?? $project->end_date;
        $actualEndDates = $tasks->pluck('actual_end_date')->filter()->sort()->values();
        $actualEndDate = $actualEndDates->isNotEmpty()
            ? (string) $actualEndDates->last()
            : now()->toDateString();

        // Calidad e incidentes
        $incidents = Incident::where('project_id', $projectId)->get();
        $resolvedIncidents = $incidents->whereIn('status', ['resuelto', 'cerrado'])->count();
        $openIncidents = $incidents->whereIn('status', ['abierto', 'en_progreso'])->count();
        $clientIncidents = $incidents->where('reported_by_client', true)->count();

        $planningDeliverables = collect($project->deliverablesFor(Phase::Planificacion))->keyBy('key');
        $qualityDeliverable = $planningDeliverables->get('criterios_calidad');
        $qualityDefined = is_array($qualityDeliverable) && (bool) ($qualityDeliverable['completed'] ?? false);
        $rawEvidence = is_array($qualityDeliverable) ? ($qualityDeliverable['evidence'] ?? null) : null;
        $qualityEvidence = is_string($rawEvidence) && trim($rawEvidence) !== '' ? trim($rawEvidence) : null;
        // Spec 006: si hay criterios de calidad registrados, el informe los resume en lugar del texto de evidencia.
        $criteria = QualityCriterion::where('project_id', $projectId)->get();
        if ($criteria->isNotEmpty()) {
            $qualityEvidence = $criteria->map(fn (QualityCriterion $c) => "{$c->deliverable_name}: {$c->acceptance_criteria}")->implode(' · ');
        }

        return [
            'baseline_version' => $baseline?->version,
            'scope' => [
                'planned_items' => $plannedScopeItems,
                'total_deliverables' => $deliverables->count(),
                'accepted_deliverables' => $acceptedDeliverables,
                'tasks_done' => $tasksDone,
                'tasks_total' => $tasks->count(),
            ],
            'schedule' => [
                'planned_end_date' => $plannedEndDate,
                'actual_end_date' => $actualEndDate,
                'pv' => $pv,
                'ev' => $ev,
                'spi' => $spi,
            ],
            'cost' => [
                'bac' => $bac,
                'ac' => $ac,
                'variance' => round($bac - $ac, 2),
                'cpi' => $cpi,
            ],
            'quality' => [
                'criteria_defined' => $qualityDefined,
                'criteria_evidence' => $qualityEvidence,
                'incidents_total' => $incidents->count(),
                'incidents_resolved' => $resolvedIncidents,
                'incidents_open' => $openIncidents,
                'client_incidents' => $clientIncidents,
            ],
        ];
    }

    /**
     * Historia 2: Genera/actualiza el informe final comparando frente a la última línea base y completa `informe_final`.
     */
    public function generateFinalReport(Project $project, User $actor, string $conclusion): ProjectClosure
    {
        $this->assertProjectWritable($project);
        $this->assertInClosurePhase($project);

        $metrics = $this->buildComparisonMetrics($project);
        $report = array_merge($metrics, [
            'generated_at' => now()->toIso8601String(),
            'generated_by' => $actor->name,
            'conclusion' => trim($conclusion),
        ]);

        $closure = $this->forProject($project);
        $closure->final_report = $report;
        $closure->save();

        $this->audit->record(
            'cierre.informe_final_generado',
            $closure,
            [],
            [
                'baseline_version' => $metrics['baseline_version'],
                'spi' => $metrics['schedule']['spi'],
                'cpi' => $metrics['cost']['cpi'],
            ],
            $actor,
            (string) $project->getKey(),
        );

        $this->phases->completeDeliverable($project, 'informe_final', $actor);

        return $closure;
    }

    /**
     * Genera el binario PDF del informe final para descarga.
     */
    public function renderFinalReportPdf(Project $project): string
    {
        $closure = $this->forProject($project);
        $report = $closure->final_report ?? $this->buildComparisonMetrics($project);

        $spiText = $report['schedule']['spi'] !== null ? number_format((float) $report['schedule']['spi'], 3) : 'No aplica (PV = 0)';
        $cpiText = $report['cost']['cpi'] !== null ? number_format((float) $report['cost']['cpi'], 3) : 'No aplica (AC = 0)';
        $versionText = $report['baseline_version'] !== null ? 'v'.$report['baseline_version'] : 'Sin línea base aprobada';
        $qualityText = $report['quality']['criteria_defined'] ? 'Criterios aprobados en Planificación' : 'Pendientes en Planificación';

        $lines = [
            "Proyecto: {$project->code} - {$project->name}",
            "Estado: {$project->status->label()} | Línea base de referencia: {$versionText}",
            'Fecha de emisión: '.now()->format('d/m/Y H:i'),
            '',
            '1. COMPARACIÓN DE ALCANCE',
            "   - Elementos planificados en línea base (EDT/Backlog): {$report['scope']['planned_items']}",
            "   - Entregables del cliente aceptados: {$report['scope']['accepted_deliverables']} de {$report['scope']['total_deliverables']}",
            "   - Tareas completadas en tablero: {$report['scope']['tasks_done']} de {$report['scope']['tasks_total']}",
            '',
            '2. COMPARACIÓN DE CRONOGRAMA',
            '   - Fecha de fin planificada: '.($report['schedule']['planned_end_date'] ?? 'No definida'),
            '   - Fecha de fin real: '.($report['schedule']['actual_end_date'] ?? 'No definida'),
            '   - Valor Planificado (PV): USD '.number_format((float) $report['schedule']['pv'], 2),
            '   - Valor Ganado (EV): USD '.number_format((float) $report['schedule']['ev'], 2),
            "   - Índice de Desempeño del Cronograma (SPI final): {$spiText}",
            '',
            '3. COMPARACIÓN DE COSTO',
            '   - Presupuesto hasta la conclusión (BAC): USD '.number_format((float) $report['cost']['bac'], 2),
            '   - Costo Real acumulado (AC final): USD '.number_format((float) $report['cost']['ac'], 2),
            '   - Variación final (BAC - AC): USD '.number_format((float) $report['cost']['variance'], 2),
            "   - Índice de Desempeño del Costo (CPI final): {$cpiText}",
            '',
            '4. COMPARACIÓN DE CALIDAD E INCIDENTES',
            "   - Criterios de calidad y aceptación: {$qualityText}",
            "   - Incidentes totales: {$report['quality']['incidents_total']} (Resueltos/Cerrados: {$report['quality']['incidents_resolved']} | Abiertos: {$report['quality']['incidents_open']} | Cliente: {$report['quality']['client_incidents']})",
            '',
            '5. CONCLUSIÓN DEL GERENTE DE PROYECTO',
            '   '.($report['conclusion'] ?? 'Pendiente de redacción por el gerente.'),
        ];

        return $this->pdf->fromLines("INFORME FINAL DE CIERRE - {$project->code}", $lines);
    }

    /**
     * Historia 3: Consolida una lección aprendida al cierre y completa `lecciones_aprendidas`.
     *
     * @param  array<string, mixed>  $data
     */
    public function consolidateLesson(Project $project, array $data, User $actor): ConsolidatedLesson
    {
        $this->assertProjectWritable($project);
        $this->assertInClosurePhase($project);

        $projectId = (string) $project->getKey();
        $lesson = ConsolidatedLesson::create([
            'project_id' => $projectId,
            'project_code' => $project->code,
            'project_name' => $project->name,
            'source_lesson_id' => isset($data['source_lesson_id']) && $data['source_lesson_id'] !== '' ? (string) $data['source_lesson_id'] : null,
            'what_went_well' => trim((string) $data['what_went_well']),
            'what_to_improve' => trim((string) $data['what_to_improve']),
            'recommendation' => trim((string) $data['recommendation']),
            'domain' => (string) $data['domain'],
            'consolidated_by' => $actor->name,
        ]);

        $this->audit->record(
            'cierre.leccion_consolidada',
            $lesson,
            [],
            [
                'domain' => PerformanceDomain::from($lesson->domain)->label(),
                'recommendation' => $lesson->recommendation,
            ],
            $actor,
            $projectId,
        );

        $this->phases->completeDeliverable($project, 'lecciones_aprendidas', $actor);

        return $lesson;
    }

    /**
     * Lee las lecciones en curso registradas durante la spec 008 (si existen) para facilitar su consolidación.
     *
     * @return list<array<string, mixed>>
     */
    public function ongoingLessonsFromControl(string $projectId): array
    {
        try {
            $rows = DB::connection('mongodb')
                ->table('lessons_learned')
                ->where('project_id', $projectId)
                ->get();

            return array_values(array_map(static fn ($row): array => (array) $row, $rows->all()));
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Historia 4 (Paso 1): El gerente solicita el cierre formal del proyecto cuando los 3 entregables están completos.
     */
    public function requestClosure(Project $project, User $actor, ?string $comment = null): ProjectClosure
    {
        $this->assertProjectWritable($project);
        $this->assertInClosurePhase($project);

        $closure = $this->forProject($project);
        if ($closure->closure_status === 'pendiente') {
            throw new DomainException('Ya existe una solicitud de cierre pendiente de aprobación por la PMO.');
        }

        $pending = $project->pendingRequiredDeliverables();
        if ($pending !== []) {
            $names = implode(', ', array_column($pending, 'name'));
            throw new DomainException("No se puede solicitar el cierre: faltan entregables obligatorios ({$names}).");
        }

        $checklist = $this->checklistStatus($project);
        if (! $checklist['can_confirm']) {
            throw new DomainException('No se puede solicitar el cierre: '.implode(' ', $checklist['blocking_reasons']));
        }

        $now = now()->toIso8601String();
        $cleanComment = $comment !== null && trim($comment) !== '' ? trim($comment) : null;

        $closure->fill([
            'closure_status' => 'pendiente',
            'requested_by' => (string) $actor->getKey(),
            'requested_by_name' => $actor->name,
            'requested_at' => $now,
            'request_comment' => $cleanComment,
            'decided_by' => null,
            'decided_by_name' => null,
            'decided_at' => null,
            'decision_comment' => null,
        ]);
        $closure->save();

        $transitions = $project->transitions ?? [];
        $transitions[] = [
            'id' => bin2hex(random_bytes(8)),
            'from' => Phase::Cierre->value,
            'to' => ProjectStatus::Cerrado->value,
            'status' => 'pendiente',
            'requested_by' => (string) $actor->getKey(),
            'requested_by_name' => $actor->name,
            'requested_at' => $now,
            'request_comment' => $cleanComment,
            'decided_by' => null,
            'decided_by_name' => null,
            'decided_at' => null,
            'decision_comment' => null,
        ];
        $project->transitions = $transitions;
        $project->save();

        $this->audit->record(
            'proyecto.cierre_solicitado',
            $project,
            [],
            ['comment' => $cleanComment],
            $actor,
        );

        return $closure;
    }

    /**
     * Historia 4 (Paso 2): El Superadmin aprueba el cierre -> `status = cerrado` y proyecto en solo lectura.
     */
    public function approveClosure(Project $project, User $approver, string $comment): ProjectClosure
    {
        return $this->decideClosure($project, $approver, $comment, true);
    }

    /**
     * El Superadmin rechaza la solicitud de cierre con comentario obligatorio.
     */
    public function rejectClosure(Project $project, User $approver, string $comment): ProjectClosure
    {
        return $this->decideClosure($project, $approver, $comment, false);
    }

    private function decideClosure(Project $project, User $approver, string $comment, bool $approved): ProjectClosure
    {
        $this->assertProjectWritable($project);
        $this->assertInClosurePhase($project);

        if (trim($comment) === '') {
            throw new DomainException('El comentario de la decisión es obligatorio.');
        }

        $closure = $this->forProject($project);
        if ($closure->closure_status !== 'pendiente') {
            throw new DomainException('No hay ninguna solicitud de cierre pendiente de aprobación.');
        }

        if ($approved) {
            if ($project->pendingRequiredDeliverables() !== []) {
                throw new DomainException('No se puede aprobar el cierre: hay entregables obligatorios pendientes.');
            }
            $checklist = $this->checklistStatus($project);
            if (! $checklist['can_confirm']) {
                throw new DomainException('No se puede aprobar el cierre: '.implode(' ', $checklist['blocking_reasons']));
            }
        }

        $now = now()->toIso8601String();
        $cleanComment = trim($comment);

        $closure->fill([
            'closure_status' => $approved ? 'aprobada' : 'rechazada',
            'decided_by' => (string) $approver->getKey(),
            'decided_by_name' => $approver->name,
            'decided_at' => $now,
            'decision_comment' => $cleanComment,
            'closed_at' => $approved ? $now : null,
        ]);
        $closure->save();

        $transitions = $project->transitions ?? [];
        for ($i = count($transitions) - 1; $i >= 0; $i--) {
            if (($transitions[$i]['to'] ?? null) === ProjectStatus::Cerrado->value && ($transitions[$i]['status'] ?? null) === 'pendiente') {
                $transitions[$i] = array_merge($transitions[$i], [
                    'status' => $approved ? 'aprobada' : 'rechazada',
                    'decided_by' => (string) $approver->getKey(),
                    'decided_by_name' => $approver->name,
                    'decided_at' => $now,
                    'decision_comment' => $cleanComment,
                ]);
                break;
            }
        }
        $project->transitions = $transitions;

        if ($approved) {
            $history = $project->phase_history ?? [];
            $history[Phase::Cierre->value] = array_merge($history[Phase::Cierre->value] ?? [], ['completed_at' => $now]);
            $project->phase_history = $history;
            $project->status = ProjectStatus::Cerrado;
        }

        $project->save();

        $this->audit->record(
            $approved ? 'proyecto.cierre_aprobado' : 'proyecto.cierre_rechazado',
            $project,
            ['status' => ProjectStatus::Activo->value],
            ['status' => $project->status->value, 'comment' => $cleanComment],
            $approver,
        );

        return $closure;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function pendingChangeRequests(string $projectId): array
    {
        try {
            $rows = DB::connection('mongodb')
                ->table('change_requests')
                ->where('project_id', $projectId)
                ->where('status', 'pendiente')
                ->get();

            return array_values(array_map(static fn ($row): array => (array) $row, $rows->all()));
        } catch (\Throwable) {
            return [];
        }
    }

    private function assertInClosurePhase(Project $project): void
    {
        if ($project->current_phase !== Phase::Cierre) {
            throw new DomainException('Esta operación solo está disponible cuando el proyecto se encuentra en la fase de Cierre.');
        }
    }

    private function assertProjectWritable(Project $project): void
    {
        if ($project->isReadOnly()) {
            throw new DomainException('El proyecto está cerrado y es de solo lectura.');
        }
    }
}
