<?php

namespace App\Http\Requests\Seguimiento;

use App\Models\ChangeRequest as ChangeRequestModel;
use App\Models\Project;
use App\Services\ChangeRequestService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreChangeRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $rawDeliverables = $this->input('affected_deliverables_text', '');
        $deliverables = preg_split('/\R/', (string) $rawDeliverables) ?: [];
        $deliverables = array_values(array_filter(array_map('trim', $deliverables), static fn (string $value): bool => $value !== ''));

        $this->merge(['affected_deliverables' => $deliverables]);

        if ($this->input('type') !== 'alcance') {
            $this->request->remove('scope_change');

            return;
        }

        $scope = $this->input('scope_change', []);
        if (! is_array($scope)) {
            return;
        }
        if (($scope['operation'] ?? null) === 'add') {
            unset($scope['target_ref']);
        }
        if (($scope['operation'] ?? null) === 'remove') {
            unset($scope['new_item']);
        }
        if (($scope['kind'] ?? null) === 'wbs' && isset($scope['new_item']) && is_array($scope['new_item'])) {
            unset($scope['new_item']['priority'], $scope['new_item']['story_points'], $scope['new_item']['order'], $scope['new_item']['title']);
        }
        if (($scope['kind'] ?? null) === 'backlog' && isset($scope['new_item']) && is_array($scope['new_item'])) {
            unset($scope['new_item']['name'], $scope['new_item']['deliverable_description']);
        }
        $this->merge(['scope_change' => $scope]);
    }

    public function authorize(): bool
    {
        /** @var Project $project */
        $project = $this->route('project');

        return $this->user()?->can('manage', $project) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $scope = $this->input('scope_change', []);
        $operation = is_array($scope) ? ($scope['operation'] ?? null) : null;
        $kind = is_array($scope) ? ($scope['kind'] ?? null) : null;
        $needsTarget = $this->input('type') === 'alcance' && in_array($operation, ['remove', 'replace'], true);
        $needsItem = $this->input('type') === 'alcance' && in_array($operation, ['add', 'replace'], true);

        return [
            'description' => ['required', 'string'],
            'justification' => ['required', 'string'],
            'type' => ['required', 'string', Rule::in(array_keys(ChangeRequestModel::TYPES))],
            'impact_days' => ['required', 'integer', 'min:0'],
            'impact_cost' => ['required', 'numeric', 'min:0'],
            'affected_deliverables' => ['required', 'array', 'min:1'],
            'affected_deliverables.*' => ['string'],
            'scope_change' => ['required_if:type,alcance', 'array'],
            'scope_change.operation' => ['required_if:type,alcance', Rule::in(['add', 'remove', 'replace'])],
            'scope_change.kind' => ['required_if:type,alcance', Rule::in(['wbs', 'backlog'])],
            'scope_change.target_ref' => [$needsTarget ? 'required' : 'nullable', 'string', 'regex:/^(wbs|backlog):[^:]+$/'],
            'scope_change.new_item' => [$needsItem ? 'required' : 'prohibited', 'array'],
            'scope_change.new_item.code' => [$needsItem ? 'required' : 'prohibited', 'string', 'max:80'],
            'scope_change.new_item.name' => [$needsItem && $kind === 'wbs' ? 'required' : 'prohibited', 'string', 'max:200'],
            'scope_change.new_item.title' => [$needsItem && $kind === 'backlog' ? 'required' : 'prohibited', 'string', 'max:200'],
            'scope_change.new_item.description' => ['nullable', 'string', 'max:2000'],
            'scope_change.new_item.deliverable_description' => [$needsItem && $kind === 'wbs' ? 'required' : 'prohibited', 'string', 'max:2000'],
            'scope_change.new_item.priority' => [$needsItem && $kind === 'backlog' ? 'required' : 'prohibited', Rule::in(['alta', 'media', 'baja'])],
            'scope_change.new_item.story_points' => [$needsItem && $kind === 'backlog' ? 'required' : 'prohibited', 'integer', 'min:1'],
            'scope_change.new_item.order' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * Comprueba al registrar, y no solo al aprobar, que un impacto en días
     * identifica actividades de la línea base vigente por nombre exacto.
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || (int) $this->input('impact_days') <= 0) {
                return;
            }

            /** @var Project $project */
            $project = $this->route('project');
            $baseline = app(ChangeRequestService::class)->latestBaseline($project);
            $activities = $baseline === null ? [] : ($baseline->activities ?? []);
            $names = array_map(static fn (array $activity): string => (string) ($activity['name'] ?? ''), $activities);
            $counts = array_count_values($names);

            foreach ((array) $this->input('affected_deliverables', []) as $target) {
                if (($counts[(string) $target] ?? 0) !== 1) {
                    $validator->errors()->add(
                        'affected_deliverables',
                        "La actividad afectada '{$target}' no coincide de forma única con la línea base vigente. Escriba el nombre exacto de la actividad.",
                    );
                }
            }
        }];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'description' => 'descripción',
            'justification' => 'justificación',
            'type' => 'tipo',
            'impact_days' => 'impacto en días',
            'impact_cost' => 'impacto en costo',
            'affected_deliverables' => 'entregables afectados',
            'affected_deliverables.*' => 'entregable afectado',
            'scope_change.operation' => 'operación de alcance',
            'scope_change.kind' => 'tipo de elemento',
            'scope_change.target_ref' => 'elemento de la línea base',
            'scope_change.new_item' => 'nuevo elemento',
            'scope_change.new_item.code' => 'código',
            'scope_change.new_item.name' => 'nombre',
            'scope_change.new_item.title' => 'título',
            'scope_change.new_item.deliverable_description' => 'descripción del entregable',
            'scope_change.new_item.priority' => 'prioridad',
            'scope_change.new_item.story_points' => 'story points',
        ];
    }
}
