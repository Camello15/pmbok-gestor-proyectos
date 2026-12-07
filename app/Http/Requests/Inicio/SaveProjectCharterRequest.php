<?php

namespace App\Http\Requests\Inicio;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class SaveProjectCharterRequest extends FormRequest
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
            'objective' => ['required', 'string', 'max:2000'],
            'business_justification' => ['required', 'string', 'max:2000'],
            'high_level_scope' => ['required', 'string', 'max:3000'],
            'preliminary_budget' => ['required', 'numeric', 'min:0'],
            'preliminary_start_date' => ['required', 'date'],
            'preliminary_end_date' => ['required', 'date', 'after_or_equal:preliminary_start_date'],
            'sponsor_name' => ['required', 'string', 'max:150'],
            'assumptions' => ['nullable', 'string', 'max:2000'],
            'constraints' => ['nullable', 'string', 'max:2000'],
            'success_criteria' => ['required', 'string', 'max:2000'],
        ];
    }
}
