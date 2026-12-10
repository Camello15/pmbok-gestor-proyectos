<?php

namespace App\Services;

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Activity;
use App\Models\Baseline;
use App\Models\ChangeRequest;
use App\Models\ClientDeliverable;
use App\Models\EvmSnapshot;
use App\Models\Incident;
use App\Models\KpiDefinition;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\Risk;
use App\Models\SponsorSurvey;
use App\Models\Task;
use App\Models\TaskProgressLog;
use App\Models\TeamChange;
use App\Models\Training;
use App\Models\User;
use Illuminate\Support\Carbon;

class ScorecardService
{
    public function __construct(private readonly PhaseService $phases) {}

    /**
     * Calcula los indicadores operativos del CMI para un proyecto.
     *
     * @return array{
     *     phase: Phase,
     *     days_in_phase: int,
     *     required_deliverables: array{total: int, completed: int, pending: int},
     *     lifecycle: array{completed_phases: int, total_phases: int},
     *     pending_transition: ?array<string, mixed>,
     *     health: array{color: string, reasons: list<string>},
     *     cmi_signals: array<string, array<string, mixed>>
     * }
     */
    public function projectKpis(Project $project): array
    {
        $requiredDeliverables = $this->requiredDeliverableCounts($project);
        $progress = $this->phases->progress($project);
        $completedPhases = array_filter(
            $progress,
            static fn (array $phase): bool => $phase['state'] === 'completada',
        );

        return [
            'phase' => $project->current_phase,
            'days_in_phase' => $project->daysInCurrentPhase(),
            'required_deliverables' => $requiredDeliverables,
            'lifecycle' => [
                'completed_phases' => count($completedPhases),
                'total_phases' => count($progress),
            ],
            'pending_transition' => $project->pendingTransition(),
            'health' => $this->health($project),
            'cmi_signals' => $this->cmiSignals($project),
        ];
    }

    /** @param array<string, array<string, mixed>> $signals
     * @return array<string, array<string, mixed>>
     */
    private function applyConfiguredSemaphores(array $signals): array
    {
        $definitions = KpiDefinition::all()->keyBy('code');

        foreach ($signals as $perspective => &$indicators) {
            foreach ($indicators as $code => $value) {
                if (str_ends_with($code, '_status') || ! is_numeric($value)) {
                    continue;
                }
                $definition = $definitions->get($code);
                if ($definition === null || $definition->perspective !== $perspective) {
                    continue;
                }

                $status = $this->configuredSemaphore((float) $value, $definition->sense, $definition->thresholds ?? null);
                if ($status !== null) {
                    $indicators[$code.'_status'] = $status;
                }
            }
        }
        unset($indicators);

        $satisfactionDefinition = $definitions->get('satisfaccion_sponsor');
        if ($satisfactionDefinition !== null && $satisfactionDefinition->perspective === 'clientes_interesados') {
            $signals['clientes_interesados']['encuestas_sponsor'] = array_map(function (array $reading) use ($satisfactionDefinition): array {
                $reading['status'] = $this->configuredSemaphore((float) $reading['rating'], $satisfactionDefinition->sense, $satisfactionDefinition->thresholds ?? null);

                return $reading;
            }, $signals['clientes_interesados']['encuestas_sponsor']->all());
        }

        return $signals;
    }

    /** @param array<string, mixed>|null $thresholds */
    private function configuredSemaphore(float $value, string $sense, ?array $thresholds): ?string
    {
        if (! is_finite($value) || ! in_array($sense, ['mas_es_mejor', 'menos_es_mejor'], true) || $thresholds === null) {
            return null;
        }
        foreach (['green', 'yellow', 'red'] as $color) {
            if (! isset($thresholds[$color]) || ! is_numeric($thresholds[$color]) || ! is_finite((float) $thresholds[$color])) {
                return null;
            }
            $thresholds[$color] = (float) $thresholds[$color];
        }

        $green = $thresholds['green'];
        $yellow = $thresholds['yellow'];
        $red = $thresholds['red'];
        if ($sense === 'mas_es_mejor') {
            if (! ($green > $yellow && $yellow >= $red)) {
                return null;
            }

            return $value >= $green ? 'verde' : ($value >= $yellow ? 'amarillo' : 'rojo');
        }
        if (! ($green < $yellow && $yellow <= $red)) {
            return null;
        }

        return $value <= $green ? 'verde' : ($value <= $yellow ? 'amarillo' : 'rojo');
    }

