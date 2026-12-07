<?php

namespace App\Http\Requests\Planificacion;

use App\Models\BudgetItem;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBudgetItemRequest extends FormRequest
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
            'category' => ['required', 'string', Rule::in(array_keys(BudgetItem::CATEGORIES))],
            'description' => ['required', 'string', 'max:300'],
            'activity_id' => ['nullable', 'string', 'max:80'],
            'wbs_item_id' => ['nullable', 'string', 'max:80'],
            'month' => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'amount' => ['required', 'numeric', 'min:0'],
        ];
    }
}
