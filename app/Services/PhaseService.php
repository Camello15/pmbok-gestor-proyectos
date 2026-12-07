<?php

namespace App\Services;

use App\Enums\Phase;
use App\Models\Project;
use App\Models\User;
use DomainException;

/**
 * Motor de fases (spec 003). Contrato público para las specs 004-009 en
 * specs/003-portafolio-fases/contracts/phase-service.md.
 *
 * Flujo: el gerente completa los entregables obligatorios de la fase actual,
 * solicita el paso de fase y el Superadmin (PMO) lo aprueba o rechaza con comentario.
 */
class PhaseService
{
    public function __construct(private readonly AuditService $audit) {}

    /**
     * Marca un entregable como completo. Las specs de fase (004-009) lo llaman cuando
     * su artefacto queda listo (p. ej. 'acta_constitucion' al aprobar el acta).
     */
    public function completeDeliverable(Project $project, string $key, User $actor, ?string $evidence = null): Project
    {
        return $this->setDeliverable($project, $key, true, $actor, $evidence);
    }

    /**
     * Revierte un entregable a pendiente (p. ej. si el acta vuelve a borrador).
     */
    public function reopenDeliverable(Project $project, string $key, User $actor): Project
    {
        return $this->setDeliverable($project, $key, false, $actor, null);
    }

    public function requestAdvance(Project $project, User $actor, ?string $comment = null): Project
    {
        $this->assertWritable($project);

        if ($project->current_phase->isLast()) {
            throw new DomainException('El proyecto está en la fase de Cierre; el cierre formal se realiza desde la fase de Cierre (spec 009).');
        }
        if ($project->pendingTransition() !== null) {
            throw new DomainException('Ya existe una solicitud de paso de fase pendiente de aprobación.');
        }
        $pending = $project->pendingRequiredDeliverables();
        if ($pending !== []) {
            $names = implode(', ', array_column($pending, 'name'));
            throw new DomainException("No se puede solicitar el paso de fase: faltan entregables obligatorios ({$names}).");
        }

        $next = $project->current_phase->next();
        $transition = [
            'id' => bin2hex(random_bytes(8)),
            'from' => $project->current_phase->value,
            'to' => $next?->value,
            'status' => 'pendiente',
            'requested_by' => (string) $actor->getKey(),
            'requested_by_name' => $actor->name,
            'requested_at' => now()->toIso8601String(),
            'request_comment' => $comment,
            'decided_by' => null,
            'decided_by_name' => null,
            'decided_at' => null,
            'decision_comment' => null,
        ];

        $transitions = $project->transitions ?? [];
        $transitions[] = $transition;
        $project->transitions = $transitions;
        $project->save();

        $this->audit->record('fase.paso_solicitado', $project, [], [
            'from' => $transition['from'], 'to' => $transition['to'], 'comment' => $comment,
        ], $actor);

        return $project;
    }

    public function approveAdvance(Project $project, User $approver, string $comment): Project
    {
        return $this->decide($project, $approver, $comment, true);
    }

    public function rejectAdvance(Project $project, User $approver, string $comment): Project
    {
        return $this->decide($project, $approver, $comment, false);
    }

    /**
     * Datos para el indicador de progreso del ciclo de vida.
     *
     * @return array<int, array{phase: Phase, state: string, required_total: int, required_done: int, pending: array<int, string>}>
     */
    public function progress(Project $project): array
    {
        $out = [];
        foreach (Phase::cases() as $phase) {
            $deliverables = $project->deliverablesFor($phase);
            $required = array_filter($deliverables, fn ($d) => $d['required']);
            $done = array_filter($required, fn ($d) => $d['completed']);

            $state = match (true) {
                $phase->order() < $project->current_phase->order() => 'completada',
                $phase === $project->current_phase => 'en_curso',
                default => 'pendiente',
            };

            $out[] = [
                'phase' => $phase,
                'state' => $state,
                'required_total' => count($required),
                'required_done' => count($done),
                'pending' => array_values(array_column(
                    array_filter($required, fn ($d) => ! $d['completed']),
                    'name',
                )),
            ];
        }

        return $out;
    }

    private function decide(Project $project, User $approver, string $comment, bool $approved): Project
    {
        $this->assertWritable($project);

        if (trim($comment) === '') {
            throw new DomainException('El comentario de la decisión es obligatorio.');
        }

        $transitions = $project->transitions ?? [];
        $index = null;
        foreach ($transitions as $i => $t) {
            if ($t['status'] === 'pendiente') {
                $index = $i;
            }
        }
        if ($index === null) {
            throw new DomainException('No hay ninguna solicitud de paso de fase pendiente.');
        }

        $transition = $transitions[$index];

        if ($approved) {
            // Se vuelve a comprobar por si un entregable se reabrió después de la solicitud.
            if ($project->pendingRequiredDeliverables() !== []) {
                throw new DomainException('No se puede aprobar: hay entregables obligatorios pendientes en la fase actual.');
            }
        }

        $now = now()->toIso8601String();
        $transitions[$index] = array_merge($transition, [
            'status' => $approved ? 'aprobada' : 'rechazada',
            'decided_by' => (string) $approver->getKey(),
            'decided_by_name' => $approver->name,
            'decided_at' => $now,
            'decision_comment' => $comment,
        ]);
        $project->transitions = $transitions;

        if ($approved) {
            $history = $project->phase_history ?? [];
            $history[$transition['from']] = array_merge($history[$transition['from']] ?? [], ['completed_at' => $now]);
            $history[$transition['to']] = ['started_at' => $now, 'completed_at' => null];
            $project->phase_history = $history;
            $project->current_phase = Phase::from($transition['to']);
        }

        $project->save();

        $this->audit->record(
            $approved ? 'fase.paso_aprobado' : 'fase.paso_rechazado',
            $project,
            ['current_phase' => $transition['from']],
            ['current_phase' => $approved ? $transition['to'] : $transition['from'], 'comment' => $comment],
            $approver,
        );

        return $project;
    }

    private function setDeliverable(Project $project, string $key, bool $completed, User $actor, ?string $evidence): Project
    {
        $this->assertWritable($project);

        $deliverables = $project->deliverables ?? [];
        $found = false;
        foreach ($deliverables as $i => $d) {
            if ($d['key'] !== $key) {
                continue;
            }
            $found = true;
            if ((bool) $d['completed'] === $completed) {
                return $project;
            }
            $deliverables[$i] = array_merge($d, [
                'completed' => $completed,
                'completed_at' => $completed ? now()->toIso8601String() : null,
                'completed_by' => $completed ? (string) $actor->getKey() : null,
                'completed_by_name' => $completed ? $actor->name : null,
                'evidence' => $completed ? $evidence : null,
            ]);
        }

        if (! $found) {
            throw new DomainException("El proyecto no tiene el entregable '{$key}'.");
        }

        $project->deliverables = $deliverables;
        $project->save();

        $this->audit->record(
            $completed ? 'entregable.completado' : 'entregable.reabierto',
            $project,
            ['deliverable' => $key, 'completed' => ! $completed],
            ['deliverable' => $key, 'completed' => $completed, 'evidence' => $evidence],
            $actor,
        );

        return $project;
    }

    private function assertWritable(Project $project): void
    {
        if ($project->isReadOnly()) {
            throw new DomainException('El proyecto está cerrado y es de solo lectura.');
        }
    }
}
