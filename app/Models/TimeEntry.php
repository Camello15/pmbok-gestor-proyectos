<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Registro de horas trabajadas por miembro del equipo en una tarea (spec 007 · contrato spec 008).
 *
 * @property string $id
 * @property string $project_id
 * @property string $task_id
 * @property string $team_member_id
 * @property string $date
 * @property float $hours
 * @property float $hourly_rate
 * @property float $cost
 * @property string $description
 * @property-read ?Project $project
 * @property-read ?Task $task
 * @property-read ?TeamMember $teamMember
 */
class TimeEntry extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'time_entries';

    protected $fillable = [
        'project_id',
        'task_id',
        'team_member_id',
        'date',
        'hours',
        'hourly_rate',
        'cost',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'hours' => 'float',
            'hourly_rate' => 'float',
            'cost' => 'float',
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

    /**
     * @return BelongsTo<TeamMember, $this>
     */
    public function teamMember(): BelongsTo
    {
        return $this->belongsTo(TeamMember::class, 'team_member_id');
    }
}
