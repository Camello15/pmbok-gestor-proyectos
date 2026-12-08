<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Support\Carbon;
use LogicException;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Instantánea append-only de los datos CMI de un proyecto.
 *
 * @property string $project_id
 * @property Carbon $captured_at
 * @property string $source
 * @property ?string $source_event_id
 * @property array<string, mixed> $indicators
 */
class KpiSnapshot extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'kpi_snapshots';

    public const UPDATED_AT = null;

    protected $fillable = ['project_id', 'captured_at', 'source', 'source_event_id', 'indicators'];

    protected function casts(): array
    {
        return ['captured_at' => 'immutable_datetime', 'indicators' => 'array'];
    }

    protected static function booted(): void
    {
        static::updating(static function (EloquentModel $snapshot): never {
            throw new LogicException('Las instantáneas CMI son inmutables.');
        });
        static::deleting(static function (EloquentModel $snapshot): never {
            throw new LogicException('Las instantáneas CMI no se pueden eliminar.');
        });
    }
}
