<?php

namespace App\Http\Requests\Inicio;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class ApproveProjectCharterRequest extends FormRequest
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
            'approved_by_name' => ['required', 'string', 'max:150'],
            'approved_at' => ['required', 'date'],
            'comment' => ['required', 'string', 'max:1000'],
            'evidence' => ['nullable', 'string', 'max:255'],
        ];
    }
}
