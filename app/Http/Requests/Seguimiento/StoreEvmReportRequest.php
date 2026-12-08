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
        return ['cutoff_date' => ['required', 'date_format:Y-m-d']];
    }
}
