<?php

namespace App\Http\Controllers;

use App\Http\Requests\Planificacion\ApproveBaselineRequest;
use App\Http\Requests\Planificacion\SaveActivityRequest;
use App\Http\Requests\Planificacion\SaveApproachRequest;
use App\Http\Requests\Planificacion\StoreBacklogItemRequest;
use App\Http\Requests\Planificacion\StoreBudgetItemRequest;
use App\Http\Requests\Planificacion\StoreWbsItemRequest;
use App\Models\Activity;
use App\Models\BacklogItem;
use App\Models\BudgetItem;
use App\Models\Project;
use App\Models\User;
use App\Models\WbsItem;
use App\Services\PlanningService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PlanningController extends Controller
{
    public function __construct(private readonly PlanningService $planning) {}

    public function storeApproach(SaveApproachRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('manage', $project);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->planning->saveApproach($project, $request->validated(), $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['approach' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Enfoque de desarrollo guardado.');
    }

    public function storeWbs(StoreWbsItemRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('manage', $project);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->planning->createWbsItem($project, $request->validated(), $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['wbs' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Elemento de EDT registrado.');
    }

    public function destroyWbs(Request $request, Project $project, WbsItem $wbsItem): RedirectResponse
    {
        $this->authorize('manage', $project);
        abort_if((string) $wbsItem->project_id !== (string) $project->getKey(), 404);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->planning->deleteWbsItem($project, $wbsItem, $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['wbs' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Elemento de EDT eliminado.');
    }

    public function storeBacklog(StoreBacklogItemRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('manage', $project);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->planning->createBacklogItem($project, $request->validated(), $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['backlog' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Historia agregada al backlog.');
    }

    public function destroyBacklog(Request $request, Project $project, BacklogItem $backlogItem): RedirectResponse
    {
        $this->authorize('manage', $project);
        abort_if((string) $backlogItem->project_id !== (string) $project->getKey(), 404);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->planning->deleteBacklogItem($project, $backlogItem, $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['backlog' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Historia eliminada del backlog.');
    }

    public function storeActivity(SaveActivityRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('manage', $project);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->planning->createActivity($project, $request->validated(), $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['activity' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Actividad registrada en el cronograma.');
    }

    public function updateActivity(SaveActivityRequest $request, Project $project, Activity $activity): RedirectResponse
    {
        $this->authorize('manage', $project);
        abort_if((string) $activity->project_id !== (string) $project->getKey(), 404);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->planning->updateActivity($project, $activity, $request->validated(), $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['activity' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Actividad actualizada.');
    }

    public function destroyActivity(Request $request, Project $project, Activity $activity): RedirectResponse
    {
        $this->authorize('manage', $project);
        abort_if((string) $activity->project_id !== (string) $project->getKey(), 404);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->planning->deleteActivity($project, $activity, $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['activity' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Actividad eliminada del cronograma.');
    }

    public function storeBudget(StoreBudgetItemRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('manage', $project);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->planning->createBudgetItem($project, $request->validated(), $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['budget' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Partida presupuestaria registrada.');
    }

    public function destroyBudget(Request $request, Project $project, BudgetItem $budgetItem): RedirectResponse
    {
        $this->authorize('manage', $project);
        abort_if((string) $budgetItem->project_id !== (string) $project->getKey(), 404);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->planning->deleteBudgetItem($project, $budgetItem, $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['budget' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Partida presupuestaria eliminada.');
    }

    public function approveBaseline(ApproveBaselineRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('manage', $project);

        /** @var User $user */
        $user = $request->user();

        try {
            /** @var string $reason */
            $reason = $request->validated('reason');
            $this->planning->approveBaseline($project, $reason, $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['baseline' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Líneas base aprobadas y congeladas.');
    }
}
