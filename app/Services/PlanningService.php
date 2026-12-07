<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\BacklogItem;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\User;
use App\Models\WbsItem;
use DomainException;

class PlanningService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly PhaseService $phases,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveApproach(Project $project, array $data, User $actor): ProjectPlan
    {
        $this->assertProjectWritable($project);

        $projectId = (string) $project->getKey();
        $plan = ProjectPlan::where('project_id', $projectId)->first();

        if ($plan === null) {
            $plan = ProjectPlan::create([
                'project_id' => $projectId,
                'approach' => $data['approach'],
                'justification' => $data['justification'],
            ]);

            $this->audit->record(
                'planificacion.enfoque_guardado',
                $plan,
                [],
                ['approach' => $plan->approach, 'justification' => $plan->justification],
                $actor,
                $projectId,
            );
        } else {
            $before = ['approach' => $plan->approach, 'justification' => $plan->justification];
            $plan->fill([
                'approach' => $data['approach'],
                'justification' => $data['justification'],
            ]);
            $plan->save();

            [$oldDiff, $newDiff] = $this->audit->diff($before, ['approach' => $plan->approach, 'justification' => $plan->justification]);
            if ($newDiff !== []) {
                $this->audit->record('planificacion.enfoque_actualizado', $plan, $oldDiff, $newDiff, $actor, $projectId);
            }
        }

        $this->phases->completeDeliverable($project, 'enfoque_desarrollo', $actor, "Enfoque: {$plan->approachLabel()}");

        return $plan;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createWbsItem(Project $project, array $data, User $actor): WbsItem
    {
        $this->assertProjectWritable($project);

        $projectId = (string) $project->getKey();
        $code = trim((string) $data['code']);

        if (WbsItem::where('project_id', $projectId)->where('code', $code)->exists()) {
            throw new DomainException("Ya existe un elemento EDT con el código {$code} en este proyecto.");
        }

        $parentCode = null;
        if (str_contains($code, '.')) {
            $parts = explode('.', $code);
            array_pop($parts);
            $parentCode = implode('.', $parts);

            if (! WbsItem::where('project_id', $projectId)->where('code', $parentCode)->exists()) {
                throw new DomainException("Debe registrar primero el elemento padre {$parentCode} antes de crear {$code}.");
            }
        }

        $item = WbsItem::create([
            'project_id' => $projectId,
            'code' => $code,
            'parent_code' => $parentCode,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'deliverable_description' => $data['deliverable_description'],
        ]);

        $this->audit->record(
            'planificacion.edt_creada',
            $item,
            [],
            ['code' => $item->code, 'name' => $item->name],
            $actor,
            $projectId,
        );

        $this->syncScopeDeliverable($project, $actor);

        return $item;
    }

    public function deleteWbsItem(Project $project, WbsItem $item, User $actor): void
    {
        $this->assertProjectWritable($project);

        $projectId = (string) $project->getKey();
        $prefix = $item->code.'.';
        $hasChildren = WbsItem::where('project_id', $projectId)
            ->get()
            ->contains(fn (WbsItem $candidate) => str_starts_with($candidate->code, $prefix));

        if ($hasChildren) {
            throw new DomainException("No se puede eliminar {$item->code} mientras tenga subpaquetes hijos.");
        }

        $snapshot = ['code' => $item->code, 'name' => $item->name];
        $item->delete();

        $this->audit->record('planificacion.edt_eliminada', $item, $snapshot, [], $actor, $projectId);
        $this->syncScopeDeliverable($project, $actor);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createBacklogItem(Project $project, array $data, User $actor): BacklogItem
    {
        $this->assertProjectWritable($project);

        $projectId = (string) $project->getKey();
        $code = trim((string) $data['code']);

        if (BacklogItem::where('project_id', $projectId)->where('code', $code)->exists()) {
            throw new DomainException("Ya existe una historia de backlog con el código {$code}.");
        }

        $nextOrder = (int) BacklogItem::where('project_id', $projectId)->count() + 1;

        $item = BacklogItem::create([
            'project_id' => $projectId,
            'code' => $code,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'priority' => $data['priority'],
            'story_points' => (int) $data['story_points'],
            'order' => isset($data['order']) ? (int) $data['order'] : $nextOrder,
        ]);

        $this->audit->record(
            'planificacion.backlog_creado',
            $item,
            [],
            ['code' => $item->code, 'title' => $item->title, 'story_points' => $item->story_points],
            $actor,
            $projectId,
        );

        $this->syncScopeDeliverable($project, $actor);

        return $item;
    }

    public function deleteBacklogItem(Project $project, BacklogItem $item, User $actor): void
    {
        $this->assertProjectWritable($project);

        $projectId = (string) $project->getKey();
        $snapshot = ['code' => $item->code, 'title' => $item->title];
        $item->delete();

        $this->audit->record('planificacion.backlog_eliminado', $item, $snapshot, [], $actor, $projectId);
        $this->syncScopeDeliverable($project, $actor);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createActivity(Project $project, array $data, User $actor): Activity
    {
        $this->assertProjectWritable($project);

        $projectId = (string) $project->getKey();
        [$refType, $refId] = $this->resolveScopeReference($projectId, $data['scope_ref'] ?? null);
        $predecessors = $this->normalizePredecessors($projectId, $data['predecessor_ids'] ?? [], null);
        $isMilestone = (bool) ($data['is_milestone'] ?? false);

        $activity = Activity::create([
            'project_id' => $projectId,
            'scope_ref_type' => $refType,
            'scope_ref_id' => $refId,
            'name' => $data['name'],
            'responsible' => $data['responsible'],
            'start_date' => $data['start_date'],
            'end_date' => $isMilestone ? $data['start_date'] : $data['end_date'],
            'is_milestone' => $isMilestone,
            'predecessor_ids' => $predecessors,
        ]);

        $this->audit->record(
            'planificacion.actividad_creada',
            $activity,
            [],
            ['name' => $activity->name, 'start_date' => $activity->start_date, 'end_date' => $activity->end_date],
            $actor,
            $projectId,
        );

        $this->phases->completeDeliverable($project, 'cronograma', $actor);

        return $activity;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateActivity(Project $project, Activity $activity, array $data, User $actor): Activity
    {
        $this->assertProjectWritable($project);

        $projectId = (string) $project->getKey();
        $activityId = (string) $activity->getKey();
        [$refType, $refId] = $this->resolveScopeReference($projectId, $data['scope_ref'] ?? null);
        $predecessors = $this->normalizePredecessors($projectId, $data['predecessor_ids'] ?? [], $activityId);

        $this->assertNoDependencyCycle($projectId, $activityId, $predecessors);

        $isMilestone = (bool) ($data['is_milestone'] ?? false);
        $before = [
            'name' => $activity->name,
            'responsible' => $activity->responsible,
            'start_date' => $activity->start_date,
            'end_date' => $activity->end_date,
            'is_milestone' => $activity->is_milestone,
            'predecessor_ids' => $activity->predecessor_ids ?? [],
        ];

        $activity->fill([
            'scope_ref_type' => $refType,
            'scope_ref_id' => $refId,
            'name' => $data['name'],
            'responsible' => $data['responsible'],
            'start_date' => $data['start_date'],
            'end_date' => $isMilestone ? $data['start_date'] : $data['end_date'],
            'is_milestone' => $isMilestone,
            'predecessor_ids' => $predecessors,
        ]);
        $activity->save();

        $after = [
            'name' => $activity->name,
            'responsible' => $activity->responsible,
            'start_date' => $activity->start_date,
            'end_date' => $activity->end_date,
            'is_milestone' => $activity->is_milestone,
            'predecessor_ids' => $activity->predecessor_ids ?? [],
        ];

        [$oldDiff, $newDiff] = $this->audit->diff($before, $after);
        if ($newDiff !== []) {
            $this->audit->record('planificacion.actividad_actualizada', $activity, $oldDiff, $newDiff, $actor, $projectId);
        }

        return $activity;
    }

    public function deleteActivity(Project $project, Activity $activity, User $actor): void
    {
        $this->assertProjectWritable($project);

        $projectId = (string) $project->getKey();
        $deletedId = (string) $activity->getKey();
        $snapshot = ['name' => $activity->name];
        $activity->delete();

        // Limpiar referencias en sucesoras del mismo proyecto
        Activity::where('project_id', $projectId)->get()->each(function (Activity $other) use ($deletedId): void {
            $preds = $other->predecessor_ids ?? [];
            if (in_array($deletedId, $preds, true)) {
                $other->predecessor_ids = array_values(array_filter($preds, fn (string $id) => $id !== $deletedId));
                $other->save();
            }
        });

        $this->audit->record('planificacion.actividad_eliminada', $activity, $snapshot, [], $actor, $projectId);

        if (Activity::where('project_id', $projectId)->count() === 0) {
            $this->phases->reopenDeliverable($project, 'cronograma', $actor);
        }
    }

    private function syncScopeDeliverable(Project $project, User $actor): void
    {
        $projectId = (string) $project->getKey();
        $total = WbsItem::where('project_id', $projectId)->count() + BacklogItem::where('project_id', $projectId)->count();

        if ($total > 0) {
            $this->phases->completeDeliverable($project, 'edt_backlog', $actor);
        } else {
            $this->phases->reopenDeliverable($project, 'edt_backlog', $actor);
        }
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function resolveScopeReference(string $projectId, mixed $rawRef): array
    {
        if (! is_string($rawRef) || $rawRef === '' || ! str_contains($rawRef, ':')) {
            return [null, null];
        }

        [$type, $id] = explode(':', $rawRef, 2);

        if ($type === 'wbs' && WbsItem::where('project_id', $projectId)->where('_id', $id)->exists()) {
            return ['wbs', $id];
        }

        if ($type === 'backlog' && BacklogItem::where('project_id', $projectId)->where('_id', $id)->exists()) {
            return ['backlog', $id];
        }

        throw new DomainException('La referencia de EDT o backlog seleccionada no pertenece a este proyecto.');
    }

    /**
     * @param  array<int, mixed>  $rawIds
     * @return array<int, string>
     */
    private function normalizePredecessors(string $projectId, array $rawIds, ?string $selfId): array
    {
        $ids = array_values(array_unique(array_filter(array_map('strval', $rawIds), fn (string $v) => $v !== '')));

        if ($selfId !== null && in_array($selfId, $ids, true)) {
            throw new DomainException('No se puede guardar la actividad porque una actividad no puede depender de sí misma (ciclo).');
        }

        if ($ids === []) {
            return [];
        }

        $validIds = Activity::where('project_id', $projectId)
            ->get()
            ->map(fn (Activity $a) => (string) $a->getKey())
            ->all();

        foreach ($ids as $id) {
            if (! in_array($id, $validIds, true)) {
                throw new DomainException('Una de las actividades predecesoras seleccionadas no pertenece a este proyecto.');
            }
        }

        return $ids;
    }

    /**
     * Verifica mediante DFS que el grafo de dependencias Fin-Inicio siga siendo un DAG sin ciclos.
     *
     * @param  array<int, string>  $candidatePredecessors
     */
    private function assertNoDependencyCycle(string $projectId, string $targetActivityId, array $candidatePredecessors): void
    {
        /** @var array<string, array<int, string>> $adjacency */
        $adjacency = [];

        Activity::where('project_id', $projectId)->get()->each(function (Activity $act) use (&$adjacency, $targetActivityId, $candidatePredecessors): void {
            $id = (string) $act->getKey();
            $preds = $id === $targetActivityId ? $candidatePredecessors : ($act->predecessor_ids ?? []);
            foreach ($preds as $predId) {
                $adjacency[$predId][] = $id;
            }
        });

        // Si desde $targetActivityId se puede alcanzar $targetActivityId siguiendo sucesoras, existe un ciclo
        $visited = [];
        $stack = [$targetActivityId];

        while ($stack !== []) {
            $current = array_pop($stack);
            foreach ($adjacency[$current] ?? [] as $next) {
                if ($next === $targetActivityId) {
                    throw new DomainException('No se puede guardar la actividad porque las dependencias forman un ciclo.');
                }
                if (! isset($visited[$next])) {
                    $visited[$next] = true;
                    $stack[] = $next;
                }
            }
        }
    }

    private function assertProjectWritable(Project $project): void
    {
        if ($project->isReadOnly()) {
            throw new DomainException('El proyecto está cerrado y es de solo lectura.');
        }
    }
}
