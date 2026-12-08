<?php

namespace App\Services;

use App\Models\CommunicationItem;
use App\Models\Project;
use App\Models\QualityCriterion;
use App\Models\RaciAssignment;
use App\Models\Risk;
use App\Models\Stakeholder;
use App\Models\TeamMember;
use App\Models\User;
use DomainException;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Spec 006 · entrega 3: matriz RACI, registro de riesgos, plan de comunicaciones y criterios de calidad.
 * No forman parte de las líneas base: siguen siendo editables después de aprobarlas.
 * Cada registro completa su entregable de Planificación al tener al menos una fila y lo reabre al quedar vacío.
 */
class PlanningRegistersService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly PhaseService $phases,
    ) {}

    /**
     * @param  array{item_label: string, assignments?: array<string, ?string>}  $data
     */
    public function createRaciRow(Project $project, array $data, User $actor): RaciAssignment
    {
        $this->assertWritable($project);
        $projectId = (string) $project->getKey();

        $assignments = array_filter(
            array_map(fn ($v) => is_string($v) ? strtoupper(trim($v)) : '', $data['assignments'] ?? []),
            fn ($v) => $v !== '',
        );

        $memberIds = TeamMember::where('project_id', $projectId)->get()->map(fn ($m) => (string) $m->getKey())->all();
        if ($memberIds === []) {
            throw new DomainException('Registre primero los miembros del equipo para armar la matriz RACI.');
        }
        foreach ($assignments as $memberId => $role) {
            if (! in_array((string) $memberId, $memberIds, true)) {
                throw new DomainException('La matriz RACI incluye un miembro que no pertenece al equipo del proyecto.');
            }
            if (! array_key_exists($role, RaciAssignment::ROLES)) {
                throw new DomainException("«{$role}» no es una letra RACI válida (R, A, C o I).");
            }
        }

        $approvers = count(array_filter($assignments, fn ($v) => $v === 'A'));
        if ($approvers !== 1) {
            throw new DomainException("Cada fila de la matriz RACI debe tener exactamente un Aprobador (A); esta fila tiene {$approvers}.");
        }

        $row = RaciAssignment::create([
            'project_id' => $projectId,
            'item_label' => $data['item_label'],
            'assignments' => $assignments,
        ]);

        $this->audit->record('planificacion.raci_registrada', $row, [], ['item_label' => $row->item_label, 'assignments' => $assignments], $actor, $projectId);
        $this->sync($project, 'matriz_raci', RaciAssignment::class, $actor);

        return $row;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createRisk(Project $project, array $data, User $actor): Risk
    {
        $this->assertWritable($project);
        $projectId = (string) $project->getKey();

        $risk = Risk::create(['project_id' => $projectId, ...$this->riskAttributes($data)]);

        $this->audit->record('planificacion.riesgo_registrado', $risk, [], [
            'description' => $risk->description, 'severity' => $risk->severity, 'level' => $risk->severity_level,
        ], $actor, $projectId);
        $this->sync($project, 'registro_riesgos', Risk::class, $actor);

        return $risk;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateRisk(Project $project, Risk $risk, array $data, User $actor): Risk
    {
        $this->assertWritable($project);

        $fields = ['probability', 'impact', 'severity', 'severity_level', 'response_strategy', 'response_plan', 'owner', 'trigger'];
        $before = $risk->only($fields);
        $risk->fill($this->riskAttributes(array_merge($risk->only(['description', 'category']), $data)));
        $risk->save();

        [$old, $new] = $this->audit->diff($before, $risk->only($fields));
        if ($new !== []) {
            $this->audit->record('planificacion.riesgo_actualizado', $risk, $old, $new, $actor, (string) $project->getKey());
        }

        return $risk;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCommunication(Project $project, array $data, User $actor): CommunicationItem
    {
        $this->assertWritable($project);
        $projectId = (string) $project->getKey();

        $stakeholder = Stakeholder::where('project_id', $projectId)->find($data['stakeholder_id']);
        if ($stakeholder === null) {
            throw new DomainException('El interesado elegido no pertenece a este proyecto.');
        }

        $item = CommunicationItem::create([
            'project_id' => $projectId,
            'stakeholder_id' => (string) $stakeholder->getKey(),
            'information' => $data['information'],
            'frequency' => $data['frequency'],
            'channel' => $data['channel'],
            'responsible' => $data['responsible'],
        ]);

        $this->audit->record('planificacion.comunicacion_registrada', $item, [], [
            'stakeholder' => $stakeholder->name, 'information' => $item->information, 'frequency' => $item->frequency,
        ], $actor, $projectId);
        $this->sync($project, 'plan_comunicaciones', CommunicationItem::class, $actor);

        return $item;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createQualityCriterion(Project $project, array $data, User $actor): QualityCriterion
    {
        $this->assertWritable($project);
        $projectId = (string) $project->getKey();

        $criterion = QualityCriterion::create([
            'project_id' => $projectId,
            'deliverable_name' => $data['deliverable_name'],
            'quality_standard' => $data['quality_standard'],
            'acceptance_criteria' => $data['acceptance_criteria'],
            'verification_method' => $data['verification_method'] ?? null,
        ]);

        $this->audit->record('planificacion.criterio_calidad_registrado', $criterion, [], [
            'deliverable_name' => $criterion->deliverable_name, 'acceptance_criteria' => $criterion->acceptance_criteria,
        ], $actor, $projectId);
        $this->sync($project, 'criterios_calidad', QualityCriterion::class, $actor);

        return $criterion;
    }

    /**
     * Elimina una fila de cualquiera de los cuatro registros y reabre su entregable si queda vacío.
     */
    public function delete(Project $project, Model $row, User $actor): void
    {
        $this->assertWritable($project);
        $projectId = (string) $project->getKey();

        [$key, $action] = match ($row::class) {
            RaciAssignment::class => ['matriz_raci', 'planificacion.raci_eliminada'],
            Risk::class => ['registro_riesgos', 'planificacion.riesgo_eliminado'],
            CommunicationItem::class => ['plan_comunicaciones', 'planificacion.comunicacion_eliminada'],
            QualityCriterion::class => ['criterios_calidad', 'planificacion.criterio_calidad_eliminado'],
            default => throw new DomainException('Registro de planificación desconocido.'),
        };

        $snapshot = $row->attributesToArray();
        $row->delete();

        $this->audit->record($action, $row, $snapshot, [], $actor, $projectId);
        $this->sync($project, $key, $row::class, $actor);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function riskAttributes(array $data): array
    {
        $assessment = Risk::assess((int) $data['probability'], (int) $data['impact']);

        return [
            'description' => $data['description'],
            'category' => $data['category'],
            'probability' => (int) $data['probability'],
            'impact' => (int) $data['impact'],
            'severity' => $assessment['severity'],
            'severity_level' => $assessment['level'],
            'response_strategy' => $data['response_strategy'],
            'response_plan' => $data['response_plan'] ?? null,
            'owner' => $data['owner'],
            'trigger' => $data['trigger'] ?? null,
        ];
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function sync(Project $project, string $key, string $model, User $actor): void
    {
        $count = $model::where('project_id', (string) $project->getKey())->count();

        if ($count > 0) {
            $this->phases->completeDeliverable($project, $key, $actor, "{$count} registro(s)");
        } else {
            $this->phases->reopenDeliverable($project, $key, $actor);
        }
    }

    private function assertWritable(Project $project): void
    {
        if ($project->isReadOnly()) {
            throw new DomainException('El proyecto está cerrado y es de solo lectura.');
        }
    }
}
