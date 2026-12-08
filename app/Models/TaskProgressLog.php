<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Registro histórico de avance porcentual por tarea para cálculo de EV en cualquier fecha de corte (spec 007 · spec 008).
 *
 * @property string $id
 * @property string $project_id
 * @property string $task_id
 * @property string $date
 * @property int $percent_complete
 * @property string $recorded_by
 * @property-read ?Project $project
 */
class TaskProgressLog extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'task_progress_log';

    protected $fillable = [
        'project_id',
        'task_id',
        'date',
        'percent_complete',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'percent_complete' => 'integer',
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
