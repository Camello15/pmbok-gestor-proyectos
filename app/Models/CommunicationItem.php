<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

/**
 * Línea del plan de comunicaciones (spec 006): qué información recibe cada interesado, cuándo y por qué canal.
 *
 * @property string $id
 * @property string $project_id
 * @property string $stakeholder_id
 * @property string $information
 * @property string $frequency
 * @property string $channel
 * @property string $responsible
 */
class CommunicationItem extends Model
{
    public const FREQUENCIES = [
        'diaria' => 'Diaria',
        'semanal' => 'Semanal',
        'quincenal' => 'Quincenal',
        'mensual' => 'Mensual',
        'por_hito' => 'En cada hito',
        'a_demanda' => 'A demanda',
    ];

    protected $connection = 'mongodb';

    protected $table = 'communication_items';

    protected $fillable = ['project_id', 'stakeholder_id', 'information', 'frequency', 'channel', 'responsible'];
}
