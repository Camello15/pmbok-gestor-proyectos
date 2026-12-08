<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Expediente de cierre formal del proyecto (spec 009).
 *
 * @property string $id
 * @property string $project_id
 * @property ?string $formal_acceptance_confirmed_at
 * @property ?string $formal_acceptance_confirmed_by
 * @property ?string $formal_acceptance_note
 * @property ?array<string, mixed> $final_report
 * @property string $closure_status
 * @property ?string $requested_by
 * @property ?string $requested_by_name
 * @property ?string $requested_at
 * @property ?string $request_comment
 * @property ?string $decided_by
 * @property ?string $decided_by_name
 * @property ?string $decided_at
 * @property ?string $decision_comment
 * @property ?string $closed_at
 * @property ?Carbon $created_at
 * @property ?Carbon $updated_at
 * @property-read ?Project $project
 */
class ProjectClosure extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'project_closures';

    protected $fillable = [
        'project_id',
        'formal_acceptance_confirmed_at',
        'formal_acceptance_confirmed_by',
        'formal_acceptance_note',
        'final_report',
        'closure_status',
        'requested_by',
        'requested_by_name',
        'requested_at',
        'request_comment',
        'decided_by',
        'decided_by_name',
        'decided_at',
        'decision_comment',
        'closed_at',
    ];

    protected $attributes = [
        'closure_status' => 'ninguna',
    ];

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
