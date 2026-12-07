<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use App\Models\User;
use DomainException;

class InicioService
{
    private const CHARTER_AUDIT_FIELDS = [
        'objective',
        'business_justification',
        'high_level_scope',
        'preliminary_budget',
        'preliminary_start_date',
        'preliminary_end_date',
        'sponsor_name',
        'assumptions',
        'constraints',
        'success_criteria',
        'status',
    ];

    private const STAKEHOLDER_AUDIT_FIELDS = [
        'name',
        'role_or_organization',
        'contact',
        'power',
        'interest',
        'quadrant',
        'engagement_strategy',
    ];

    public function __construct(
        private readonly AuditService $audit,
        private readonly PhaseService $phases,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveCharterDraft(Project $project, array $data, User $actor): ProjectCharter
    {
        $this->assertProjectWritable($project);

        $projectId = (string) $project->getKey();
        $charter = ProjectCharter::where('project_id', $projectId)->first();

        $attributes = [
            'objective' => $data['objective'],
            'business_justification' => $data['business_justification'],
            'high_level_scope' => $data['high_level_scope'],
            'preliminary_budget' => (float) $data['preliminary_budget'],
            'preliminary_start_date' => $data['preliminary_start_date'],
            'preliminary_end_date' => $data['preliminary_end_date'],
            'sponsor_name' => $data['sponsor_name'],
            'assumptions' => $data['assumptions'] ?? null,
            'constraints' => $data['constraints'] ?? null,
            'success_criteria' => $data['success_criteria'],
        ];

        if ($charter === null) {
            $charter = ProjectCharter::create(array_merge($attributes, [
                'project_id' => $projectId,
                'status' => ProjectCharter::STATUS_DRAFT,
                'approval' => null,
                'rejection_reason' => null,
                'approval_history' => [],
            ]));

            $this->audit->record(
                'acta.creada',
                $charter,
                [],
                $charter->only(self::CHARTER_AUDIT_FIELDS),
                $actor,
                $projectId,
            );

            return $charter;
        }

        if (! $charter->isEditable()) {
            throw new DomainException('El acta de constitución no se puede editar porque está pendiente de aprobación o ya fue aprobada.');
        }

        $before = $charter->only(self::CHARTER_AUDIT_FIELDS);
        $charter->fill($attributes);
        $charter->save();
        $after = $charter->only(self::CHARTER_AUDIT_FIELDS);

        [$oldDiff, $newDiff] = $this->audit->diff($before, $after);
        if ($newDiff !== []) {
            $this->audit->record('acta.actualizada', $charter, $oldDiff, $newDiff, $actor, $projectId);
        }

        return $charter;
    }

    public function submitCharterForApproval(Project $project, User $actor): ProjectCharter
    {
        $this->assertProjectWritable($project);

        $projectId = (string) $project->getKey();
        $charter = ProjectCharter::where('project_id', $projectId)->first();

        if ($charter === null) {
            throw new DomainException('Debe guardar el borrador del acta antes de enviarla al sponsor.');
        }
        if (! $charter->isDraft()) {
            throw new DomainException('Solo un acta en borrador puede enviarse a aprobación.');
        }

        $history = $charter->approval_history ?? [];
        $history[] = [
            'action' => 'enviada',
            'actor_id' => (string) $actor->getKey(),
            'actor_name' => $actor->name,
            'at' => now()->toIso8601String(),
            'comment' => null,
        ];

        $charter->status = ProjectCharter::STATUS_PENDING;
        $charter->rejection_reason = null;
        $charter->approval_history = $history;
        $charter->save();

        $this->audit->record(
            'acta.enviada_aprobacion',
            $charter,
            ['status' => ProjectCharter::STATUS_DRAFT],
            ['status' => ProjectCharter::STATUS_PENDING],
            $actor,
            $projectId,
        );

        return $charter;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function approveCharter(Project $project, array $data, User $actor): ProjectCharter
    {
        $this->assertProjectWritable($project);

        $projectId = (string) $project->getKey();
        $charter = ProjectCharter::where('project_id', $projectId)->first();

        if ($charter === null) {
            throw new DomainException('No existe un acta de constitución registrada para este proyecto.');
        }
        if (! $charter->isPending()) {
            throw new DomainException('El acta debe estar pendiente de aprobación para registrar la decisión del sponsor.');
        }

        $approvalData = [
            'approved_by_name' => $data['approved_by_name'],
            'approved_at' => $data['approved_at'],
            'comment' => $data['comment'],
            'evidence' => $data['evidence'] ?? null,
            'recorded_by_id' => (string) $actor->getKey(),
            'recorded_by_name' => $actor->name,
        ];

        $history = $charter->approval_history ?? [];
        $history[] = [
            'action' => 'aprobada',
            'actor_name' => $data['approved_by_name'],
            'at' => $data['approved_at'],
            'comment' => $data['comment'],
            'evidence' => $data['evidence'] ?? null,
        ];

        $charter->status = ProjectCharter::STATUS_APPROVED;
        $charter->rejection_reason = null;
        $charter->approval = $approvalData;
        $charter->approval_history = $history;
        $charter->save();

        $oldBudget = (float) $project->budget;
        $newBudget = (float) $charter->preliminary_budget;
        if ($oldBudget !== $newBudget) {
            $project->budget = $newBudget;
            $project->save();

            $this->audit->record(
                'proyecto.presupuesto_actualizado',
                $project,
                ['budget' => $oldBudget],
                ['budget' => $newBudget],
                $actor,
                $projectId,
            );
        }

        $this->audit->record(
            'acta.aprobada',
            $charter,
            ['status' => ProjectCharter::STATUS_PENDING],
            [
                'status' => ProjectCharter::STATUS_APPROVED,
                'approved_by_name' => $data['approved_by_name'],
                'approved_at' => $data['approved_at'],
                'comment' => $data['comment'],
            ],
            $actor,
            $projectId,
        );

        $evidenceSummary = $data['evidence'] ?? "Aprobada por {$data['approved_by_name']} ({$data['approved_at']})";
        $this->phases->completeDeliverable($project, 'acta_constitucion', $actor, $evidenceSummary);
        $this->phases->completeDeliverable($project, 'aprobacion_sponsor', $actor, $evidenceSummary);

        return $charter;
    }

    public function rejectCharter(Project $project, string $reason, User $actor): ProjectCharter
    {
        $this->assertProjectWritable($project);

        $projectId = (string) $project->getKey();
        $charter = ProjectCharter::where('project_id', $projectId)->first();

        if ($charter === null) {
            throw new DomainException('No existe un acta de constitución registrada para este proyecto.');
        }
        if (! $charter->isPending()) {
            throw new DomainException('Solo un acta pendiente de aprobación puede rechazarse.');
        }

        $history = $charter->approval_history ?? [];
        $history[] = [
            'action' => 'rechazada',
            'actor_id' => (string) $actor->getKey(),
            'actor_name' => $actor->name,
            'at' => now()->toIso8601String(),
            'comment' => $reason,
        ];

        $charter->status = ProjectCharter::STATUS_DRAFT;
        $charter->rejection_reason = $reason;
        $charter->approval_history = $history;
        $charter->save();

        $this->audit->record(
            'acta.rechazada',
            $charter,
            ['status' => ProjectCharter::STATUS_PENDING],
            ['status' => ProjectCharter::STATUS_DRAFT, 'rejection_reason' => $reason],
            $actor,
            $projectId,
        );

        return $charter;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createStakeholder(Project $project, array $data, User $actor): Stakeholder
    {
        $this->assertProjectWritable($project);

        $projectId = (string) $project->getKey();
        $power = (int) $data['power'];
        $interest = (int) $data['interest'];

        $stakeholder = Stakeholder::create([
            'project_id' => $projectId,
            'name' => $data['name'],
            'role_or_organization' => $data['role_or_organization'],
            'contact' => $data['contact'] ?? null,
            'power' => $power,
            'interest' => $interest,
            'quadrant' => Stakeholder::calculateQuadrant($power, $interest),
            'engagement_strategy' => $data['engagement_strategy'],
        ]);

        $this->audit->record(
            'interesado.creado',
            $stakeholder,
            [],
            $stakeholder->only(self::STAKEHOLDER_AUDIT_FIELDS),
            $actor,
            $projectId,
        );

        $this->phases->completeDeliverable($project, 'registro_interesados', $actor);

        return $stakeholder;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateStakeholder(Project $project, Stakeholder $stakeholder, array $data, User $actor): Stakeholder
    {
        $this->assertProjectWritable($project);

        $projectId = (string) $project->getKey();
        $power = (int) $data['power'];
        $interest = (int) $data['interest'];

        $before = $stakeholder->only(self::STAKEHOLDER_AUDIT_FIELDS);
        $stakeholder->fill([
            'name' => $data['name'],
            'role_or_organization' => $data['role_or_organization'],
            'contact' => $data['contact'] ?? null,
            'power' => $power,
            'interest' => $interest,
            'quadrant' => Stakeholder::calculateQuadrant($power, $interest),
            'engagement_strategy' => $data['engagement_strategy'],
        ]);
        $stakeholder->save();
        $after = $stakeholder->only(self::STAKEHOLDER_AUDIT_FIELDS);

        [$oldDiff, $newDiff] = $this->audit->diff($before, $after);
        if ($newDiff !== []) {
            $this->audit->record('interesado.actualizado', $stakeholder, $oldDiff, $newDiff, $actor, $projectId);
        }

        return $stakeholder;
    }

    public function deleteStakeholder(Project $project, Stakeholder $stakeholder, User $actor): void
    {
        $this->assertProjectWritable($project);

        $projectId = (string) $project->getKey();
        $snapshot = $stakeholder->only(self::STAKEHOLDER_AUDIT_FIELDS);
        $stakeholder->delete();

        $this->audit->record('interesado.eliminado', $stakeholder, $snapshot, [], $actor, $projectId);

        if (Stakeholder::where('project_id', $projectId)->count() === 0) {
            $this->phases->reopenDeliverable($project, 'registro_interesados', $actor);
        }
    }

    private function assertProjectWritable(Project $project): void
    {
        if ($project->isReadOnly()) {
            throw new DomainException('El proyecto está cerrado y es de solo lectura.');
        }
    }
}
