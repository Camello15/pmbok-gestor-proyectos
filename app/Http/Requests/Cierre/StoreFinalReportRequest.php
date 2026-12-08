<?php

namespace App\Http\Requests\Cierre;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class StoreFinalReportRequest extends FormRequest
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
            'conclusion' => ['required', 'string', 'min:10', 'max:4000'],
        ];
    }
}
