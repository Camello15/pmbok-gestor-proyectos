<?php

namespace App\Services;

use App\Models\Baseline;
use App\Models\DirectCost;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskProgressLog;
use App\Models\TimeEntry;
use Carbon\CarbonInterface;

/**
 * Contrato de datos de Ejecución consumido por la spec 008 (EVM).
 */
class ExecutionDataService
{
    public function actualCost(Project $project, CarbonInterface $cutoff): float
    {
        $projectId = (string) $project->getKey();
        $cutoffDate = $cutoff->toDateString();

        $laborCost = 0.0;
        TimeEntry::where('project_id', $projectId)
            ->where('date', '<=', $cutoffDate)
            ->get()
            ->each(function (TimeEntry $entry) use (&$laborCost): void {
                $laborCost += (float) $entry->cost;
            });

        $directCost = 0.0;
        DirectCost::where('project_id', $projectId)
            ->where('date', '<=', $cutoffDate)
            ->get()
            ->each(function (DirectCost $cost) use (&$directCost): void {
                $directCost += (float) $cost->amount;
            });

        return round($laborCost + $directCost, 2);
    }

    public function earnedValue(Project $project, CarbonInterface $cutoff): float
    {
        $projectId = (string) $project->getKey();
        $baseline = Baseline::where('project_id', $projectId)
            ->orderByDesc('version')
            ->first();

        if ($baseline === null) {
            return 0.0;
        }

        /** @var array<string, float> $plannedByActivity */
        $plannedByActivity = [];
        foreach ($baseline->activities ?? [] as $activity) {
            if (isset($activity['id'])) {
                $plannedByActivity[(string) $activity['id']] = (float) ($activity['planned_cost'] ?? 0.0);
            }
        }

        if ($plannedByActivity === []) {
            return 0.0;
        }

        $cutoffDate = $cutoff->toDateString();
        $ev = 0.0;

        $tasks = Task::where('project_id', $projectId)->get();
        foreach ($tasks as $task) {
            if ($task->activity_id === null || ! isset($plannedByActivity[$task->activity_id])) {
                continue;
            }

            $taskId = (string) $task->getKey();
            $plannedCost = $plannedByActivity[$task->activity_id];

            $latestLog = TaskProgressLog::where('task_id', $taskId)
                ->where('date', '<=', $cutoffDate)
                ->orderByDesc('date')
                ->orderByDesc('_id')
                ->first();

            if ($latestLog !== null) {
                $percent = (int) $latestLog->percent_complete;
            } elseif (! TaskProgressLog::where('task_id', $taskId)->exists()) {
                $createdDate = $task->created_at?->toDateString();
                $percent = ($createdDate === null || $createdDate <= $cutoffDate) ? (int) $task->percent_complete : 0;
            } else {
                $percent = 0;
            }

            $ev += ($percent / 100.0) * $plannedCost;
        }

        return round($ev, 2);
    }
}
