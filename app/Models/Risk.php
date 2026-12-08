<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

/**
 * Riesgo del registro de riesgos (spec 006 · dominio Incertidumbre).
 *
 * @property string $id
 * @property string $project_id
 * @property string $description
 * @property string $category
 * @property int $probability 1..5
 * @property int $impact 1..5
 * @property int $severity probability × impact
 * @property string $severity_level baja|media|alta
 * @property string $response_strategy
 * @property ?string $response_plan
 * @property string $owner
 * @property ?string $trigger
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

    public const LEVELS = [
        'baja' => 'Baja',
        'media' => 'Media',
        'alta' => 'Alta',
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
    ];

    protected function casts(): array
    {
        return [
            'probability' => 'integer',
            'impact' => 'integer',
            'severity' => 'integer',
        ];
    }

    /**
     * Severidad = probabilidad × impacto. Niveles: baja 1-6, media 8-12, alta 15-25
     * (los productos 7, 11, 13 y 14 no son posibles con escalas de 1 a 5).
     *
     * @return array{severity: int, level: string}
     */
    public static function assess(int $probability, int $impact): array
    {
        $severity = $probability * $impact;

        return [
            'severity' => $severity,
            'level' => match (true) {
                $severity <= 6 => 'baja',
                $severity <= 12 => 'media',
                default => 'alta',
            },
        ];
    }

    public function levelLabel(): string
    {
        return self::LEVELS[$this->severity_level] ?? $this->severity_level;
    }
}
