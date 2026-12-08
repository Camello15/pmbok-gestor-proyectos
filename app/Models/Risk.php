<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Riesgo del registro de planificación y seguimiento (specs 006/008).
 *
 * @property string $project_id
 * @property string $description
 * @property string $category
 * @property int $probability
 * @property int $impact
 * @property int $severity
 * @property string|null $severity_level
 * @property string $response_strategy
 * @property string|null $response_plan
 * @property string $owner
 * @property string|null $trigger
 * @property string $status
 */
class Risk extends Model
{
    public const CATEGORIES = [
        'tecnico' => 'Técnico',
        'alcance' => 'Alcance',
        'cronograma' => 'Cronograma',
        'costo' => 'Costo',
        'recursos' => 'Recursos',
        'externo' => 'Externo',
    ];

    public const STRATEGIES = [
        'evitar' => 'Evitar',
        'mitigar' => 'Mitigar',
        'transferir' => 'Transferir',
        'aceptar' => 'Aceptar',
        'explotar' => 'Explotar (oportunidad)',
    ];

    public const RESPONSE_STRATEGIES = [
        'evitar',
        'mitigar',
        'transferir',
        'aceptar',
        'explotar',
    ];

    public const LEVELS = [
        'baja' => 'Baja',
        'media' => 'Media',
        'alta' => 'Alta',
    ];

    public const STATUSES = [
        'abierto' => 'Abierto',
        'en_seguimiento' => 'En seguimiento',
        'materializado' => 'Materializado',
        'cerrado' => 'Cerrado',
    ];

    protected $connection = 'mongodb';

    protected $table = 'risks';

    protected $fillable = [
        'project_id',
        'description',
        'category',
        'probability',
        'impact',
        'severity',
        'severity_level',
        'response_strategy',
        'response_plan',
        'owner',
        'trigger',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'probability' => 'integer',
            'impact' => 'integer',
            'severity' => 'integer',
        ];
    }

    /** @return array{severity: int, level: string} */
    public static function assess(int $probability, int $impact): array
    {
        $severity = self::severityFor($probability, $impact);

        return [
            'severity' => $severity,
            'level' => self::levelForSeverity($severity) ?? 'alta',
        ];
    }

    public static function severityFor(int $probability, int $impact): int
    {
        return $probability * $impact;
    }

    public static function levelForSeverity(int $severity): ?string
    {
        return match (true) {
            $severity >= 1 && $severity <= 6 => 'baja',
            $severity >= 8 && $severity <= 12 => 'media',
            $severity >= 15 && $severity <= 25 => 'alta',
            default => null,
        };
    }

    public function levelLabel(): string
    {
        return self::LEVELS[$this->severity_level] ?? $this->severity_level;
    }

    public function statusLabel(): string
    {
        $status = (string) ($this->status ?? 'abierto');

        return self::STATUSES[$status] ?? $status;
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
