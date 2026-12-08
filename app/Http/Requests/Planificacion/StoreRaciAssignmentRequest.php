<?php

namespace App\Http\Requests\Planificacion;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRaciAssignmentRequest extends FormRequest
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
            'item_label' => ['required', 'string', 'max:200'],
            'assignments' => ['required', 'array'],
            'assignments.*' => ['nullable', 'string', Rule::in(['R', 'A', 'C', 'I'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'item_label' => 'entregable o actividad',
            'assignments' => 'asignaciones RACI',
        ];
    }
}
