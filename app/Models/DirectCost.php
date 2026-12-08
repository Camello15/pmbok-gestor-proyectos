<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Registro de costo directo en Ejecución (spec 007 · contrato spec 008).
 *
 * @property string $id
 * @property string $project_id
 * @property ?string $task_id
 * @property string $concept
 * @property ?string $category
 * @property string $date
 * @property float $amount
 * @property-read ?Project $project
 * @property-read ?Task $task
 */
class DirectCost extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'direct_costs';

    protected $fillable = [
        'project_id',
        'task_id',
        'concept',
        'category',
        'date',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }
}
