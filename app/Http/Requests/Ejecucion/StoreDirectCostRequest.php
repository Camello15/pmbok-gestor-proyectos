<?php

namespace App\Http\Requests\Ejecucion;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class StoreDirectCostRequest extends FormRequest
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
            'task_id' => ['nullable', 'string'],
            'concept' => ['required', 'string', 'max:200'],
            'category' => ['nullable', 'string', 'max:100'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'gt:0'],
        ];
    }
}