    /** Returns source-backed aggregates; undefined period/score rules are deliberately not inferred. */
    private function cmiSignals(Project $project): array
    {
        $id = (string) $project->getKey();
        $latest = EvmSnapshot::where('project_id', $id)->orderByDesc('cutoff_date')->orderByDesc('created_at')->first();
        $evm = $latest === null ? [] : ($latest->indicators ?? []);
        $pv = (float) ($latest?->inputs['pv'] ?? 0);
        $ac = (float) ($latest?->inputs['ac'] ?? 0);
        $presentedDeliverables = ClientDeliverable::where('project_id', $id)->whereNotNull('presented_at')->count();
        $acceptedDeliverables = ClientDeliverable::where('project_id', $id)->whereNotNull('presented_at')->where('status', 'aceptado')->count();
        $surveys = SponsorSurvey::where('project_id', $id)->orderByDesc('recorded_at')->get();
        $milestones = Activity::where('project_id', $id)
            ->whereIn('_id', $surveys->pluck('activity_id')->unique()->all())
            ->get();
        $milestoneNames = [];
        foreach ($milestones as $milestone) {
            $milestoneNames[(string) $milestone->getKey()] = $milestone->name;
        }
        $surveyReadings = $surveys->map(fn (SponsorSurvey $survey): array => [
            'milestone' => $milestoneNames[(string) $survey->activity_id] ?? 'Hito',
            'rating' => (int) $survey->rating,
            'recorded_at' => $survey->recorded_at,
        ])->values();
        $cutoffDate = $latest?->cutoff_date?->toDateString();
        $baseline = $latest === null ? null : Baseline::where('_id', $latest->baseline_id)
            ->where('project_id', $id)
            ->where('version', (int) $latest->baseline_version)
            ->first();
        $baselineMilestones = collect($baseline === null ? [] : $baseline->activities)
            ->filter(fn (array $activity): bool => (bool) ($activity['milestone'] ?? false))
            ->keyBy(fn (array $activity): string => (string) ($activity['id'] ?? ''));
        $milestoneProgress = $this->milestoneProgress($project, $cutoffDate, $baselineMilestones->all());

        $signals = [
            'financiera' => [
                'cpi' => $evm['cpi'] ?? null,
                'cpi_status' => $evm['cpi_status'] ?? null,
                'ac' => $evm['ac'] ?? null,
                'desviacion_ac_pv' => $pv === 0.0 ? null : ($ac - $pv) / $pv,
                'eac' => $evm['eac'] ?? null,
                'bac' => $evm['bac'] ?? null,
                'vac' => $evm['vac'] ?? null,
            ],
            'clientes_interesados' => [
                'entregables_aceptados' => $acceptedDeliverables,
                'entregables_presentados' => $presentedDeliverables,
                'porcentaje_entregables_aceptados' => $presentedDeliverables === 0 ? null : $acceptedDeliverables / $presentedDeliverables * 100,
                'entregables_total' => ClientDeliverable::where('project_id', $id)->count(),
                'incidentes_abiertos_cliente' => Incident::where('project_id', $id)->where('reported_by_client', true)->whereIn('status', ['abierto', 'en_progreso'])->count(),
                'encuestas_sponsor' => $surveyReadings,
            ],
            'procesos_internos' => [
                'spi' => $evm['spi'] ?? null,
                'spi_status' => $evm['spi_status'] ?? null,
                'hitos' => $milestoneProgress['items'],
                'hitos_no_iniciados' => $milestoneProgress['not_started'],
                'hitos_en_curso' => $milestoneProgress['in_progress'],
                'hitos_completados_con_evidencia' => $milestoneProgress['completed'],
                'porcentaje_hitos_a_tiempo' => $milestoneProgress['on_time_percentage'],
                'porcentaje_hitos_a_tiempo_disponible' => $milestoneProgress['on_time_percentage'] !== null,
                'hitos_a_tiempo' => $milestoneProgress['on_time_count'],
                'hitos_evaluables_a_fecha_corte' => $milestoneProgress['due_count'],
                'fecha_corte_hitos' => $cutoffDate,
                'porcentaje_hitos_a_tiempo_motivo' => $milestoneProgress['on_time_percentage'] === null ? 'No existe informe EVM con fecha de corte o no hay hitos con fecha planificada vencida a ese corte.' : null,
                'cambios_aprobados' => ChangeRequest::where('project_id', $id)->where('status', 'aprobada')->count(),
                'cambios_rechazados' => ChangeRequest::where('project_id', $id)->where('status', 'rechazada')->count(),
                'riesgos_altos_abiertos' => Risk::where('project_id', $id)->where('severity_level', 'alta')->where('status', 'abierto')->count(),
            ],
            'aprendizaje_crecimiento' => [
                'lecciones_registradas' => LessonLearned::where('project_id', $id)->count(),
                // Suma en PHP: tolera registros antiguos guardados como cadena, que el $sum de MongoDB ignora.
                'horas_capacitacion' => (float) Training::where('project_id', $id)->get(['hours'])->sum(static fn (Training $training): float => (float) $training->getAttribute('hours')),
                'bajas_registradas' => TeamChange::where('project_id', $id)->where('change_type', 'baja')->count(),
                'rotacion_porcentaje' => null,
                'rotacion_disponible' => false,
                'rotacion_motivo_no_disponible' => 'Faltan fecha de alta de cada miembro, periodo de cálculo y regla para el tamaño medio del equipo.',
            ],
        ];

        return $this->applyConfiguredSemaphores($signals);
    }

