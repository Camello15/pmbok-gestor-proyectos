<?php

namespace App\Http\Requests\Ejecucion;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class StoreExecutionTeamMemberRequest extends FormRequest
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
            'role' => ['required', 'string', 'max:120'],
            'hourly_rate' => ['required', 'numeric', 'gt:0'],
        ];
    }
}
