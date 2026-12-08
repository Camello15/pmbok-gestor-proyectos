<?php

namespace App\Http\Requests\Planificacion;

use App\Models\Project;
use App\Models\Risk;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveRiskRequest extends FormRequest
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
            'description' => [$this->isMethod('patch') ? 'sometimes' : 'required', 'string', 'max:1000'],
            'category' => [$this->isMethod('patch') ? 'sometimes' : 'required', 'string', Rule::in(array_keys(Risk::CATEGORIES))],
            'probability' => ['required', 'integer', 'between:1,5'],
            'impact' => ['required', 'integer', 'between:1,5'],
            'response_strategy' => ['required', 'string', Rule::in(array_keys(Risk::STRATEGIES))],
            'response_plan' => ['nullable', 'string', 'max:1000'],
            'owner' => ['required', 'string', 'max:150'],
            'trigger' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'description' => 'descripción del riesgo',
            'category' => 'categoría',
            'probability' => 'probabilidad',
            'impact' => 'impacto',
            'response_strategy' => 'estrategia de respuesta',
            'response_plan' => 'plan de respuesta',
            'owner' => 'responsable',
            'trigger' => 'disparador',
        ];
    }
}