    /** @return array{items: list<array<string, mixed>>, not_started: int, in_progress: int, completed: int, due_count: int, on_time_count: int, on_time_percentage: ?float} */
    private function milestoneProgress(Project $project, ?string $cutoffDate, array $baselineMilestones): array
    {
        $projectId = (string) $project->getKey();
        $milestones = Activity::where('project_id', $projectId)->where('is_milestone', true)->orderBy('name')->get();
        $items = [];
        $notStarted = 0;
        $inProgress = 0;
        $completed = 0;
        $dueCount = 0;
        $onTimeCount = 0;

        foreach ($milestones as $milestone) {
            $tasks = Task::where('project_id', $projectId)->where('activity_id', (string) $milestone->getKey())->get();
            $baselineMilestone = $baselineMilestones[(string) $milestone->getKey()] ?? null;
            $plannedEndValue = is_array($baselineMilestone) ? ($baselineMilestone['end'] ?? null) : null;
            $plannedEnd = $plannedEndValue === null ? null : Carbon::parse($plannedEndValue)->toDateString();
            $isDue = $cutoffDate !== null && $plannedEnd !== null && $plannedEnd <= $cutoffDate;
            if ($isDue) {
                $dueCount++;
            }

            // 007 derives one task per baseline activity. If the source contains duplicates,
            // do not invent how multiple task dates combine into one milestone date.
            $task = $tasks->count() === 1 ? $tasks->first() : null;
            $actualEnd = $task?->actual_end_date;
            $progressAtCutoff = $task !== null && $cutoffDate !== null
                ? TaskProgressLog::where('project_id', $projectId)
                    ->where('task_id', (string) $task->getKey())
                    ->where('date', '<=', $cutoffDate)
                    ->orderByDesc('date')
                    ->first()
                : null;
            $hasCompletionEvidence = $task !== null
                && $actualEnd !== null
                && $cutoffDate !== null
                && Carbon::parse($actualEnd)->toDateString() <= $cutoffDate
                && ($progressAtCutoff !== null ? (int) $progressAtCutoff->percent_complete : -1) === 100;
            $onTime = $isDue && $hasCompletionEvidence && Carbon::parse($actualEnd)->toDateString() <= $plannedEnd;
            if ($onTime) {
                $onTimeCount++;
            }

            $completedAfterCutoff = $task?->status === 'hecho'
                && (int) $task->percent_complete === 100
                && $actualEnd !== null
                && $cutoffDate !== null
                && Carbon::parse($actualEnd)->toDateString() > $cutoffDate;
            $completionWithoutDate = $task !== null
                && $task->status === 'hecho'
                && (int) $task->percent_complete === 100
                && $actualEnd === null;
            $startedByCutoff = $task !== null && (
                ($progressAtCutoff !== null && (int) $progressAtCutoff->percent_complete > 0)
                || ($task->actual_start_date !== null && ($cutoffDate === null || $task->actual_start_date <= $cutoffDate))
            );

            if ($hasCompletionEvidence) {
                $state = 'completado_con_evidencia';
                $completed++;
            } elseif ($completionWithoutDate) {
                $state = 'cierre_sin_fecha_real';
                $inProgress++;
            } elseif ($completedAfterCutoff) {
                $state = 'cierre_posterior_al_corte';
                $inProgress++;
            } elseif (! $startedByCutoff) {
                $state = 'no_iniciado';
                $notStarted++;
            } else {
                $state = 'en_curso';
                $inProgress++;
            }

            $items[] = [
                'activity_id' => (string) $milestone->getKey(),
                'name' => $milestone->name,
                'planned_end_date' => $plannedEnd,
                'state' => $state,
                'task_count' => $tasks->count(),
                'completion_evidence' => $hasCompletionEvidence,
                'due_at_cutoff' => $isDue,
                'on_time_at_cutoff' => $isDue ? $onTime : null,
            ];
        }

        return [
            'items' => $items,
            'not_started' => $notStarted,
            'in_progress' => $inProgress,
            'completed' => $completed,
            'due_count' => $dueCount,
            'on_time_count' => $onTimeCount,
            'on_time_percentage' => $dueCount === 0 ? null : $onTimeCount / $dueCount * 100,
        ];
    }

