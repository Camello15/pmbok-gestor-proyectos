<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PhaseDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('decideAdvance', $this->route('project')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:aprobar,rechazar'],
            'comment' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['decision' => 'decisión', 'comment' => 'comentario'];
    }
}
