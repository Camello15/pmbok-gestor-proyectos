<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

/**
 * Criterio de calidad y de aceptación de un entregable (spec 006 · dominio Entrega).
 *
 * @property string $id
 * @property string $project_id
 * @property string $deliverable_name
 * @property string $quality_standard
 * @property string $acceptance_criteria
 * @property ?string $verification_method
 */
class QualityCriterion extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'quality_criteria';

    protected $fillable = ['project_id', 'deliverable_name', 'quality_standard', 'acceptance_criteria', 'verification_method'];
}