    /**
     * Agrega los indicadores de salud y portafolio de los proyectos visibles para el usuario.
     *
     * @return array{
     *     total_projects: int,
     *     projects_by_status: array<string, int>,
     *     projects_by_phase: array<string, int>,
     *     projects_by_manager: list<array{manager_id: string, manager_name: ?string, total: int}>,
     *     projects_with_alerts: list<array{project: Project, health: array{color: string, reasons: list<string>}}>,
     *     pending_approvals: array<int, Project>,
     *     cmi_projects: list<array{project: Project, health: array{color: string, reasons: list<string>}, signals: array<string, array<string, mixed>>, availability: array<string, array{available: int, total: int, missing: list<string>}>}>,
     *     cmi_ranked_projects: list<array{project: Project, score: float, rank: int, score_coverage: array<string, array{applicable: int, total: int}>}>,
     *     cmi_financial_totals: array{bac: ?float, bac_projects: int, ac: ?float, ac_projects: int, portfolio_projects: int}
     * }
     */
    public function portfolioKpis(User $user): array
    {
        $projects = Project::visibleTo($user)->with('manager')->orderBy('name')->get();

        $projectsByStatus = [];
        foreach (ProjectStatus::cases() as $status) {
            $projectsByStatus[$status->value] = 0;
        }

        $projectsByPhase = [];
        foreach (Phase::cases() as $phase) {
            $projectsByPhase[$phase->value] = 0;
        }

        $projectsByManager = [];
        $projectsWithAlerts = [];
        $pendingApprovals = [];
        $cmiProjects = [];
        $bacTotal = 0.0;
        $bacProjects = 0;
        $acTotal = 0.0;
        $acProjects = 0;

        foreach ($projects as $project) {
            $kpis = $this->projectKpis($project);
            $health = $kpis['health'];
            $bac = $kpis['cmi_signals']['financiera']['bac'];
            if (is_int($bac) || is_float($bac)) {
                $bacTotal += $bac;
                $bacProjects++;
            }
            $ac = $kpis['cmi_signals']['financiera']['ac'];
            if (is_int($ac) || is_float($ac)) {
                $acTotal += $ac;
                $acProjects++;
            }
            $cmiProjects[] = [
                'project' => $project,
                'health' => $health,
                'signals' => $kpis['cmi_signals'],
                'availability' => $this->signalAvailability($kpis['cmi_signals']),
            ];
            $projectsByStatus[$project->status->value]++;
            $projectsByPhase[$kpis['phase']->value]++;

            $managerId = (string) $project->manager_id;
            if (! isset($projectsByManager[$managerId])) {
                $projectsByManager[$managerId] = [
                    'manager_id' => $managerId,
                    'manager_name' => $project->manager?->name,
                    'total' => 0,
                ];
            }
            $projectsByManager[$managerId]['total']++;

            if (in_array($health['color'], ['rojo', 'amarillo'], true)) {
                $projectsWithAlerts[] = [
                    'project' => $project,
                    'health' => $health,
                ];
            }

            if ($user->isSuperadmin() && $kpis['pending_transition'] !== null) {
                $pendingApprovals[] = $project;
            }
        }

        ksort($projectsByManager);

        $rankedProjects = array_values(array_filter(array_map(function (array $item): ?array {
            $score = $this->portfolioHealthScore($item['signals']);
            if ($score['score'] === null) {
                return null;
            }

            return ['project' => $item['project'], 'score' => $score['score'], 'score_coverage' => $score['coverage']];
        }, $cmiProjects)));
        usort($rankedProjects, static fn (array $a, array $b): int => ($b['score'] <=> $a['score']) ?: strcasecmp((string) $a['project']->name, (string) $b['project']->name));
        foreach ($rankedProjects as $index => &$rankedProject) {
            $rankedProject['rank'] = $index + 1;
        }
        unset($rankedProject);

        return [
            'total_projects' => $projects->count(),
            'projects_by_status' => $projectsByStatus,
            'projects_by_phase' => $projectsByPhase,
            'projects_by_manager' => array_values($projectsByManager),
            'projects_with_alerts' => $projectsWithAlerts,
            'pending_approvals' => $pendingApprovals,
            'cmi_projects' => $cmiProjects,
            'cmi_ranked_projects' => $rankedProjects,
            'cmi_financial_totals' => [
                'bac' => $bacProjects === 0 ? null : $bacTotal,
                'bac_projects' => $bacProjects,
                'ac' => $acProjects === 0 ? null : $acTotal,
                'ac_projects' => $acProjects,
                'portfolio_projects' => $projects->count(),
            ],
        ];
    }

