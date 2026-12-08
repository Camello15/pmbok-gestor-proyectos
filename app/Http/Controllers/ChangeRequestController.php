<?php

namespace App\Http\Controllers;

use App\Http\Requests\Seguimiento\ApproveChangeRequest;
use App\Http\Requests\Seguimiento\RejectChangeRequest;
use App\Http\Requests\Seguimiento\StoreChangeRequest;
use App\Models\ChangeRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\ChangeRequestService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ChangeRequestController extends Controller
{
    public function __construct(private readonly ChangeRequestService $changes) {}

    public function index(Project $project): View
    {
        $this->authorize('view', $project);

        return view('phases.change-requests', [
            'project' => $project,
            'requests' => $this->changes->forProject($project),
            'hasBaseline' => $this->changes->hasBaseline($project),
            'baseline' => $this->changes->latestBaseline($project),
        ]);
    }

    public function store(StoreChangeRequest $request, Project $project): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->changes->create($project, $request->validated(), $actor);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['change_request' => $exception->getMessage()]);
        }

        return redirect()->route('projects.changes.index', $project)->with('status', 'Solicitud de cambio enviada.');
    }

    public function approve(ApproveChangeRequest $request, Project $project, ChangeRequest $changeRequest): RedirectResponse
    {
        abort_if((string) $changeRequest->project_id !== (string) $project->getKey(), 404);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->changes->approve($project, $changeRequest, $actor, $request->validated('comment'));
        } catch (DomainException $exception) {
            return back()->withErrors(['change_request' => $exception->getMessage()]);
        }

        return redirect()->route('projects.changes.index', $project)->with('status', 'Solicitud aplicada y aprobada en una nueva versión de la línea base.');
    }

    public function reject(RejectChangeRequest $request, Project $project, ChangeRequest $changeRequest): RedirectResponse
    {
        abort_if((string) $changeRequest->project_id !== (string) $project->getKey(), 404);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->changes->reject($project, $changeRequest, $actor, $request->validated('reason'));
        } catch (DomainException $exception) {
            return back()->withErrors(['change_request' => $exception->getMessage()]);
        }

        return redirect()->route('projects.changes.index', $project)->with('status', 'Solicitud rechazada.');
    }
}
