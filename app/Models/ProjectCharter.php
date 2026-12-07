<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Acta de constitución del proyecto (spec 004).
 *
 * @property string $id
 * @property string $project_id
 * @property string $objective
 * @property string $business_justification
 * @property string $high_level_scope
 * @property float $preliminary_budget
 * @property string $preliminary_start_date
 * @property string $preliminary_end_date
 * @property string $sponsor_name
 * @property ?string $assumptions
 * @property ?string $constraints
 * @property string $success_criteria
 * @property string $status
 * @property ?array<string, mixed> $approval
 * @property ?string $rejection_reason
 * @property array<int, array<string, mixed>> $approval_history
 * @property-read ?Project $project
 */
class ProjectCharter extends Model
{
    public const STATUS_DRAFT = 'borrador';

    public const STATUS_PENDING = 'pendiente_aprobacion';

    public const STATUS_APPROVED = 'aprobada';

    protected $connection = 'mongodb';

    protected $table = 'project_charters';

    protected $fillable = [
        'project_id',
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
        'approval',
        'rejection_reason',
        'approval_history',
    ];

    protected $attributes = [
        'status' => self::STATUS_DRAFT,
        'approval' => null,
        'rejection_reason' => null,
        'approval_history' => [],
    ];

    protected function casts(): array
    {
        return [
            'preliminary_budget' => 'float',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isEditable(): bool
    {
        return $this->isDraft();
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Pendiente de aprobación',
            self::STATUS_APPROVED => 'Aprobada',
            default => 'Borrador',
        };
    }
}
