<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Elemento de la EDT/WBS jerárquica (spec 006).
 *
 * @property string $id
 * @property string $project_id
 * @property string $code
 * @property ?string $parent_code
 * @property string $name
 * @property ?string $description
 * @property string $deliverable_description
 * @property-read ?Project $project
 */
class WbsItem extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'wbs_items';

    protected $fillable = [
        'project_id',
        'code',
        'parent_code',
        'name',
        'description',
        'deliverable_description',
    ];

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function depth(): int
    {
        return substr_count($this->code, '.');
    }
}
