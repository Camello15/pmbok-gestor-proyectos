<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Solicitud de cambio del proyecto (spec 008).
 *
 * @property string $project_id
 * @property string $description
 * @property string $type
 * @property float $impact_days
 * @property float $impact_cost
 * @property array<int, string> $affected_deliverables
 * @property string $status
 * @property ?string $decision_comment
 * @property ?string $rejection_reason
 * @property ?string $applied_baseline_id
 * @property ?int $applied_baseline_version
 * @property ?array<string, mixed> $scope_change
 * @property ?string $apply_token
 * @property ?Carbon $apply_started_at
 */
class ChangeRequest extends Model
{
    public const STATUS_PENDING = 'pendiente';

    public const STATUS_APPROVED = 'aprobada';

    public const STATUS_APPLYING = 'aplicando';

    public const STATUS_REJECTED = 'rechazada';

    public const TYPES = [
        'alcance' => 'Alcance',
        'cronograma' => 'Cronograma',
        'costo' => 'Costo',
    ];

    protected $connection = 'mongodb';

    protected $table = 'change_requests';

    protected $fillable = [
        'project_id',
        'description',
        'justification',
        'type',
        'impact_days',
        'impact_cost',
        'affected_deliverables',
        'status',
        'decision_comment',
        'rejection_reason',
        'decided_at',
        'applied_baseline_id',
        'applied_baseline_version',
        'scope_change',
        'apply_started_at',
        'apply_token',
    ];

    protected $attributes = [
        'status' => self::STATUS_PENDING,
        'affected_deliverables' => [],
    ];

    protected function casts(): array
    {
        return [
            'impact_days' => 'float',
            'impact_cost' => 'float',
            'affected_deliverables' => 'array',
            'decided_at' => 'immutable_datetime',
            'applied_baseline_version' => 'integer',
            'scope_change' => 'array',
            'apply_started_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'Aprobada',
            self::STATUS_REJECTED => 'Rechazada',
            self::STATUS_APPLYING => 'Aplicación en curso',
            default => 'Pendiente',
        };
    }
}
