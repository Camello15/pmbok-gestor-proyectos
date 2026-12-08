<?php

namespace App\Http\Requests\Ejecucion;

use App\Models\Incident;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIncidentRequest extends FormRequest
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
            'description' => ['required', 'string', 'max:2000'],
            'priority' => ['required', 'string', Rule::in(array_keys(Incident::PRIORITIES))],
            'owner' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'string', Rule::in(array_keys(Incident::STATUSES))],
            'resolution' => ['nullable', 'string', 'max:2000'],
            'reported_by_client' => ['nullable', 'boolean'],
        ];
    }
}
