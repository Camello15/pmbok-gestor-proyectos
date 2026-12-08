<?php

namespace App\Http\Requests\Cierre;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecideClosureRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Project $project */
        $project = $this->route('project');

        return $this->user()?->can('decideAdvance', $project) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', Rule::in(['aprobar', 'rechazar'])],
            'comment' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }
}
