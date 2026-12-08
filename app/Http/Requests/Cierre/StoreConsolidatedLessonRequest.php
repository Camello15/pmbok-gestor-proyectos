<?php

namespace App\Http\Requests\Cierre;

use App\Enums\PerformanceDomain;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreConsolidatedLessonRequest extends FormRequest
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
            'source_lesson_id' => ['nullable', 'string', 'max:80'],
            'what_went_well' => ['required', 'string', 'max:2000'],
            'what_to_improve' => ['required', 'string', 'max:2000'],
            'recommendation' => ['required', 'string', 'max:2000'],
            'domain' => ['required', 'string', Rule::in(array_column(PerformanceDomain::cases(), 'value'))],
        ];
    }
}