    /** @param array<string, array<string, mixed>> $signals
     * @return array{score: ?float, coverage: array<string, array{applicable: int, total: int}>}
     */
    private function portfolioHealthScore(array $signals): array
    {
        $indicators = [
            'financiera' => ['cpi', 'desviacion_ac_pv', 'eac', 'bac', 'vac'],
            'clientes_interesados' => ['porcentaje_entregables_aceptados', 'incidentes_abiertos_cliente', 'encuestas_sponsor'],
            'procesos_internos' => ['spi', 'porcentaje_hitos_a_tiempo', 'cambios_aprobados', 'cambios_rechazados', 'riesgos_altos_abiertos'],
            'aprendizaje_crecimiento' => ['lecciones_registradas', 'horas_capacitacion', 'rotacion_porcentaje'],
        ];
        $points = ['verde' => 100.0, 'amarillo' => 50.0, 'rojo' => 0.0];
        $coverage = [];
        $perspectiveScores = [];
        $hasEveryPerspective = true;

        foreach ($indicators as $perspective => $codes) {
            $scores = [];
            foreach ($codes as $code) {
                if ($code === 'encuestas_sponsor') {
                    $readings = $signals[$perspective][$code] ?? [];
                    if (count($readings) === 1) {
                        $status = $readings[0]['status'] ?? null;
                        if (is_string($status) && array_key_exists($status, $points)) {
                            $scores[] = $points[$status];
                        }
                    }

                    continue;
                }
                $status = $signals[$perspective][$code.'_status'] ?? null;
                if (is_string($status) && array_key_exists($status, $points)) {
                    $scores[] = $points[$status];
                }
            }
            $coverage[$perspective] = ['applicable' => count($scores), 'total' => count($codes)];
            if ($scores === []) {
                $hasEveryPerspective = false;

                continue;
            }
            $perspectiveScores[] = array_sum($scores) / count($scores);
        }

        if (! $hasEveryPerspective) {
            return ['score' => null, 'coverage' => $coverage];
        }

        return ['score' => array_sum($perspectiveScores) * 0.25, 'coverage' => $coverage];
    }

