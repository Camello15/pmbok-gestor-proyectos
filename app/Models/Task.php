<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Tarea ejecutable del tablero Kanban (spec 007 · contrato spec 008).
 *
 * @property string $id
 * @property string $project_id
 * @property ?string $activity_id
 * @property string $title
 * @property ?string $description
 * @property string $status
 * @property ?string $responsible
 * @property int $percent_complete
 * @property ?string $actual_start_date
 * @property ?string $actual_end_date
 * @property ?Carbon $created_at
 * @property ?Carbon $updated_at
 * @property-read ?Project $project
 */
class Task extends Model
{
    public const STATUSES = [
        'por_hacer' => 'Por hacer',
        'en_curso' => 'En curso',
        'en_revision' => 'En revisión',
        'hecho' => 'Hecho',
    ];

    protected $connection = 'mongodb';

    protected $table = 'tasks';

    protected $fillable = [
        'project_id',
        'activity_id',
        'title',
        'description',
        'status',
        'responsible',
        'percent_complete',
        'actual_start_date',
        'actual_end_date',
    ];

    protected $attributes = [
        'status' => 'por_hacer',
        'percent_complete' => 0,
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

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
