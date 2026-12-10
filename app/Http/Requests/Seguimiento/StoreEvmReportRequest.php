<?php

namespace App\Http\Requests\Seguimiento;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class StoreEvmReportRequest extends FormRequest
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
        return ['cutoff_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today']];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['cutoff_date' => 'fecha de corte'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['cutoff_date.before_or_equal' => 'La fecha de corte no puede ser posterior a hoy: los costos y el avance reales aún no existen.'];
    }
}
