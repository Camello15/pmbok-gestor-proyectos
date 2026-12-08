<?php

namespace App\Http\Requests\Ejecucion;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class AcceptClientDeliverableRequest extends FormRequest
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
            'reviewed_by' => ['required', 'string', 'max:150'],
            'reviewed_at' => ['required', 'date', 'before_or_equal:today'],
            'review_comment' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
