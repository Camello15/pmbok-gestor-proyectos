<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Línea base versionada e inmutable de alcance, cronograma y costo (spec 006 · contrato spec 008).
 *
 * @property string $id
 * @property string $project_id
 * @property int $version
 * @property string $approved_at
 * @property string $approved_by
 * @property string $reason
 * @property float $bac
 * @property array<int, array<string, mixed>> $wbs_snapshot
 * @property array<int, array<string, mixed>> $backlog_snapshot
 * @property array<int, array{id: string, name: string, start: string, end: string, planned_cost: float, milestone: bool}> $activities
 * @property array<string, float> $planned_value_by_month
 * @property-read ?Project $project
 */
class Baseline extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'baselines';

    protected $fillable = [
        'project_id',
        'version',
        'approved_at',
        'approved_by',
        'reason',
        'bac',
        'wbs_snapshot',
        'backlog_snapshot',
        'activities',
        'planned_value_by_month',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'bac' => 'float',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
