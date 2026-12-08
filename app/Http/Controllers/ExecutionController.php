<?php

namespace App\Http\Controllers;

use App\Http\Requests\Ejecucion\AcceptClientDeliverableRequest;
use App\Http\Requests\Ejecucion\RejectClientDeliverableRequest;
use App\Http\Requests\Ejecucion\StoreClientDeliverableRequest;
use App\Http\Requests\Ejecucion\StoreDirectCostRequest;
use App\Http\Requests\Ejecucion\StoreExecutionTeamMemberRequest;
use App\Http\Requests\Ejecucion\StoreIncidentRequest;
use App\Http\Requests\Ejecucion\StoreTaskRequest;
use App\Http\Requests\Ejecucion\StoreTimeEntryRequest;
use App\Http\Requests\Ejecucion\UpdateIncidentRequest;
use App\Http\Requests\Ejecucion\UpdateTaskRequest;
use App\Models\ClientDeliverable;
use App\Models\Incident;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\ExecutionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ExecutionController extends Controller
{
    public function __construct(private readonly ExecutionService $execution) {}

    public function syncBaselineTasks(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('manage', $project);

        /** @var User $user */
        $user = $request->user();

        try {
            $count = $this->execution->syncTasksFromBaseline($project, $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['task' => $e->getMessage()]);
        }

        $message = $count > 0
            ? "Se derivaron {$count} tareas desde la línea base vigente."
            : 'Todas las actividades de la línea base ya están en el tablero.';

        return redirect()->route('projects.show', $project)->with('status', $message);
    }

    public function storeTask(StoreTaskRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('manage', $project);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->execution->createTask($project, $request->validated(), $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['task' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Tarea agregada al tablero Kanban.');
    }

    public function updateTask(UpdateTaskRequest $request, Project $project, Task $task): RedirectResponse
    {
        $this->authorize('manage', $project);
        abort_if((string) $task->project_id !== (string) $project->getKey(), 404);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->execution->updateTask($project, $task, $request->validated(), $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['task' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Tarea actualizada.');
    }

    public function storeTeamMember(StoreExecutionTeamMemberRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('manage', $project);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->execution->addTeamMember($project, $request->validated(), $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['cost' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Miembro del equipo registrado con tarifa por hora.');
    }

    public function storeTimeEntry(StoreTimeEntryRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('manage', $project);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->execution->recordTimeEntry($project, $request->validated(), $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['cost' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Horas registradas y costo real actualizado.');
    }

    public function storeDirectCost(StoreDirectCostRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('manage', $project);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->execution->recordDirectCost($project, $request->validated(), $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['cost' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Costo directo registrado.');
    }

    public function storeIncident(StoreIncidentRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('manage', $project);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->execution->createIncident($project, $request->validated(), $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['incident' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Incidente registrado.');
    }

    public function updateIncident(UpdateIncidentRequest $request, Project $project, Incident $incident): RedirectResponse
    {
        $this->authorize('manage', $project);
        abort_if((string) $incident->project_id !== (string) $project->getKey(), 404);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->execution->updateIncident($project, $incident, $request->validated(), $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['incident' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Incidente actualizado.');
    }

    public function storeClientDeliverable(StoreClientDeliverableRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('manage', $project);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->execution->createClientDeliverable($project, $request->validated(), $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['client_deliverable' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Entregable del producto creado.');
    }

    public function presentClientDeliverable(Request $request, Project $project, ClientDeliverable $clientDeliverable): RedirectResponse
    {
        $this->authorize('manage', $project);
        abort_if((string) $clientDeliverable->project_id !== (string) $project->getKey(), 404);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->execution->presentClientDeliverable($project, $clientDeliverable, $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['client_deliverable' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Entregable presentado al cliente para revisión.');
    }

    public function acceptClientDeliverable(AcceptClientDeliverableRequest $request, Project $project, ClientDeliverable $clientDeliverable): RedirectResponse
    {
        $this->authorize('manage', $project);
        abort_if((string) $clientDeliverable->project_id !== (string) $project->getKey(), 404);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->execution->acceptClientDeliverable($project, $clientDeliverable, $request->validated(), $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['client_deliverable' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Aceptación del cliente registrada.');
    }

    public function rejectClientDeliverable(RejectClientDeliverableRequest $request, Project $project, ClientDeliverable $clientDeliverable): RedirectResponse
    {
        $this->authorize('manage', $project);
        abort_if((string) $clientDeliverable->project_id !== (string) $project->getKey(), 404);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->execution->rejectClientDeliverable($project, $clientDeliverable, $request->validated(), $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['client_deliverable' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Rechazo registrado; el entregable volvió a trabajo.');
    }
}
