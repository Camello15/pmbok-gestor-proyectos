<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Partida presupuestaria del proyecto (spec 006).
 *
 * @property string $id
 * @property string $project_id
 * @property string $category
 * @property string $description
 * @property ?string $activity_id
 * @property ?string $wbs_item_id
 * @property string $month
 * @property float $amount
 * @property-read ?Project $project
 */
class BudgetItem extends Model
{
    public const CATEGORIES = [
        'personal' => 'Personal',
        'software' => 'Software',
        'hardware' => 'Hardware',
        'servicios' => 'Servicios',
        'contingencia' => 'Reserva de contingencia',
    ];

    protected $connection = 'mongodb';

    protected $table = 'budget_items';

    protected $fillable = [
        'project_id',
        'category',
        'description',
        'activity_id',
        'wbs_item_id',
        'month',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }
}
