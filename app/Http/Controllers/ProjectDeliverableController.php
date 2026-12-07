<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use App\Services\PhaseService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Marcado manual de entregables configurados por la PMO (los que no gestiona
 * automáticamente una spec de fase). Solo el gerente asignado y solo en la fase actual.
 */
class ProjectDeliverableController extends Controller
{
    public function __construct(private readonly PhaseService $phases) {}

    public function update(Request $request, Project $project, string $key): RedirectResponse
    {
        $this->authorize('manage', $project);

        $data = $request->validate([
            'completed' => ['required', 'boolean'],
            'evidence' => ['nullable', 'string', 'max:500'],
        ], [], ['evidence' => 'evidencia']);

        $deliverable = collect($project->deliverables)->firstWhere('key', $key);
        abort_if($deliverable === null, 404);

        if ($deliverable['auto']) {
            return back()->withErrors(['deliverable' => "«{$deliverable['name']}» se completa automáticamente desde su sección de la fase."]);
        }
        if ($deliverable['phase'] !== $project->current_phase->value) {
            return back()->withErrors(['deliverable' => 'Solo se pueden modificar los entregables de la fase actual.']);
        }

        /** @var User $user */
        $user = $request->user();

        try {
            $request->boolean('completed')
                ? $this->phases->completeDeliverable($project, $key, $user, $data['evidence'] ?? null)
                : $this->phases->reopenDeliverable($project, $key, $user);
        } catch (DomainException $e) {
            return back()->withErrors(['deliverable' => $e->getMessage()]);
        }

        return back()->with('status', 'Entregable actualizado.');
    }
}
