<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

/** Registro histórico de baja; no altera ni elimina el miembro de Spec 006. */
class TeamChange extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'team_changes';

    protected $fillable = ['project_id', 'team_member_id', 'change_type', 'effective_at', 'reason'];

    protected function casts(): array
    {
        return ['effective_at' => 'immutable_date'];
    }
}
