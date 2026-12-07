<?php

namespace App\Http\Controllers;

use App\Http\Requests\Inicio\ApproveProjectCharterRequest;
use App\Http\Requests\Inicio\RejectProjectCharterRequest;
use App\Http\Requests\Inicio\SaveProjectCharterRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\InicioService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProjectCharterController extends Controller
{
    public function __construct(private readonly InicioService $inicio) {}

    public function store(SaveProjectCharterRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('manage', $project);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->inicio->saveCharterDraft($project, $request->validated(), $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['charter' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Borrador del acta de constitución guardado.');
    }

    public function submit(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('manage', $project);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->inicio->submitCharterForApproval($project, $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['charter' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Acta enviada al sponsor para aprobación.');
    }

    public function approve(ApproveProjectCharterRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('manage', $project);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->inicio->approveCharter($project, $request->validated(), $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['charter' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Aprobación del sponsor registrada y presupuesto actualizado.');
    }

    public function reject(RejectProjectCharterRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('manage', $project);

        /** @var User $user */
        $user = $request->user();

        try {
            /** @var string $reason */
            $reason = $request->validated('rejection_reason');
            $this->inicio->rejectCharter($project, $reason, $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['charter' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'El acta volvió a borrador con las observaciones del sponsor.');
    }
}
