<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\BacklogItem;
use App\Models\Baseline;
use App\Models\BudgetItem;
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

    public function hasApprovedBaseline(Project $project): bool
    {
        return Baseline::where('project_id', (string) $project->getKey())->exists();
    }

    public function latestBaseline(Project $project): ?Baseline
    {
        return Baseline::where('project_id', (string) $project->getKey())
            ->orderByDesc('version')
            ->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveApproach(Project $project, array $data, User $actor): ProjectPlan
    {
        $this->assertBaselineUnlocked($project);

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
        $this->assertBaselineUnlocked($project);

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

        $this->audit->record('planificacion.edt_creada', $item, [], ['code' => $item->code, 'name' => $item->name], $actor, $projectId);
        $this->syncScopeDeliverable($project, $actor);

        return $item;
    }

    public function deleteWbsItem(Project $project, WbsItem $item, User $actor): void
    {
        $this->assertBaselineUnlocked($project);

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
        $this->assertBaselineUnlocked($project);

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
        $this->assertBaselineUnlocked($project);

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
        $this->assertBaselineUnlocked($project);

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
        $this->assertBaselineUnlocked($project);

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
        $this->assertBaselineUnlocked($project);

        $projectId = (string) $project->getKey();
        $deletedId = (string) $activity->getKey();
        $snapshot = ['name' => $activity->name];
        $activity->delete();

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

    /**
     * @param  array<string, mixed>  $data
     */
    public function createBudgetItem(Project $project, array $data, User $actor): BudgetItem
    {
        $this->assertBaselineUnlocked($project);

        $projectId = (string) $project->getKey();
        $activityId = isset($data['activity_id']) && $data['activity_id'] !== '' ? (string) $data['activity_id'] : null;
        $wbsItemId = isset($data['wbs_item_id']) && $data['wbs_item_id'] !== '' ? (string) $data['wbs_item_id'] : null;

        if ($activityId !== null && ! Activity::where('project_id', $projectId)->where('_id', $activityId)->exists()) {
            throw new DomainException('La actividad seleccionada no pertenece a este proyecto.');
        }

        if ($wbsItemId !== null && ! WbsItem::where('project_id', $projectId)->where('_id', $wbsItemId)->exists()) {
            throw new DomainException('El paquete EDT seleccionado no pertenece a este proyecto.');
        }

        $item = BudgetItem::create([
            'project_id' => $projectId,
            'category' => $data['category'],
            'description' => $data['description'],
            'activity_id' => $activityId,
            'wbs_item_id' => $wbsItemId,
            'month' => $data['month'],
            'amount' => round((float) $data['amount'], 2),
        ]);

        $this->audit->record(
            'planificacion.presupuesto_creado',
            $item,
            [],
            ['category' => $item->category, 'month' => $item->month, 'amount' => $item->amount],
            $actor,
            $projectId,
        );

        $this->phases->completeDeliverable($project, 'presupuesto', $actor);

        return $item;
    }

    public function deleteBudgetItem(Project $project, BudgetItem $item, User $actor): void
    {
        $this->assertBaselineUnlocked($project);

        $projectId = (string) $project->getKey();
        $snapshot = ['description' => $item->description, 'month' => $item->month, 'amount' => $item->amount];
        $item->delete();

        $this->audit->record('planificacion.presupuesto_eliminado', $item, $snapshot, [], $actor, $projectId);

        if (BudgetItem::where('project_id', $projectId)->count() === 0) {
            $this->phases->reopenDeliverable($project, 'presupuesto', $actor);
        }
    }

    /**
     * @return array{bac: float, by_month: array<string, float>}
     */
    public function budgetSummary(Project $project): array
    {
        $items = BudgetItem::where('project_id', (string) $project->getKey())->get();
        $bac = 0.0;
        /** @var array<string, float> $byMonth */
        $byMonth = [];

        foreach ($items as $item) {
            $amount = round((float) $item->amount, 2);
            $bac = round($bac + $amount, 2);
            $byMonth[$item->month] = round(($byMonth[$item->month] ?? 0.0) + $amount, 2);
        }

        ksort($byMonth);

        return ['bac' => $bac, 'by_month' => $byMonth];
    }

    public function approveBaseline(Project $project, string $reason, User $actor): Baseline
    {
        $this->assertProjectWritable($project);

        $projectId = (string) $project->getKey();
        $activities = Activity::where('project_id', $projectId)->orderBy('start_date')->get();
        $budgetItems = BudgetItem::where('project_id', $projectId)->get();

        if ($activities->isEmpty() || $budgetItems->isEmpty()) {
            throw new DomainException('Debe registrar al menos una actividad en el cronograma y una partida presupuestaria antes de aprobar las líneas base.');
        }

        $summary = $this->budgetSummary($project);

        /** @var array<string, float> $costByActivity */
        $costByActivity = [];
        foreach ($budgetItems as $item) {
            if ($item->activity_id !== null) {
                $costByActivity[$item->activity_id] = round(($costByActivity[$item->activity_id] ?? 0.0) + (float) $item->amount, 2);
            }
        }

        $activitySnapshots = $activities->map(function (Activity $act) use ($costByActivity): array {
            $id = (string) $act->getKey();

            return [
                'id' => $id,
                'name' => $act->name,
                'start' => $act->start_date,
                'end' => $act->end_date,
                'planned_cost' => $costByActivity[$id] ?? 0.0,
                'milestone' => (bool) $act->is_milestone,
            ];
        })->values()->all();

        $wbsSnapshot = WbsItem::where('project_id', $projectId)->get()->map(fn (WbsItem $w): array => [
            'id' => (string) $w->getKey(),
            'code' => $w->code,
            'name' => $w->name,
            'deliverable_description' => $w->deliverable_description,
        ])->values()->all();

        $backlogSnapshot = BacklogItem::where('project_id', $projectId)->orderBy('order')->get()->map(fn (BacklogItem $b): array => [
            'id' => (string) $b->getKey(),
            'code' => $b->code,
            'title' => $b->title,
            'priority' => $b->priority,
            'story_points' => $b->story_points,
        ])->values()->all();

        $nextVersion = ((int) Baseline::where('project_id', $projectId)->max('version')) + 1;

        $baseline = Baseline::create([
            'project_id' => $projectId,
            'version' => $nextVersion,
            'approved_at' => now()->toIso8601String(),
            'approved_by' => $actor->name,
            'reason' => $reason,
            'bac' => $summary['bac'],
            'wbs_snapshot' => $wbsSnapshot,
            'backlog_snapshot' => $backlogSnapshot,
            'activities' => $activitySnapshots,
            'planned_value_by_month' => $summary['by_month'],
        ]);

        $this->audit->record(
            'planificacion.lineas_base_aprobadas',
            $baseline,
            [],
            ['version' => $baseline->version, 'bac' => $baseline->bac, 'reason' => $reason],
            $actor,
            $projectId,
        );

        $this->phases->completeDeliverable($project, 'lineas_base', $actor, "Línea base v{$nextVersion} aprobada (BAC: {$summary['bac']})");

        return $baseline;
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

    private function assertBaselineUnlocked(Project $project): void
    {
        $this->assertProjectWritable($project);

        if ($this->hasApprovedBaseline($project)) {
            throw new DomainException('Las líneas base ya están aprobadas y congeladas. Para modificar alcance, cronograma o presupuesto debes registrar una solicitud de cambio.');
        }
    }

    private function assertProjectWritable(Project $project): void
    {
        if ($project->isReadOnly()) {
            throw new DomainException('El proyecto está cerrado y es de solo lectura.');
        }
    }
}
