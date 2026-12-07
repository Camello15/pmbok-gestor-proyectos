<?php

namespace App\Services;

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\PhaseTemplate;
use App\Models\Project;
use App\Models\User;
use DomainException;

/**
 * Alta y edición de proyectos del portafolio (spec 003).
 */
class ProjectService
{
    public function __construct(private readonly AuditService $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Project
    {
        $manager = $this->assertManager($data['manager_id']);

        $deliverables = PhaseTemplate::orderBy('order')->get()
            ->map(fn (PhaseTemplate $t) => $t->toDeliverable())
            ->values()
            ->all();

        $project = Project::create([
            'code' => mb_strtoupper($data['code']),
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'manager_id' => (string) $manager->getKey(),
            'status' => ProjectStatus::Activo->value,
            'current_phase' => Phase::Inicio->value,
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'budget' => (float) ($data['budget'] ?? 0),
            'deliverables' => $deliverables,
            'transitions' => [],
            'phase_history' => [Phase::Inicio->value => ['started_at' => now()->toIso8601String(), 'completed_at' => null]],
        ]);

        $this->audit->record('proyecto.creado', $project, [], [
            'code' => $project->code,
            'name' => $project->name,
            'manager_id' => $project->manager_id,
            'budget' => $project->budget,
        ]);

        return $project;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Project $project, array $data): Project
    {
        if ($project->isReadOnly()) {
            throw new DomainException('El proyecto está cerrado y es de solo lectura.');
        }

        if (isset($data['manager_id'])) {
            $this->assertManager($data['manager_id']);
        }

        if (isset($data['code'])) {
            $data['code'] = mb_strtoupper($data['code']);
        }

        $editable = ['code', 'name', 'description', 'manager_id', 'start_date', 'end_date', 'budget', 'status'];
        $data = array_intersect_key($data, array_flip($editable));

        $before = [];
        foreach (array_keys($data) as $key) {
            $value = $project->{$key};
            $before[$key] = $value instanceof \BackedEnum ? $value->value : $value;
        }
        [$old, $new] = $this->audit->diff($before, $data);

        if ($new === []) {
            return $project;
        }

        $project->fill($new)->save();
        $this->audit->record('proyecto.actualizado', $project, $old, $new);

        return $project;
    }

    private function assertManager(string $id): User
    {
        $manager = User::find($id);
        if (! $manager || ! $manager->isGerente() || ! $manager->active) {
            throw new DomainException('El gerente indicado no existe, no tiene el rol de Administrador o está inactivo.');
        }

        return $manager;
    }
}
