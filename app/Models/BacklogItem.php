<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Historia del backlog priorizado (spec 006).
 *
 * @property string $id
 * @property string $project_id
 * @property string $code
 * @property string $title
 * @property ?string $description
 * @property string $priority
 * @property int $story_points
 * @property int $order
 * @property-read ?Project $project
 */
class BacklogItem extends Model
{
    public const PRIORITY_HIGH = 'alta';

    public const PRIORITY_MEDIUM = 'media';

    public const PRIORITY_LOW = 'baja';

    protected $connection = 'mongodb';

    protected $table = 'backlog_items';

    protected $fillable = [
        'project_id',
        'code',
        'title',
        'description',
        'priority',
        'story_points',
        'order',
    ];

    protected function casts(): array
    {
        return [
            'story_points' => 'integer',
            'order' => 'integer',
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
        return match ($this->priority) {
            self::PRIORITY_HIGH => 'Alta',
            self::PRIORITY_LOW => 'Baja',
            default => 'Media',
        };
    }
}
