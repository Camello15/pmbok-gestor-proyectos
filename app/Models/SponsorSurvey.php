<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Encuesta de satisfacción de sponsor asociada a un hito de planificación.
 *
 * @property string $project_id
 * @property string $activity_id
 * @property string $sponsor_name
 * @property int $rating
 * @property ?string $comment
 * @property Carbon $recorded_at
 */
class SponsorSurvey extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'sponsor_surveys';

    protected $fillable = ['project_id', 'activity_id', 'sponsor_name', 'rating', 'comment', 'recorded_at'];

    protected function casts(): array
    {
        return ['rating' => 'integer', 'recorded_at' => 'immutable_datetime'];
    }
}
