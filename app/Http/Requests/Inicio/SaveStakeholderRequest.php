<?php

namespace App\Http\Requests\Inicio;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class SaveStakeholderRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:150'],
            'role_or_organization' => ['required', 'string', 'max:150'],
            'contact' => ['nullable', 'string', 'max:150'],
            'power' => ['required', 'integer', 'between:1,5'],
            'interest' => ['required', 'integer', 'between:1,5'],
            'engagement_strategy' => ['required', 'string', 'max:1000'],
        ];
    }
}
