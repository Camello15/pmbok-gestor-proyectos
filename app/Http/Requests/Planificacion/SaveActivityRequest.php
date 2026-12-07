<?php

namespace App\Http\Requests\Planificacion;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class SaveActivityRequest extends FormRequest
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
            'scope_ref' => ['nullable', 'string', 'max:80'],
            'name' => ['required', 'string', 'max:180'],
            'responsible' => ['required', 'string', 'max:150'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_milestone' => ['nullable', 'boolean'],
            'predecessor_ids' => ['nullable', 'array'],
            'predecessor_ids.*' => ['string'],
        ];
    }
}
