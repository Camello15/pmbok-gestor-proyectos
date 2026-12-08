<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

/**
 * Configuración auditable de un indicador del cuadro de mando.
 *
 * @property string $code
 * @property string $name
 * @property string $perspective
 * @property string $formula
 * @property ?float $goal
 * @property array<string, float|null>|null $thresholds
 * @property string $sense
 */
class KpiDefinition extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'kpi_definitions';

    protected $fillable = ['code', 'name', 'perspective', 'formula', 'goal', 'thresholds', 'sense'];

    protected function casts(): array
    {
        return ['goal' => 'float', 'thresholds' => 'array'];
    }
}
