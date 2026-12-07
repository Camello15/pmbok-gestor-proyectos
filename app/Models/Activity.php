<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Actividad o hito del cronograma del proyecto (spec 006).
 *
 * @property string $id
 * @property string $project_id
 * @property ?string $scope_ref_type
 * @property ?string $scope_ref_id
 * @property string $name
 * @property string $responsible
 * @property string $start_date
 * @property string $end_date
 * @property bool $is_milestone
 * @property array<int, string> $predecessor_ids
 * @property-read ?Project $project
 */
class Activity extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'activities';

    protected $fillable = [
        'project_id',
        'scope_ref_type',
        'scope_ref_id',
        'name',
        'responsible',
        'start_date',
        'end_date',
        'is_milestone',
        'predecessor_ids',
    ];

    protected $attributes = [
        'is_milestone' => false,
        'predecessor_ids' => [],
    ];

    protected function casts(): array
    {
        return [
            'is_milestone' => 'boolean',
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
