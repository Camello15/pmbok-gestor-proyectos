<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Risk;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Collection;

class RiskService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly PhaseService $phases,
    ) {}

    /** @return Collection<int, Risk> */
    public function forProject(Project $project): Collection
    {
        return Risk::where('project_id', (string) $project->getKey())
            ->orderByDesc('created_at')
            ->get();
    }

    /** @param array<string, mixed> $data */
    public function create(Project $project, array $data, User $actor): Risk
    {
        $this->assertProjectWritable($project);
        $probability = (int) $data['probability'];
        $impact = (int) $data['impact'];
        $severity = Risk::severityFor($probability, $impact);

        $risk = Risk::create([
            'project_id' => (string) $project->getKey(),
            'description' => $data['description'],
            'category' => $data['category'],
            'probability' => $probability,
            'impact' => $impact,
            'severity' => $severity,
            'severity_level' => Risk::levelForSeverity($severity),
            'response_strategy' => $data['response_strategy'],
            'response_plan' => $data['response_plan'],
            'owner' => $data['owner'],
            'trigger' => $data['trigger'],
            'status' => $data['status'],
        ]);

        $this->audit->record(
            'seguimiento.riesgo_creado',
            $risk,
            [],
            $risk->only([
                'description', 'category', 'probability', 'impact', 'severity', 'severity_level',
                'response_strategy', 'response_plan', 'owner', 'trigger', 'status',
            ]),
            $actor,
            (string) $project->getKey(),
        );

        return $risk;
    }

    public function updateStatus(Project $project, Risk $risk, string $status, User $actor): Risk
    {
        $this->assertProjectWritable($project);

        if ((string) $risk->project_id !== (string) $project->getKey()) {
            throw new DomainException('El riesgo no pertenece a este proyecto.');
        }

        if (! array_key_exists($status, Risk::STATUSES)) {
            throw new DomainException('El estado seleccionado no está definido para el seguimiento de riesgos.');
        }

        if ($risk->status === $status) {
            return $risk;
        }

        $before = ['status' => $risk->status];
        $risk->status = $status;
        $risk->save();

        $this->audit->record(
            'seguimiento.riesgo_estado_actualizado',
            $risk,
            $before,
            ['status' => $risk->status],
            $actor,
            (string) $project->getKey(),
        );

        $this->phases->completeDeliverable(
            $project,
            'seguimiento_riesgos',
            $actor,
            "Estado del riesgo actualizado a {$risk->statusLabel()}.",
        );

        return $risk;
    }

    private function assertProjectWritable(Project $project): void
    {
        if ($project->isReadOnly()) {
            throw new DomainException('El proyecto está cerrado y es de solo lectura.');
        }
    }
}
