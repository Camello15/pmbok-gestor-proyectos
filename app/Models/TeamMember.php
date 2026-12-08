<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Miembro del equipo del proyecto con tarifa por hora (spec 006 · consumido por spec 007).
 *
 * @property string $id
 * @property string $project_id
 * @property string $name
 * @property string $role
 * @property float $hourly_rate
 * @property-read ?Project $project
 */
class TeamMember extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'team_members';

    protected $fillable = [
        'project_id',
        'name',
        'role',
        'hourly_rate',
    ];

    protected function casts(): array
    {
        return [
            'hourly_rate' => 'float',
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
