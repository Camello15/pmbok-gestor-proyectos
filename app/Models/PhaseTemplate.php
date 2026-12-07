<?php

namespace App\Models;

use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Entregable de plantilla por fase, configurable por el Superadmin (spec 003).
 * Al crear un proyecto se copia (snapshot) en project.deliverables.
 *
 * @property string $id
 * @property Phase $phase
 * @property string $key
 * @property string $name
 * @property PerformanceDomain $domain
 * @property bool $required
 * @property bool $auto
 * @property int $order
 */
class PhaseTemplate extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'phase_templates';

    protected $fillable = ['phase', 'key', 'name', 'domain', 'required', 'auto', 'order'];

    protected function casts(): array
    {
        return [
            'phase' => Phase::class,
            'domain' => PerformanceDomain::class,
            'required' => 'boolean',
            'auto' => 'boolean',
            'order' => 'integer',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDeliverable(): array
    {
        return [
            'key' => $this->key,
            'phase' => $this->phase->value,
            'name' => $this->name,
            'domain' => $this->domain->value,
            'required' => $this->required,
            'auto' => $this->auto,
            'completed' => false,
            'completed_at' => null,
            'completed_by' => null,
            'completed_by_name' => null,
            'evidence' => null,
        ];
    }
}
