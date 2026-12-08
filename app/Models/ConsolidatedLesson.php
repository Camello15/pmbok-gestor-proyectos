<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Lección aprendida consolidada en el cierre del proyecto (spec 009).
 *
 * @property string $id
 * @property string $project_id
 * @property string $project_code
 * @property string $project_name
 * @property ?string $source_lesson_id
 * @property string $what_went_well
 * @property string $what_to_improve
 * @property string $recommendation
 * @property string $domain
 * @property string $consolidated_by
 * @property ?Carbon $created_at
 * @property ?Carbon $updated_at
 * @property-read ?Project $project
 */
class ConsolidatedLesson extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'consolidated_lessons';

    protected $fillable = [
        'project_id',
        'project_code',
        'project_name',
        'source_lesson_id',
        'what_went_well',
        'what_to_improve',
        'recommendation',
        'domain',
        'consolidated_by',
    ];

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
