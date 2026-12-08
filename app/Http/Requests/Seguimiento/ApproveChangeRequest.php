<?php

namespace App\Http\Requests\Seguimiento;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class ApproveChangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Project $project */
        $project = $this->route('project');

        return $this->user()?->can('decideAdvance', $project) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['comment' => ['required', 'string']];
    }
}
