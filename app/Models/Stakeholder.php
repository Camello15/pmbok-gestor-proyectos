<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Interesado del proyecto y su clasificación poder/interés (spec 004).
 *
 * @property string $id
 * @property string $project_id
 * @property string $name
 * @property string $role_or_organization
 * @property ?string $contact
 * @property int $power
 * @property int $interest
 * @property string $quadrant
 * @property string $engagement_strategy
 * @property-read ?Project $project
 */
class Stakeholder extends Model
{
    public const QUADRANT_MANAGE_CLOSELY = 'gestionar_de_cerca';

    public const QUADRANT_KEEP_SATISFIED = 'mantener_satisfecho';

    public const QUADRANT_KEEP_INFORMED = 'mantener_informado';

    public const QUADRANT_MONITOR = 'monitorear';

    protected $connection = 'mongodb';

    protected $table = 'stakeholders';

    protected $fillable = [
        'project_id',
        'name',
        'role_or_organization',
        'contact',
        'power',
        'interest',
        'quadrant',
        'engagement_strategy',
    ];

    protected function casts(): array
    {
        return [
            'power' => 'integer',
            'interest' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public static function calculateQuadrant(int $power, int $interest): string
    {
        $highPower = $power >= 3;
        $highInterest = $interest >= 3;

        return match (true) {
            $highPower && $highInterest => self::QUADRANT_MANAGE_CLOSELY,
            $highPower && ! $highInterest => self::QUADRANT_KEEP_SATISFIED,
            ! $highPower && $highInterest => self::QUADRANT_KEEP_INFORMED,
            default => self::QUADRANT_MONITOR,
        };
    }

    /**
     * @return array<string, array{title: string, subtitle: string, badge: string}>
     */
    public static function quadrantMeta(): array
    {
        return [
            self::QUADRANT_MANAGE_CLOSELY => [
                'title' => 'Gestionar de cerca',
                'subtitle' => 'Poder alto (≥ 3) · Interés alto (≥ 3)',
                'badge' => 'bg-red-100 text-red-900',
            ],
            self::QUADRANT_KEEP_SATISFIED => [
                'title' => 'Mantener satisfecho',
                'subtitle' => 'Poder alto (≥ 3) · Interés bajo (< 3)',
                'badge' => 'bg-amber-100 text-amber-900',
            ],
            self::QUADRANT_KEEP_INFORMED => [
                'title' => 'Mantener informado',
                'subtitle' => 'Poder bajo (< 3) · Interés alto (≥ 3)',
                'badge' => 'bg-blue-100 text-blue-900',
            ],
            self::QUADRANT_MONITOR => [
                'title' => 'Monitorear',
                'subtitle' => 'Poder bajo (< 3) · Interés bajo (< 3)',
                'badge' => 'bg-slate-100 text-slate-800',
            ],
        ];
    }
}
