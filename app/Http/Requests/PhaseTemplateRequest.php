<?php

namespace App\Http\Requests;

use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PhaseTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperadmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'phase' => ['required', Rule::enum(Phase::class)],
            'key' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/', 'unique:phase_templates,key'],
            'name' => ['required', 'string', 'max:150'],
            'domain' => ['required', Rule::enum(PerformanceDomain::class)],
            'required' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['phase' => 'fase', 'key' => 'clave', 'name' => 'nombre', 'domain' => 'dominio de desempeño', 'required' => 'obligatorio'];
    }

    public function messages(): array
    {
        return ['key.regex' => 'La clave solo admite minúsculas, números y guiones bajos (p. ej. plan_pruebas).'];
    }
}
