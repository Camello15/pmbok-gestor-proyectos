<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

/** Registro de horas de capacitación de un miembro identificado del equipo. */
class Training extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'trainings';

    protected $fillable = ['project_id', 'team_member_id', 'description', 'hours', 'recorded_at'];

    protected function casts(): array
    {
        return ['hours' => 'float', 'recorded_at' => 'immutable_datetime'];
    }
}
