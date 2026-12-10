<?php

namespace App\Http\Requests\Seguimiento;

use App\Models\Project;
use App\Models\Risk;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRiskRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Project $project */
        $project = $this->route('project');

        return $this->user()?->can('manage', $project) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'description' => ['required', 'string'],
            'category' => ['required', 'string', Rule::in(array_keys(Risk::CATEGORIES))],
            'probability' => ['required', 'integer', 'between:1,5'],
            'impact' => ['required', 'integer', 'between:1,5'],
            'response_strategy' => ['required', 'string', Rule::in(Risk::RESPONSE_STRATEGIES)],
            'response_plan' => ['required', 'string'],
            'owner' => ['required', 'string'],
            'trigger' => ['required', 'string'],
            'status' => ['required', 'string', Rule::in(array_keys(Risk::STATUSES))],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'description' => 'descripción',
            'category' => 'categoría',
            'probability' => 'probabilidad',
            'impact' => 'impacto',
            'response_strategy' => 'estrategia de respuesta',
            'response_plan' => 'plan de respuesta',
            'owner' => 'responsable',
            'trigger' => 'disparador',
            'status' => 'estado',
        ];
    }
}
