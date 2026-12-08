<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Incidente registrado durante la ejecución del proyecto (spec 007 · consumido por spec 010).
 *
 * @property string $id
 * @property string $project_id
 * @property string $title
 * @property string $description
 * @property string $priority
 * @property ?string $owner
 * @property string $status
 * @property ?string $resolution
 * @property bool $reported_by_client
 * @property ?Carbon $created_at
 * @property ?Carbon $updated_at
 * @property-read ?Project $project
 */
class Incident extends Model
{
    public const PRIORITIES = [
        'baja' => 'Baja',
        'media' => 'Media',
        'alta' => 'Alta',
        'critica' => 'Crítica',
    ];

    public const STATUSES = [
        'abierto' => 'Abierto',
        'en_progreso' => 'En progreso',
        'resuelto' => 'Resuelto',
        'cerrado' => 'Cerrado',
    ];

    protected $connection = 'mongodb';

    protected $table = 'incidents';

    protected $fillable = [
        'project_id',
        'title',
        'description',
        'priority',
        'owner',
        'status',
        'resolution',
        'reported_by_client',
    ];

    protected $attributes = [
        'priority' => 'media',
        'status' => 'abierto',
        'reported_by_client' => false,
    ];

    protected function casts(): array
    {
        return [
            'reported_by_client' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function priorityLabel(): string
    {
        return self::PRIORITIES[$this->priority] ?? $this->priority;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
