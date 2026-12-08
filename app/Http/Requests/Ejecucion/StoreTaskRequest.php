<?php

namespace App\Http\Requests\Ejecucion;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
            'activity_id' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', 'string', Rule::in(array_keys(Task::STATUSES))],
            'responsible' => ['nullable', 'string', 'max:150'],
            'percent_complete' => ['nullable', 'integer', 'between:0,100'],
        ];
    }
}