    /** @param array<string, array<string, mixed>> $signals
     * @return array<string, array{available: int, total: int, missing: list<string>}>
     */
    private function signalAvailability(array $signals): array
    {
        $metrics = [
            'financiera' => ['cpi', 'desviacion_ac_pv', 'eac', 'bac', 'vac'],
            'clientes_interesados' => ['porcentaje_entregables_aceptados', 'incidentes_abiertos_cliente', 'encuestas_sponsor'],
            'procesos_internos' => ['spi', 'porcentaje_hitos_a_tiempo', 'cambios_aprobados', 'cambios_rechazados', 'riesgos_altos_abiertos'],
            'aprendizaje_crecimiento' => ['lecciones_registradas', 'horas_capacitacion', 'rotacion_porcentaje'],
        ];
        $availability = [];

        foreach ($metrics as $perspective => $names) {
            $missing = [];
            foreach ($names as $name) {
                $value = $signals[$perspective][$name] ?? null;
                if ($value === null || (is_countable($value) && count($value) === 0)) {
                    $missing[] = $name;
                }
            }
            $availability[$perspective] = [
                'available' => count($names) - count($missing),
                'total' => count($names),
                'missing' => $missing,
            ];
        }

        return $availability;
    }

    /**
     * @return array{color: string, reasons: list<string>}
     */
    public function health(Project $project): array
    {
        $daysInPhase = $project->daysInCurrentPhase();
        $redReasons = [];

        if ($daysInPhase > 60) {
            $redReasons[] = "Rojo: {$daysInPhase} días en {$project->current_phase->label()}";
        }

        if ($this->hasRecentRejection($project)) {
            $redReasons[] = 'Rojo: solicitud de paso de fase rechazada recientemente';
        }

        if ($this->isEndDateOverdue($project)) {
            $redReasons[] = 'Rojo: fecha prevista de finalización vencida';
        }

        if ($redReasons !== []) {
            return ['color' => 'rojo', 'reasons' => $redReasons];
        }

        $yellowReasons = [];
        if ($daysInPhase > 30) {
            $yellowReasons[] = "Amarillo: {$daysInPhase} días en {$project->current_phase->label()}";
        }

        $required = $this->requiredDeliverableCounts($project);
        if (
            $daysInPhase >= 15
            && $required['total'] > 0
            && $required['completed'] / $required['total'] < 0.5
        ) {
            $yellowReasons[] = 'Amarillo: menos del 50 % de los entregables obligatorios completados';
        }

        if ($project->status === ProjectStatus::Suspendido) {
            $yellowReasons[] = 'Amarillo: proyecto suspendido';
        }

        return [
            'color' => $yellowReasons === [] ? 'verde' : 'amarillo',
            'reasons' => $yellowReasons,
        ];
    }

    /** @return array{total: int, completed: int, pending: int} */
    private function requiredDeliverableCounts(Project $project): array
    {
        $required = array_values(array_filter(
            $project->deliverablesFor($project->current_phase),
            static fn (array $deliverable): bool => $deliverable['required'],
        ));
        $completed = array_filter(
            $required,
            static fn (array $deliverable): bool => $deliverable['completed'],
        );
        $total = count($required);
        $completedCount = count($completed);

        return [
            'total' => $total,
            'completed' => $completedCount,
            'pending' => $total - $completedCount,
        ];
    }

    private function hasRecentRejection(Project $project): bool
    {
        $cutoff = now()->subDays(7);

        foreach ($project->transitions ?? [] as $transition) {
            if ($transition['status'] !== 'rechazada' || empty($transition['decided_at'])) {
                continue;
            }

            if (Carbon::parse($transition['decided_at'])->greaterThanOrEqualTo($cutoff)) {
                return true;
            }
        }

        return false;
    }

    private function isEndDateOverdue(Project $project): bool
    {
        if ($project->end_date === null) {
            return false;
        }

        return Carbon::parse($project->end_date, config('app.timezone'))
            ->startOfDay()
            ->lessThan(now()->startOfDay());
    }
}
