<?php

namespace App\Http\Controllers;

use App\Http\Requests\Cierre\ConfirmFormalAcceptanceRequest;
use App\Http\Requests\Cierre\DecideClosureRequest;
use App\Http\Requests\Cierre\RequestClosureRequest;
use App\Http\Requests\Cierre\StoreConsolidatedLessonRequest;
use App\Http\Requests\Cierre\StoreFinalReportRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\ClosureService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ClosureController extends Controller
{
    public function __construct(private readonly ClosureService $closure) {}

    public function confirmFormalAcceptance(ConfirmFormalAcceptanceRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('manage', $project);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->closure->confirmFormalAcceptance($project, $user, $request->validated('note'));
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['closure' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Aceptación formal confirmada.');
    }

    public function storeFinalReport(StoreFinalReportRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('manage', $project);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->closure->generateFinalReport($project, $user, (string) $request->validated('conclusion'));
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['closure' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Informe final generado frente a la última línea base.');
    }

    public function downloadFinalReportPdf(Project $project): Response
    {
        Gate::authorize('view', $project);

        $binary = $this->closure->renderFinalReportPdf($project);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"informe-final-{$project->code}.pdf\"",
        ]);
    }

    public function storeConsolidatedLesson(StoreConsolidatedLessonRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('manage', $project);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->closure->consolidateLesson($project, $request->validated(), $user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['closure' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Lección aprendida consolidada.');
    }

    public function requestClosure(RequestClosureRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('manage', $project);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->closure->requestClosure($project, $user, $request->validated('comment'));
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['closure' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Solicitud de cierre enviada a la PMO.');
    }

    public function decideClosure(DecideClosureRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('decideAdvance', $project);

        /** @var User $user */
        $user = $request->user();
        $comment = (string) $request->validated('comment');
        $approved = $request->validated('decision') === 'aprobar';

        try {
            if ($approved) {
                $this->closure->approveClosure($project, $user, $comment);
            } else {
                $this->closure->rejectClosure($project, $user, $comment);
            }
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors(['closure' => $e->getMessage()]);
        }

        $message = $approved
            ? 'Proyecto cerrado y archivado en modo solo lectura.'
            : 'Solicitud de cierre rechazada con observaciones.';

        return redirect()->route('projects.show', $project)->with('status', $message);
    }
}
