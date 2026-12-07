<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Registro inmutable de la bitácora de auditoría (spec 002).
 *
 * @property string $id
 * @property ?string $user_id
 * @property ?string $user_name
 * @property string $action
 * @property ?string $entity_type
 * @property ?string $entity_id
 * @property ?string $project_id
 * @property array<string, mixed> $old_values
 * @property array<string, mixed> $new_values
 * @property ?string $ip
 * @property Carbon $created_at
 */
class AuditLog extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'audit_logs';

    public const UPDATED_AT = null;

    // old_values y new_values se guardan como subdocumentos BSON nativos (sin cast).
    protected $fillable = [
        'user_id', 'user_name', 'action', 'entity_type', 'entity_id',
        'project_id', 'old_values', 'new_values', 'ip',
    ];
}
