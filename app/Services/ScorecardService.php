<?php

namespace App\Services;

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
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
     *     health: array{color: string, reasons: list<string>}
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
     *     pending_approvals: array<int, Project>
     * }
     */
    public function portfolioKpis(User $user): array
    {
        $projects = Project::visibleTo($user)->with('manager')->get();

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

        foreach ($projects as $project) {
            $kpis = $this->projectKpis($project);
            $health = $kpis['health'];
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

        return [
            'total_projects' => $projects->count(),
            'projects_by_status' => $projectsByStatus,
            'projects_by_phase' => $projectsByPhase,
            'projects_by_manager' => array_values($projectsByManager),
            'projects_with_alerts' => $projectsWithAlerts,
            'pending_approvals' => $pendingApprovals,
        ];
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
