<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Support\Carbon;
use LogicException;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Snapshot inmutable de un informe EVM en una fecha de corte (spec 008).
 *
 * @property string $id
 * @property string $project_id
 * @property string $baseline_id
 * @property int $baseline_version
 * @property Carbon $cutoff_date
 * @property array<string, float|null|string> $indicators
 * @property array<string, mixed> $inputs
 * @property-read ?Project $project
 * @property-read ?Baseline $baseline
 */
class EvmSnapshot extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'evm_snapshots';

    public const UPDATED_AT = null;

    protected $fillable = [
        'project_id',
        'baseline_id',
        'baseline_version',
        'cutoff_date',
        'indicators',
        'inputs',
    ];

    protected function casts(): array
    {
        return [
            'baseline_version' => 'integer',
            'cutoff_date' => 'immutable_date',
            'indicators' => 'array',
            'inputs' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (EloquentModel $snapshot): never {
            throw new LogicException('Los snapshots EVM son inmutables.');
        });

        static::deleting(static function (EloquentModel $snapshot): never {
            throw new LogicException('Los snapshots EVM no se pueden eliminar.');
        });
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    /** @return BelongsTo<Baseline, $this> */
    public function baseline(): BelongsTo
    {
        return $this->belongsTo(Baseline::class, 'baseline_id');
    }
}
