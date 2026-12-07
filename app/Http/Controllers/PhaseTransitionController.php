<?php

namespace App\Http\Controllers;

use App\Http\Requests\PhaseDecisionRequest;
use App\Models\Project;
use App\Services\PhaseService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PhaseTransitionController extends Controller
{
    public function __construct(private readonly PhaseService $phases) {}

    /** El gerente solicita el paso a la siguiente fase. */
    public function store(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('requestAdvance', $project);

        $data = $request->validate(['comment' => ['nullable', 'string', 'max:1000']], [], ['comment' => 'comentario']);

        /** @var \App\Models\User $user */
        $user = $request->user();

        try {
            $this->phases->requestAdvance($project, $user, $data['comment'] ?? null);
        } catch (DomainException $e) {
            return back()->withErrors(['transition' => $e->getMessage()]);
        }

        return back()->with('status', 'Solicitud de paso de fase enviada a la PMO para su aprobación.');
    }

    /** El Superadmin aprueba o rechaza la solicitud pendiente. */
    public function decide(PhaseDecisionRequest $request, Project $project): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $comment = (string) $request->input('comment');

        try {
            $request->input('decision') === 'aprobar'
                ? $this->phases->approveAdvance($project, $user, $comment)
                : $this->phases->rejectAdvance($project, $user, $comment);
        } catch (DomainException $e) {
            return back()->withErrors(['transition' => $e->getMessage()]);
        }

        return back()->with('status', $request->input('decision') === 'aprobar'
            ? "Paso de fase aprobado. El proyecto está ahora en {$project->current_phase->label()}."
            : 'Solicitud de paso de fase rechazada.');
    }
}
