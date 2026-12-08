<?php

namespace App\Http\Requests\Ejecucion;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class RejectClientDeliverableRequest extends FormRequest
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
            'reviewed_by' => ['nullable', 'string', 'max:150'],
            'reviewed_at' => ['nullable', 'date', 'before_or_equal:today'],
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }
}
