<?php

namespace App\Http\Controllers;

use App\Http\Requests\Inicio\SaveStakeholderRequest;
use App\Models\Project;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\InicioService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StakeholderController extends Controller
{
    public function __construct(private readonly InicioService $inicio) {}

    public function store(SaveStakeholderRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('manage', $project);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->inicio->createStakeholder($project, $request->validated(), $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['stakeholder' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Interesado registrado.');
    }

    public function update(SaveStakeholderRequest $request, Project $project, Stakeholder $stakeholder): RedirectResponse
    {
        $this->authorize('manage', $project);
        abort_if((string) $stakeholder->project_id !== (string) $project->getKey(), 404);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->inicio->updateStakeholder($project, $stakeholder, $request->validated(), $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['stakeholder' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Interesado actualizado.');
    }

    public function destroy(Request $request, Project $project, Stakeholder $stakeholder): RedirectResponse
    {
        $this->authorize('manage', $project);
        abort_if((string) $stakeholder->project_id !== (string) $project->getKey(), 404);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->inicio->deleteStakeholder($project, $stakeholder, $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['stakeholder' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Interesado eliminado.');
    }
}
