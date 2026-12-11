<?php

namespace App\Services;

use App\Models\Baseline;
use App\Models\ClientDeliverable;
use App\Models\DirectCost;
use App\Models\Incident;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskProgressLog;
use App\Models\TeamMember;
use App\Models\TimeEntry;
use App\Models\User;
use Carbon\Carbon;
use DomainException;

class ExecutionService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly PhaseService $phases,
    ) {}

    /**
     * Deriva tareas en el tablero Kanban a partir de las actividades de la línea base vigente.
     */
    public function syncTasksFromBaseline(Project $project, User $actor): int
    {
        $this->assertProjectWritable($project);

        $projectId = (string) $project->getKey();
        $baseline = Baseline::where('project_id', $projectId)
            ->orderByDesc('version')
            ->first();

        if ($baseline === null) {
            throw new DomainException('No existe una línea base aprobada de la cual derivar tareas.');
        }

        $existingActivityIds = Task::where('project_id', $projectId)
            ->get()
            ->pluck('activity_id')
            ->filter()
            ->all();

        $created = 0;
        foreach ($baseline->activities ?? [] as $activity) {
            $activityId = (string) ($activity['id'] ?? '');
            if ($activityId === '' || in_array($activityId, $existingActivityIds, true)) {
                continue;
            }

            $task = Task::create([
                'project_id' => $projectId,
                'activity_id' => $activityId,
                'title' => (string) ($activity['name'] ?? 'Tarea derivada'),
                'status' => 'por_hacer',
                'percent_complete' => 0,
            ]);

            TaskProgressLog::create([
                'project_id' => $projectId,
                'task_id' => (string) $task->getKey(),
                'date' => now()->toDateString(),
                'percent_complete' => 0,
                'recorded_by' => $actor->name,
            ]);

            $created++;
        }

        if ($created > 0) {
            $this->audit->record(
                'ejecucion.tareas_sincronizadas',
                $project,
                [],
                ['created_count' => $created, 'baseline_version' => $baseline->version],
                $actor,
                $projectId,
            );
        }

        return $created;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createTask(Project $project, array $data, User $actor): Task
    {
        $this->assertProjectWritable($project);

        $projectId = (string) $project->getKey();
        $status = (string) ($data['status'] ?? 'por_hacer');
        $percent = isset($data['percent_complete']) ? (int) $data['percent_complete'] : 0;

        [$status, $percent] = $this->resolveStatusAndPercent($status, $percent, false);

        $task = Task::create([
            'project_id' => $projectId,
            'activity_id' => isset($data['activity_id']) && $data['activity_id'] !== '' ? (string) $data['activity_id'] : null,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'status' => $status,
            'responsible' => $data['responsible'] ?? null,
            'percent_complete' => $percent,
        ]);

        TaskProgressLog::create([
            'project_id' => $projectId,
            'task_id' => (string) $task->getKey(),
            'date' => now()->toDateString(),
            'percent_complete' => $percent,
            'recorded_by' => $actor->name,
        ]);

        $this->audit->record(
            'ejecucion.tarea_creada',
            $task,
            [],
            ['title' => $task->title, 'status' => $task->status, 'percent_complete' => $task->percent_complete],
            $actor,
            $projectId,
        );

        $this->syncBoardDeliverable($project, $actor);

        return $task;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateTask(Project $project, Task $task, array $data, User $actor): Task
    {
        $this->assertProjectWritable($project);

        $projectId = (string) $project->getKey();
        $requestedStatus = (string) $data['status'];
        $percentProvided = array_key_exists('percent_complete', $data) && $data['percent_complete'] !== null && $data['percent_complete'] !== '';
        $requestedPercent = $percentProvided ? (int) $data['percent_complete'] : (int) $task->percent_complete;

        // Sacar una tarea de Hecho con el 100 % la devolvería en silencio a Hecho: se explica qué hacer.
        if ($task->status === 'hecho' && $requestedStatus !== 'hecho' && $requestedPercent >= 100) {
            throw new DomainException('Para sacar una tarea de Hecho, baje su avance por debajo del 100 %.');
        }

        [$finalStatus, $finalPercent] = $this->resolveStatusAndPercent($requestedStatus, $requestedPercent, $percentProvided);

        $before = [
            'status' => $task->status,
            'responsible' => $task->responsible,
            'percent_complete' => (int) $task->percent_complete,
            'actual_start_date' => $task->actual_start_date,
            'actual_end_date' => $task->actual_end_date,
        ];

        $percentChanged = $finalPercent !== (int) $task->percent_complete;

        $task->fill([
            'status' => $finalStatus,
            'responsible' => array_key_exists('responsible', $data) ? ($data['responsible'] ?: null) : $task->responsible,
            'percent_complete' => $finalPercent,
            'actual_start_date' => array_key_exists('actual_start_date', $data) ? ($data['actual_start_date'] ?: null) : $task->actual_start_date,
            'actual_end_date' => array_key_exists('actual_end_date', $data) ? ($data['actual_end_date'] ?: null) : $task->actual_end_date,
        ]);
        $task->save();

        if ($percentChanged) {
            $logDate = isset($data['progress_date']) && $data['progress_date'] !== ''
                ? (string) $data['progress_date']
                : now()->toDateString();

            TaskProgressLog::create([
                'project_id' => $projectId,
                'task_id' => (string) $task->getKey(),
                'date' => $logDate,
                'percent_complete' => $finalPercent,
                'recorded_by' => $actor->name,
            ]);
        }

        $after = [
            'status' => $task->status,
            'responsible' => $task->responsible,
            'percent_complete' => (int) $task->percent_complete,
            'actual_start_date' => $task->actual_start_date,
            'actual_end_date' => $task->actual_end_date,
        ];

        [$oldDiff, $newDiff] = $this->audit->diff($before, $after);
        if ($newDiff !== []) {
            $this->audit->record('ejecucion.tarea_actualizada', $task, $oldDiff, $newDiff, $actor, $projectId);
        }

        $this->syncBoardDeliverable($project, $actor);

        return $task;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addTeamMember(Project $project, array $data, User $actor): TeamMember
    {
        $this->assertProjectWritable($project);

        $projectId = (string) $project->getKey();
        $member = TeamMember::create([
            'project_id' => $projectId,
            'name' => $data['name'],
            'role' => $data['role'],
            'hourly_rate' => round((float) $data['hourly_rate'], 2),
        ]);

        $this->audit->record(
            'ejecucion.miembro_agregado',
            $member,
            [],
            ['name' => $member->name, 'role' => $member->role, 'hourly_rate' => $member->hourly_rate],
            $actor,
            $projectId,
        );

        return $member;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordTimeEntry(Project $project, array $data, User $actor): TimeEntry
    {
        $this->assertProjectWritable($project);
        $this->assertNotFutureDate((string) $data['date']);

        $projectId = (string) $project->getKey();
        $task = Task::where('project_id', $projectId)
            ->where('_id', (string) $data['task_id'])
            ->first();
        if ($task === null) {
            throw new DomainException('La tarea seleccionada no pertenece a este proyecto.');
        }

        $member = TeamMember::where('project_id', $projectId)
            ->where('_id', (string) $data['team_member_id'])
            ->first();
        if ($member === null) {
            throw new DomainException('El miembro del equipo seleccionado no pertenece a este proyecto.');
        }

        $hours = round((float) $data['hours'], 2);
        $rate = round((float) $member->hourly_rate, 2);
        $cost = round($hours * $rate, 2);

        $entry = TimeEntry::create([
            'project_id' => $projectId,
            'task_id' => (string) $task->getKey(),
            'team_member_id' => (string) $member->getKey(),
            'date' => (string) $data['date'],
            'hours' => $hours,
            'hourly_rate' => $rate,
            'cost' => $cost,
            'description' => (string) $data['description'],
        ]);

        $this->audit->record(
            'ejecucion.horas_registradas',
            $entry,
            [],
            [
                'task' => $task->title,
                'member' => $member->name,
                'date' => $entry->date,
                'hours' => $hours,
                'cost' => $cost,
            ],
            $actor,
            $projectId,
        );

        $this->syncCostDeliverable($project, $actor);

        return $entry;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordDirectCost(Project $project, array $data, User $actor): DirectCost
    {
        $this->assertProjectWritable($project);
        $this->assertNotFutureDate((string) $data['date']);

        $projectId = (string) $project->getKey();
        $taskId = isset($data['task_id']) && $data['task_id'] !== '' ? (string) $data['task_id'] : null;

        if ($taskId !== null && ! Task::where('project_id', $projectId)->where('_id', $taskId)->exists()) {
            throw new DomainException('La tarea seleccionada no pertenece a este proyecto.');
        }

        $amount = round((float) $data['amount'], 2);

        $directCost = DirectCost::create([
            'project_id' => $projectId,
            'task_id' => $taskId,
            'concept' => (string) $data['concept'],
            'category' => isset($data['category']) && $data['category'] !== '' ? (string) $data['category'] : null,
            'date' => (string) $data['date'],
            'amount' => $amount,
        ]);

        $this->audit->record(
            'ejecucion.costo_directo_registrado',
            $directCost,
            [],
            ['concept' => $directCost->concept, 'date' => $directCost->date, 'amount' => $amount],
            $actor,
            $projectId,
        );

        $this->syncCostDeliverable($project, $actor);

        return $directCost;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createIncident(Project $project, array $data, User $actor): Incident
    {
        $this->assertProjectWritable($project);

        $projectId = (string) $project->getKey();
        $incident = Incident::create([
            'project_id' => $projectId,
            'title' => (string) $data['title'],
            'description' => (string) $data['description'],
            'priority' => (string) $data['priority'],
            'owner' => isset($data['owner']) && $data['owner'] !== '' ? (string) $data['owner'] : null,
            'status' => isset($data['status']) && $data['status'] !== '' ? (string) $data['status'] : 'abierto',
            'resolution' => isset($data['resolution']) && $data['resolution'] !== '' ? (string) $data['resolution'] : null,
            'reported_by_client' => (bool) ($data['reported_by_client'] ?? false),
        ]);

        $this->audit->record(
            'ejecucion.incidente_creado',
            $incident,
            [],
            [
                'title' => $incident->title,
                'priority' => $incident->priority,
                'status' => $incident->status,
                'reported_by_client' => $incident->reported_by_client,
            ],
            $actor,
            $projectId,
        );

        return $incident;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateIncident(Project $project, Incident $incident, array $data, User $actor): Incident
    {
        $this->assertProjectWritable($project);

        $projectId = (string) $project->getKey();
        $before = [
            'priority' => $incident->priority,
            'owner' => $incident->owner,
            'status' => $incident->status,
            'resolution' => $incident->resolution,
            'reported_by_client' => (bool) $incident->reported_by_client,
        ];

        $incident->fill([
            'priority' => (string) $data['priority'],
            'owner' => isset($data['owner']) && $data['owner'] !== '' ? (string) $data['owner'] : null,
            'status' => (string) $data['status'],
            'resolution' => isset($data['resolution']) && $data['resolution'] !== '' ? (string) $data['resolution'] : null,
            'reported_by_client' => (bool) ($data['reported_by_client'] ?? false),
        ]);
        $incident->save();

        $after = [
            'priority' => $incident->priority,
            'owner' => $incident->owner,
            'status' => $incident->status,
            'resolution' => $incident->resolution,
            'reported_by_client' => (bool) $incident->reported_by_client,
        ];

        [$oldDiff, $newDiff] = $this->audit->diff($before, $after);
        if ($newDiff !== []) {
            $this->audit->record('ejecucion.incidente_actualizado', $incident, $oldDiff, $newDiff, $actor, $projectId);
        }

        return $incident;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createClientDeliverable(Project $project, array $data, User $actor): ClientDeliverable
    {
        $this->assertProjectWritable($project);

        $projectId = (string) $project->getKey();
        $deliverable = ClientDeliverable::create([
            'project_id' => $projectId,
            'scope_ref_type' => isset($data['scope_ref_type']) && $data['scope_ref_type'] !== '' ? (string) $data['scope_ref_type'] : null,
            'scope_ref_id' => isset($data['scope_ref_id']) && $data['scope_ref_id'] !== '' ? (string) $data['scope_ref_id'] : null,
            'name' => (string) $data['name'],
            'description' => isset($data['description']) && $data['description'] !== '' ? (string) $data['description'] : null,
            'status' => 'en_trabajo',
        ]);

        $this->audit->record(
            'ejecucion.entregable_cliente_creado',
            $deliverable,
            [],
            ['name' => $deliverable->name, 'status' => $deliverable->status],
            $actor,
            $projectId,
        );

        return $deliverable;
    }

    public function presentClientDeliverable(Project $project, ClientDeliverable $deliverable, User $actor): ClientDeliverable
    {
        $this->assertProjectWritable($project);

        if ($deliverable->status === 'aceptado') {
            throw new DomainException('Este entregable ya fue aceptado por el cliente.');
        }

        $projectId = (string) $project->getKey();
        $oldStatus = $deliverable->status;

        $deliverable->fill([
            'status' => 'en_revision_cliente',
            'presented_at' => now()->toDateString(),
        ]);
        $deliverable->save();

        $this->audit->record(
            'ejecucion.entregable_presentado',
            $deliverable,
            ['status' => $oldStatus],
            ['status' => 'en_revision_cliente', 'presented_at' => $deliverable->presented_at],
            $actor,
            $projectId,
        );

        $this->phases->completeDeliverable($project, 'entregables_presentados', $actor);

        return $deliverable;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function acceptClientDeliverable(Project $project, ClientDeliverable $deliverable, array $data, User $actor): ClientDeliverable
    {
        $this->assertProjectWritable($project);

        if ($deliverable->status !== 'en_revision_cliente') {
            throw new DomainException('El entregable debe estar en revisión del cliente antes de registrar su aceptación.');
        }

        $projectId = (string) $project->getKey();
        $deliverable->fill([
            'status' => 'aceptado',
            'reviewed_by' => (string) $data['reviewed_by'],
            'reviewed_at' => (string) $data['reviewed_at'],
            'review_comment' => isset($data['review_comment']) && $data['review_comment'] !== '' ? (string) $data['review_comment'] : null,
        ]);
        $deliverable->save();

        $this->audit->record(
            'ejecucion.entregable_aceptado',
            $deliverable,
            ['status' => 'en_revision_cliente'],
            [
                'status' => 'aceptado',
                'reviewed_by' => $deliverable->reviewed_by,
                'reviewed_at' => $deliverable->reviewed_at,
                'review_comment' => $deliverable->review_comment,
            ],
            $actor,
            $projectId,
        );

        return $deliverable;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function rejectClientDeliverable(Project $project, ClientDeliverable $deliverable, array $data, User $actor): ClientDeliverable
    {
        $this->assertProjectWritable($project);

        if ($deliverable->status !== 'en_revision_cliente') {
            throw new DomainException('El entregable debe estar en revisión del cliente para registrar un rechazo.');
        }

        $projectId = (string) $project->getKey();
        $reason = (string) $data['rejection_reason'];
        $reviewer = isset($data['reviewed_by']) && $data['reviewed_by'] !== '' ? (string) $data['reviewed_by'] : $actor->name;
        $reviewedAt = isset($data['reviewed_at']) && $data['reviewed_at'] !== '' ? (string) $data['reviewed_at'] : now()->toDateString();

        $deliverable->fill([
            'status' => 'en_trabajo',
            'reviewed_by' => $reviewer,
            'reviewed_at' => $reviewedAt,
            'last_rejection_reason' => $reason,
        ]);
        $deliverable->save();

        $this->audit->record(
            'ejecucion.entregable_rechazado',
            $deliverable,
            ['status' => 'en_revision_cliente'],
            [
                'status' => 'en_trabajo',
                'reviewed_by' => $reviewer,
                'reviewed_at' => $reviewedAt,
                'rejection_reason' => $reason,
            ],
            $actor,
            $projectId,
        );

        return $deliverable;
    }

    /**
     * @return array{0: string, 1: int}
     */
    private function resolveStatusAndPercent(string $status, int $percent, bool $percentExplicitlyProvided): array
    {
        if ($status === 'hecho' && $percentExplicitlyProvided && $percent < 100) {
            throw new DomainException('Una tarea en estado Hecho no puede tener menos del 100 % de avance.');
        }

        if ($percent >= 100 || $status === 'hecho') {
            return ['hecho', 100];
        }

        return [$status, max(0, $percent)];
    }

    private function syncBoardDeliverable(Project $project, User $actor): void
    {
        $projectId = (string) $project->getKey();
        $hasActiveOrDone = Task::where('project_id', $projectId)
            ->whereIn('status', ['en_curso', 'hecho'])
            ->exists();

        if ($hasActiveOrDone) {
            $this->phases->completeDeliverable($project, 'tablero_tareas', $actor);
        }
    }

    private function syncCostDeliverable(Project $project, User $actor): void
    {
        $projectId = (string) $project->getKey();
        $hasCostData = TimeEntry::where('project_id', $projectId)->exists()
            || DirectCost::where('project_id', $projectId)->exists();

        if ($hasCostData) {
            $this->phases->completeDeliverable($project, 'registro_horas_costos', $actor);
        }
    }

    private function assertNotFutureDate(string $date): void
    {
        if (Carbon::parse($date)->startOfDay()->gt(now()->startOfDay())) {
            throw new DomainException('No se pueden registrar horas ni costos con fecha futura.');
        }
    }

    private function assertProjectWritable(Project $project): void
    {
        if ($project->isReadOnly()) {
            throw new DomainException('El proyecto está cerrado y es de solo lectura.');
        }
    }
}
