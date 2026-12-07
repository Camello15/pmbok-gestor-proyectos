<?php

namespace App\Http\Requests\Planificacion;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class StoreWbsItemRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:30', 'regex:/^\d+(\.\d+)*$/'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1500'],
            'deliverable_description' => ['required', 'string', 'max:500'],
        ];
    }
}
