<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Lección aprendida registrada durante la fase de seguimiento y control.
 *
 * @property string $project_id
 * @property string $situation
 * @property string $what_worked_or_not
 * @property string $recommendation
 * @property string $domain
 */
class LessonLearned extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'lessons_learned';

    protected $fillable = [
        'project_id',
        'situation',
        'what_worked_or_not',
        'recommendation',
        'domain',
    ];

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
