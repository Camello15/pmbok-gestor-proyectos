<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\AuditLog;
use App\Models\Baseline;
use App\Models\BudgetItem;
use App\Models\ChangeRequest;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Throwable;

class ChangeRequestService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly PhaseService $phases,
        private readonly PlanningService $planning,
    ) {}

    public function hasBaseline(Project $project): bool
    {
        return Baseline::where('project_id', (string) $project->getKey())->exists();
    }

    public function latestBaseline(Project $project): ?Baseline
    {
        return $this->planning->latestBaseline($project);
    }

    /** @return Collection<int, ChangeRequest> */
    public function forProject(Project $project): Collection
    {
        return ChangeRequest::where('project_id', (string) $project->getKey())
            ->orderByDesc('created_at')
            ->get();
    }

    /** @param array<string, mixed> $data */
    public function create(Project $project, array $data, User $actor): ChangeRequest
    {
        $this->assertProjectWritable($project);

        if (! $this->hasBaseline($project)) {
            throw new DomainException('El proyecto debe tener una línea base aprobada para solicitar un cambio.');
        }

        if ($data['type'] === 'alcance') {
            $this->assertScopeRequest($data['scope_change'] ?? null);
        } elseif (isset($data['scope_change'])) {
            throw new DomainException('Los datos de alcance solo se admiten en solicitudes de tipo alcance.');
        }

        $request = ChangeRequest::create([
            'project_id' => (string) $project->getKey(),
            'description' => $data['description'],
            'justification' => $data['justification'],
            'type' => $data['type'],
            'impact_days' => $data['impact_days'],
            'impact_cost' => $data['impact_cost'],
            'affected_deliverables' => $data['affected_deliverables'] ?? [],
            'scope_change' => $data['scope_change'] ?? null,
            'status' => ChangeRequest::STATUS_PENDING,
        ]);

        $this->audit->record(
            'seguimiento.solicitud_cambio_creada',
            $request,
            [],
            $request->only([
                'description', 'justification', 'type', 'impact_days', 'impact_cost', 'affected_deliverables', 'scope_change', 'status',
            ]),
            $actor,
            (string) $project->getKey(),
        );

        return $request;
    }

    public function approve(Project $project, ChangeRequest $request, User $approver, string $comment): ChangeRequest
    {
        $this->assertDecisionAllowed($project, $request, $approver);
        $request->refresh();

        if ($request->status === ChangeRequest::STATUS_REJECTED) {
            throw new DomainException('Una solicitud rechazada no se puede aprobar.');
        }
        if ($request->status === ChangeRequest::STATUS_APPROVED) {
            $this->releaseProjectLock($project, (string) $request->getKey(), (string) $request->apply_token);
            throw new DomainException('La solicitud ya fue aplicada y aprobada.');
        }
        if ($request->status === ChangeRequest::STATUS_PENDING) {
            $this->prepareBaselinePayload($project, $request, $approver);
        } elseif ($request->status !== ChangeRequest::STATUS_APPLYING) {
            throw new DomainException('El estado de la solicitud no permite aprobarla.');
        }

        $token = $this->claimRequestForApplication($project, $request, $approver, $comment);
        $this->acquireProjectLock($project, $request, $token);
        $request->refresh();

        try {
            $newBaseline = Baseline::where('project_id', (string) $project->getKey())
                ->where('change_request_id', (string) $request->getKey())
                ->first();

            if ($newBaseline === null) {
                $baseline = $this->planning->latestBaseline($project);
                if ($baseline === null) {
                    throw new DomainException('No existe una línea base vigente para aplicar el cambio.');
                }
                $payload = $this->prepareBaselinePayload($project, $request, $approver, $baseline);
                try {
                    $newBaseline = Baseline::forceCreate($payload);
                } catch (Throwable $exception) {
                    $newBaseline = Baseline::where('project_id', (string) $project->getKey())
                        ->where('change_request_id', (string) $request->getKey())
                        ->first();
                    if ($newBaseline === null) {
                        throw $exception;
                    }
                }
            }

            $version = (int) $newBaseline->version;
            $request->fill([
                'decision_comment' => $comment,
                'rejection_reason' => null,
                'applied_baseline_id' => (string) $newBaseline->getKey(),
                'applied_baseline_version' => $version,
            ]);
            $request->save();

            $this->recordOnce(
                'seguimiento.baseline_n_mas_1_creada',
                $newBaseline,
                ['baseline_version' => $version - 1],
                [
                    'baseline_id' => (string) $newBaseline->getKey(),
                    'baseline_version' => $version,
                    'change_request_id' => (string) $request->getKey(),
                    'impact_days' => (int) $request->impact_days,
                    'impact_cost' => round((float) $request->impact_cost, 2),
                    'affected_deliverables' => $request->affected_deliverables,
                    'scope_change' => $request->scope_change,
                ],
                $approver,
                (string) $project->getKey(),
            );
            $this->recordOnce(
                'seguimiento.solicitud_cambio_aprobada',
                $request,
                ['status' => ChangeRequest::STATUS_PENDING],
                [
                    'status' => ChangeRequest::STATUS_APPROVED,
                    'comment' => $comment,
                    'baseline_id' => (string) $newBaseline->getKey(),
                    'baseline_version' => $version,
                    'change_request_id' => (string) $request->getKey(),
                ],
                $approver,
                (string) $project->getKey(),
            );

            $this->phases->completeDeliverable($project, 'control_cambios', $approver, "Solicitud aplicada a baseline v{$version}.");

            $updated = ChangeRequest::where('_id', (string) $request->getKey())
                ->where('status', ChangeRequest::STATUS_APPLYING)
                ->where('apply_token', $token)
                ->update(['status' => ChangeRequest::STATUS_APPROVED, 'decided_at' => now()]);
            if ($updated !== 1) {
                $request->refresh();
                if ($request->status !== ChangeRequest::STATUS_APPROVED) {
                    throw new DomainException('La solicitud perdió su bloqueo de aplicación; puede reintentarse para recuperar el proceso.');
                }
            }

            $this->releaseProjectLock($project, (string) $request->getKey(), $token);

            return $request->refresh();
        } catch (Throwable $exception) {
            // La solicitud y el lock quedan en estado recuperable; un reintento
            // reutiliza la baseline identificada por change_request_id.
            throw $exception;
        }
    }

    public function reject(Project $project, ChangeRequest $request, User $approver, string $reason): ChangeRequest
    {
        $this->assertDecisionAllowed($project, $request, $approver);
        $request->refresh();
        if ($request->status === ChangeRequest::STATUS_APPLYING) {
            throw new DomainException('La solicitud se está aplicando y no puede rechazarse ahora. Reintente o recupere primero la aprobación.');
        }
        if ($request->status === ChangeRequest::STATUS_PENDING) {
            $updated = ChangeRequest::where('_id', (string) $request->getKey())
                ->where('project_id', (string) $project->getKey())
                ->where('status', ChangeRequest::STATUS_PENDING)
                ->update([
                    'status' => ChangeRequest::STATUS_REJECTED,
                    'decision_comment' => null,
                    'rejection_reason' => $reason,
                    'decided_at' => now(),
                ]);
            if ($updated !== 1) {
                $request->refresh();
                throw new DomainException('La solicitud ya fue resuelta por otra operación.');
            }
            $request->refresh();
        } elseif ($request->status !== ChangeRequest::STATUS_REJECTED || $request->rejection_reason !== $reason) {
            throw new DomainException('Solo se pueden rechazar solicitudes pendientes.');
        }

        $this->recordOnce(
            'seguimiento.solicitud_cambio_rechazada',
            $request,
            ['status' => ChangeRequest::STATUS_PENDING],
            ['status' => ChangeRequest::STATUS_REJECTED, 'reason' => $request->rejection_reason, 'change_request_id' => (string) $request->getKey()],
            $approver,
            (string) $project->getKey(),
        );
        $this->phases->completeDeliverable($project, 'control_cambios', $approver, 'Solicitud de cambio rechazada.');

        return $request;
    }

    private function assertDecisionAllowed(Project $project, ChangeRequest $request, User $approver): void
    {
        if (! $approver->isSuperadmin()) {
            throw new DomainException('Solo el Superadmin puede resolver solicitudes de cambio.');
        }

        if ((string) $request->project_id !== (string) $project->getKey()) {
            throw new DomainException('La solicitud de cambio no pertenece a este proyecto.');
        }

        $this->assertProjectWritable($project);
    }

    private function assertScopeRequest(mixed $scope): void
    {
        if (! is_array($scope)
            || ! in_array($scope['operation'] ?? null, ['add', 'remove', 'replace'], true)
            || ! in_array($scope['kind'] ?? null, ['wbs', 'backlog'], true)) {
            throw new DomainException('La solicitud de alcance requiere operación add/remove/replace y tipo WBS/backlog explícitos.');
        }
        $needsTarget = in_array($scope['operation'], ['remove', 'replace'], true);
        $needsItem = in_array($scope['operation'], ['add', 'replace'], true);
        if ($needsTarget !== isset($scope['target_ref']) || $needsItem !== is_array($scope['new_item'] ?? null)) {
            throw new DomainException('Los datos de destino y nuevo entregable no corresponden a la operación de alcance.');
        }
    }

    /** @return array<string, mixed> */
    private function prepareBaselinePayload(Project $project, ChangeRequest $request, User $approver, ?Baseline $baseline = null): array
    {
        $baseline ??= $this->planning->latestBaseline($project);
        if ($baseline === null) {
            throw new DomainException('No existe una línea base vigente para aplicar el cambio.');
        }

        if ((float) $request->impact_days < 0 || (float) $request->impact_cost < 0) {
            throw new DomainException('Los impactos de días y costo no pueden ser negativos.');
        }
        if ($request->type === 'alcance') {
            $this->assertScopeRequest($request->scope_change);
        }
        if ($request->type === 'cronograma' && (float) $request->impact_days <= 0) {
            throw new DomainException('Una solicitud de cronograma debe tener un impacto de días positivo.');
        }
        if ($request->type === 'costo' && (float) $request->impact_cost <= 0) {
            throw new DomainException('Una solicitud de costo debe tener un impacto de costo positivo.');
        }

        $activities = $baseline->activities ?? [];
        if ((float) $request->impact_days > 0) {
            if (($request->affected_deliverables ?? []) === []) {
                throw new DomainException('El impacto de días requiere actividades afectadas identificadas por nombre exacto.');
            }
            foreach ($request->affected_deliverables as $target) {
                $matches = array_keys(array_filter($activities, static fn (array $activity): bool => (string) ($activity['name'] ?? '') === $target));
                if (count($matches) !== 1) {
                    throw new DomainException("La actividad afectada '{$target}' no coincide de forma única con la línea base vigente.");
                }
                $index = $matches[0];
                $activities[$index]['end'] = CarbonImmutable::parse($activities[$index]['end'])
                    ->addDays((int) $request->impact_days)
                    ->toDateString();
            }
        }

        $wbs = $baseline->wbs_snapshot ?? [];
        $backlog = $baseline->backlog_snapshot ?? [];
        if ($request->type === 'alcance') {
            [$wbs, $backlog] = $this->applyScopeChange($project, $request, $wbs, $backlog);
        }

        $version = ((int) Baseline::where('project_id', (string) $project->getKey())->max('version')) + 1;
        $costImpact = round((float) $request->impact_cost, 2);
        $monthlyValues = $baseline->planned_value_by_month ?? [];
        if ($costImpact > 0) {
            $month = now()->format('Y-m');
            $monthlyValues[$month] = round((float) ($monthlyValues[$month] ?? 0.0) + $costImpact, 2);
            ksort($monthlyValues);
        }

        return [
            'project_id' => (string) $project->getKey(),
            'version' => $version,
            'approved_at' => now()->toIso8601String(),
            'approved_by' => $approver->name,
            'reason' => "Solicitud {$request->getKey()} aplicada: {$request->description}",
            'bac' => round((float) $baseline->bac + $costImpact, 2),
            'wbs_snapshot' => $wbs,
            'backlog_snapshot' => $backlog,
            'activities' => $activities,
            'planned_value_by_month' => $monthlyValues,
            'change_request_id' => (string) $request->getKey(),
            'scope_change' => $request->scope_change,
            'applied_impacts' => [
                'impact_days' => (int) $request->impact_days,
                'impact_cost' => $costImpact,
                'affected_deliverables' => $request->affected_deliverables ?? [],
            ],
        ];
    }

    /** @param array<int, array<string, mixed>> $wbs @param array<int, array<string, mixed>> $backlog
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, array<string, mixed>>}
     */
    private function applyScopeChange(Project $project, ChangeRequest $request, array $wbs, array $backlog): array
    {
        $scope = $request->scope_change ?? [];
        $kind = $scope['kind'];
        $operation = $scope['operation'];
        $projectPlan = ProjectPlan::where('project_id', (string) $project->getKey())->first();
        if ($projectPlan !== null && (($kind === 'wbs' && ! $projectPlan->usesWbs()) || ($kind === 'backlog' && ! $projectPlan->usesBacklog()))) {
            throw new DomainException("El enfoque de desarrollo del proyecto no utiliza el tipo de alcance '{$kind}'.");
        }
        $items = $kind === 'wbs' ? $wbs : $backlog;
        $targetIndex = null;
        $target = null;

        if (in_array($operation, ['remove', 'replace'], true)) {
            [$targetKind, $targetId] = array_pad(explode(':', (string) $scope['target_ref'], 2), 2, null);
            if ($targetKind !== $kind || $targetId === null) {
                throw new DomainException('El entregable objetivo debe pertenecer al tipo seleccionado.');
            }
            $matches = array_keys(array_filter($items, static fn (array $item): bool => (string) ($item['id'] ?? '') === $targetId));
            if (count($matches) !== 1) {
                throw new DomainException('El entregable que se quiere retirar o sustituir no existe de forma única en la baseline vigente.');
            }
            $targetIndex = $matches[0];
            $target = $items[$targetIndex];
            $this->assertScopeItemUnreferenced($project, $kind, $target, $wbs);
        }

        if (in_array($operation, ['add', 'replace'], true)) {
            $newItem = $this->makeScopeItem($request, $kind, $scope['new_item'], $target);
            $this->assertNoDuplicateScopeCode($items, (string) $newItem['code'], $targetIndex);
            if ($kind === 'wbs') {
                $parentCode = str_contains($newItem['code'], '.') ? substr($newItem['code'], 0, strrpos($newItem['code'], '.')) : null;
                if ($parentCode !== null && ! collect($items)->contains(fn (array $item): bool => ($item['code'] ?? null) === $parentCode && ($targetIndex === null || $item !== $target))) {
                    throw new DomainException("Debe existir el elemento WBS padre {$parentCode} en la baseline vigente.");
                }
            }
            if ($operation === 'replace') {
                array_splice($items, (int) $targetIndex, 1, [$newItem]);
            } else {
                $items[] = $newItem;
            }
        } elseif ($operation === 'remove') {
            array_splice($items, (int) $targetIndex, 1);
        }

        return $kind === 'wbs' ? [$items, $backlog] : [$wbs, $items];
    }

    /** @param array<string, mixed> $input @param array<string, mixed>|null $target @return array<string, mixed> */
    private function makeScopeItem(ChangeRequest $request, string $kind, array $input, ?array $target): array
    {
        $id = 'scope-'.(string) $request->getKey();
        if ($kind === 'wbs') {
            $code = trim((string) $input['code']);
            if (! preg_match('/^\d+(?:\.\d+)*$/', $code)) {
                throw new DomainException('El código WBS debe seguir la jerarquía numérica de la EDT (por ejemplo 1.2.1).');
            }

            return [
                'id' => $id,
                'code' => $code,
                'name' => trim((string) $input['name']),
                'description' => $input['description'] ?? null,
                'deliverable_description' => trim((string) $input['deliverable_description']),
                'change_request_id' => (string) $request->getKey(),
            ];
        }

        return [
            'id' => $id,
            'code' => trim((string) $input['code']),
            'title' => trim((string) $input['title']),
            'description' => $input['description'] ?? null,
            'priority' => $input['priority'],
            'story_points' => (int) $input['story_points'],
            'order' => (int) ($input['order'] ?? ($target['order'] ?? 1)),
            'change_request_id' => (string) $request->getKey(),
        ];
    }

    /** @param array<string, mixed> $target */
    private function assertScopeItemUnreferenced(Project $project, string $kind, array $target, array $wbsSnapshot): void
    {
        $id = (string) ($target['id'] ?? '');
        if (Activity::where('project_id', (string) $project->getKey())->where('scope_ref_type', $kind)->where('scope_ref_id', $id)->exists()) {
            throw new DomainException('No se puede retirar o sustituir un entregable enlazado a actividades de la planificación vigente.');
        }
        if ($kind === 'wbs') {
            $code = (string) ($target['code'] ?? '');
            if (collect($wbsSnapshot)->contains(fn (array $item): bool => str_starts_with((string) ($item['code'] ?? ''), $code.'.'))) {
                throw new DomainException('No se puede retirar o sustituir un elemento WBS que tenga subelementos.');
            }
            if (BudgetItem::where('project_id', (string) $project->getKey())->where('wbs_item_id', $id)->exists()) {
                throw new DomainException('No se puede retirar o sustituir un WBS con partidas presupuestarias asociadas.');
            }
        }
    }

    /** @param array<int, array<string, mixed>> $items */
    private function assertNoDuplicateScopeCode(array $items, string $code, ?int $excludedIndex): void
    {
        foreach ($items as $index => $item) {
            if ($index !== $excludedIndex && (string) ($item['code'] ?? '') === $code) {
                throw new DomainException("Ya existe un entregable con el código {$code} en la baseline.");
            }
        }
    }

    private function claimRequestForApplication(Project $project, ChangeRequest $request, User $approver, string $comment): string
    {
        $startedApplying = $request->status === ChangeRequest::STATUS_APPLYING;
        if ($startedApplying && $request->decision_comment !== $comment) {
            throw new DomainException('El reintento debe conservar el comentario de aprobación original.');
        }
        $token = (string) Str::uuid();
        $query = ChangeRequest::where('_id', (string) $request->getKey())
            ->where('project_id', (string) $project->getKey());
        if ($startedApplying) {
            $startedAt = $request->apply_started_at;
            if ($startedAt !== null && $startedAt->greaterThan(now()->subMinutes(5))) {
                throw new DomainException('La solicitud ya tiene una aplicación activa; espere cinco minutos antes de reintentar su recuperación.');
            }
            $updated = $query->where('status', ChangeRequest::STATUS_APPLYING)
                ->where('apply_token', $request->apply_token)
                ->update(['apply_token' => $token, 'apply_started_at' => now()]);
        } else {
            $updated = $query->where('status', ChangeRequest::STATUS_PENDING)
                ->update([
                    'status' => ChangeRequest::STATUS_APPLYING,
                    'decision_comment' => $comment,
                    'apply_token' => $token,
                    'apply_started_at' => now(),
                ]);
        }
        if ($updated !== 1) {
            throw new DomainException('La solicitud ya fue resuelta o reclamada por otra operación.');
        }

        return $token;
    }

    private function acquireProjectLock(Project $project, ChangeRequest $request, string $token): void
    {
        $projectId = (string) $project->getKey();
        $requestId = (string) $request->getKey();
        $currentOwner = Project::where('_id', $projectId)->value('change_application_request_id');
        if ($currentOwner === null) {
            $locked = Project::where('_id', $projectId)->whereNull('change_application_request_id')->update([
                'change_application_request_id' => $requestId,
                'change_application_token' => $token,
                'change_application_started_at' => now(),
            ]);
            if ($locked === 1) {
                return;
            }
            $currentOwner = Project::where('_id', $projectId)->value('change_application_request_id');
        }
        if ((string) $currentOwner === $requestId) {
            Project::where('_id', $projectId)
                ->where('change_application_request_id', $requestId)
                ->update(['change_application_token' => $token, 'change_application_started_at' => now()]);

            return;
        }

        if ($currentOwner !== null) {
            $otherRequest = ChangeRequest::where('_id', (string) $currentOwner)->first();
            if ($otherRequest === null || in_array($otherRequest->status, [ChangeRequest::STATUS_APPROVED, ChangeRequest::STATUS_REJECTED], true)) {
                Project::where('_id', $projectId)
                    ->where('change_application_request_id', (string) $currentOwner)
                    ->update([
                        'change_application_request_id' => null,
                        'change_application_token' => null,
                        'change_application_started_at' => null,
                    ]);
                $this->acquireProjectLock($project, $request, $token);

                return;
            }
        }

        ChangeRequest::where('_id', $requestId)
            ->where('status', ChangeRequest::STATUS_APPLYING)
            ->where('apply_token', $token)
            ->update(['status' => ChangeRequest::STATUS_PENDING, 'decision_comment' => null, 'apply_token' => null, 'apply_started_at' => null]);
        throw new DomainException('Otra solicitud de este proyecto se está aplicando. Reintente cuando termine.');
    }

    private function releaseProjectLock(Project $project, string $requestId, string $token): void
    {
        Project::where('_id', (string) $project->getKey())
            ->where('change_application_request_id', $requestId)
            ->where('change_application_token', $token)
            ->update([
                'change_application_request_id' => null,
                'change_application_token' => null,
                'change_application_started_at' => null,
            ]);
    }

    /** @param array<string, mixed> $old @param array<string, mixed> $new */
    private function recordOnce(string $action, Model $entity, array $old, array $new, User $actor, string $projectId): void
    {
        if (AuditLog::where('action', $action)->where('project_id', $projectId)->where('entity_id', (string) $entity->getKey())->exists()) {
            return;
        }
        $this->audit->record($action, $entity, $old, $new, $actor, $projectId);
    }

    private function assertProjectWritable(Project $project): void
    {
        if ($project->isReadOnly()) {
            throw new DomainException('El proyecto está cerrado y es de solo lectura.');
        }
    }
}
