<?php

namespace App\Http\Requests\Planificacion;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class StoreQualityCriterionRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Project $project */
        $project = $this->route('project');

        return $this->user()?->can('manage', $project) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'deliverable_name' => ['required', 'string', 'max:200'],
            'quality_standard' => ['required', 'string', 'max:1000'],
            'acceptance_criteria' => ['required', 'string', 'max:1000'],
            'verification_method' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'deliverable_name' => 'entregable',
            'quality_standard' => 'estándar de calidad',
            'acceptance_criteria' => 'criterios de aceptación',
            'verification_method' => 'método de verificación',
        ];
    }
}
