<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Enfoque de desarrollo del proyecto (spec 006).
 *
 * @property string $id
 * @property string $project_id
 * @property string $approach
 * @property string $justification
 * @property-read ?Project $project
 */
class ProjectPlan extends Model
{
    public const APPROACH_PREDICTIVE = 'predictivo';

    public const APPROACH_AGILE = 'agil';

    public const APPROACH_HYBRID = 'hibrido';

    protected $connection = 'mongodb';

    protected $table = 'project_plans';

    protected $fillable = [
        'project_id',
        'approach',
        'justification',
    ];

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function usesWbs(): bool
    {
        return in_array($this->approach, [self::APPROACH_PREDICTIVE, self::APPROACH_HYBRID], true);
    }

    public function usesBacklog(): bool
    {
        return in_array($this->approach, [self::APPROACH_AGILE, self::APPROACH_HYBRID], true);
    }

    public function approachLabel(): string
    {
        return match ($this->approach) {
            self::APPROACH_AGILE => 'Ágil',
            self::APPROACH_HYBRID => 'Híbrido',
            default => 'Predictivo',
        };
    }
}
