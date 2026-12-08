<?php

namespace App\Http\Requests\Ejecucion;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClientDeliverableRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
            'scope_ref_type' => ['nullable', 'string', Rule::in(['wbs', 'backlog'])],
            'scope_ref_id' => ['nullable', 'string', 'max:80'],
        ];
    }
}
