<?php

namespace App\Http\Requests;

use App\Enums\ProjectStatus;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta (POST) y edición (PUT) de proyectos por el Superadmin.
 */
class ProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            ? $this->user()?->can('update', $project) ?? false
            : $this->user()?->can('create', Project::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['code' => mb_strtoupper(trim((string) $this->input('code')))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $project = $this->route('project');
        $unique = Rule::unique('projects', 'code');
        if ($project instanceof Project) {
            $unique->ignore($project->getKey(), '_id');
        }

        return [
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9-]+$/', $unique],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'manager_id' => ['required', 'string'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'budget' => ['required', 'numeric', 'min:0'],
            'status' => [$project instanceof Project ? 'required' : 'prohibited', Rule::in([ProjectStatus::Activo->value, ProjectStatus::Suspendido->value])],
        ];
    }

    public function attributes(): array
    {
        return [
            'code' => 'código',
            'name' => 'nombre',
            'description' => 'descripción',
            'manager_id' => 'gerente',
            'start_date' => 'fecha de inicio',
            'end_date' => 'fecha de fin',
            'budget' => 'presupuesto',
            'status' => 'estado',
        ];
    }

    public function messages(): array
    {
        return ['code.regex' => 'El código solo admite letras mayúsculas, números y guiones (p. ej. PRY-001).'];
    }
}
