<?php

namespace App\Http\Requests\Seguimiento;

use App\Enums\PerformanceDomain;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLessonLearnedRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Project $project */
        $project = $this->route('project');

        return $this->user()?->can('manage', $project) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'situation' => ['required', 'string'],
            'what_worked_or_not' => ['required', 'string'],
            'recommendation' => ['required', 'string'],
            'domain' => ['required', 'string', Rule::enum(PerformanceDomain::class)],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'situation' => 'situación',
            'what_worked_or_not' => 'qué funcionó o no',
            'recommendation' => 'recomendación',
            'domain' => 'dominio PMBOK',
        ];
    }
}
