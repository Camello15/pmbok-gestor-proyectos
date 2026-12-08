<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

/**
 * Fila de la matriz RACI (spec 006): un entregable o actividad y la letra R/A/C/I de cada miembro del equipo.
 *
 * @property string $id
 * @property string $project_id
 * @property string $item_label
 * @property array<string, string> $assignments team_member_id => R|A|C|I
 */
class RaciAssignment extends Model
{
    public const ROLES = [
        'R' => 'Responsable (ejecuta)',
        'A' => 'Aprobador (rinde cuentas)',
        'C' => 'Consultado',
        'I' => 'Informado',
    ];

    protected $connection = 'mongodb';

    protected $table = 'raci_assignments';

    protected $fillable = ['project_id', 'item_label', 'assignments'];
}
