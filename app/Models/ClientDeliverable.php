<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Entregable del producto presentado y aceptado/rechazado por el cliente (spec 007 · consumido por spec 010).
 *
 * @property string $id
 * @property string $project_id
 * @property ?string $scope_ref_type
 * @property ?string $scope_ref_id
 * @property string $name
 * @property ?string $description
 * @property string $status
 * @property ?string $presented_at
 * @property ?string $reviewed_by
 * @property ?string $reviewed_at
 * @property ?string $review_comment
 * @property ?string $last_rejection_reason
 * @property ?Carbon $created_at
 * @property ?Carbon $updated_at
 * @property-read ?Project $project
 */
class ClientDeliverable extends Model
{
    public const STATUSES = [
        'en_trabajo' => 'En trabajo',
        'en_revision_cliente' => 'En revisión del cliente',
        'aceptado' => 'Aceptado',
    ];

    protected $connection = 'mongodb';

    protected $table = 'client_deliverables';

    protected $fillable = [
        'project_id',
        'scope_ref_type',
        'scope_ref_id',
        'name',
        'description',
        'status',
        'presented_at',
        'reviewed_by',
        'reviewed_at',
        'review_comment',
        'last_rejection_reason',
    ];

    protected $attributes = [
        'status' => 'en_trabajo',
    ];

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
