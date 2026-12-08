<?php

namespace App\Http\Controllers;

use App\Http\Requests\Seguimiento\StoreRiskRequest;
use App\Http\Requests\Seguimiento\UpdateRiskStatusRequest;
use App\Models\Project;
use App\Models\Risk;
use App\Models\User;
use App\Services\RiskService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RiskController extends Controller
{
    public function __construct(private readonly RiskService $risks) {}

    public function index(Project $project): View
    {
        $this->authorize('view', $project);

        return view('phases.risks', [
            'project' => $project,
            'risks' => $this->risks->forProject($project),
        ]);
    }

    public function store(StoreRiskRequest $request, Project $project): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->risks->create($project, $request->validated(), $actor);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['risk' => $exception->getMessage()]);
        }

        return redirect()->route('projects.risks.index', $project)->with('status', 'Riesgo registrado.');
    }

    public function updateStatus(UpdateRiskStatusRequest $request, Project $project, Risk $risk): RedirectResponse
    {
        abort_if((string) $risk->project_id !== (string) $project->getKey(), 404);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->risks->updateStatus($project, $risk, $request->validated('status'), $actor);
        } catch (DomainException $exception) {
            return back()->withErrors(['risk' => $exception->getMessage()]);
        }

        return redirect()->route('projects.risks.index', $project)->with('status', 'Estado del riesgo actualizado.');
    }
}
