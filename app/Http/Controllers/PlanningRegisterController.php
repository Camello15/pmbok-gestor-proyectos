<?php

namespace App\Http\Controllers;

use App\Http\Requests\Planificacion\SaveRiskRequest;
use App\Http\Requests\Planificacion\StoreCommunicationItemRequest;
use App\Http\Requests\Planificacion\StoreQualityCriterionRequest;
use App\Http\Requests\Planificacion\StoreRaciAssignmentRequest;
use App\Models\CommunicationItem;
use App\Models\Project;
use App\Models\QualityCriterion;
use App\Models\RaciAssignment;
use App\Models\Risk;
use App\Models\User;
use App\Services\PlanningRegistersService;
use Closure;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Spec 006 · entrega 3: RACI, riesgos, comunicaciones y calidad.
 */
class PlanningRegisterController extends Controller
{
    public function __construct(private readonly PlanningRegistersService $registers) {}

    public function storeRaci(StoreRaciAssignmentRequest $request, Project $project): RedirectResponse
    {
        return $this->run($request, $project, 'raci', 'Fila de la matriz RACI registrada.',
            fn (User $u) => $this->registers->createRaciRow($project, $request->validated(), $u));
    }

    public function destroyRaci(Request $request, Project $project, RaciAssignment $raciAssignment): RedirectResponse
    {
        return $this->destroy($request, $project, $raciAssignment, 'raci', 'Fila de la matriz RACI eliminada.');
    }

    public function storeRisk(SaveRiskRequest $request, Project $project): RedirectResponse
    {
        return $this->run($request, $project, 'risk', 'Riesgo registrado con su severidad.',
            fn (User $u) => $this->registers->createRisk($project, $request->validated(), $u));
    }

    public function updateRisk(SaveRiskRequest $request, Project $project, Risk $risk): RedirectResponse
    {
        $this->assertBelongs($project, $risk);

        return $this->run($request, $project, 'risk', 'Riesgo actualizado.',
            fn (User $u) => $this->registers->updateRisk($project, $risk, $request->validated(), $u));
    }

    public function destroyRisk(Request $request, Project $project, Risk $risk): RedirectResponse
    {
        return $this->destroy($request, $project, $risk, 'risk', 'Riesgo eliminado.');
    }

    public function storeCommunication(StoreCommunicationItemRequest $request, Project $project): RedirectResponse
    {
        return $this->run($request, $project, 'communication', 'Línea del plan de comunicaciones registrada.',
            fn (User $u) => $this->registers->createCommunication($project, $request->validated(), $u));
    }

    public function destroyCommunication(Request $request, Project $project, CommunicationItem $communicationItem): RedirectResponse
    {
        return $this->destroy($request, $project, $communicationItem, 'communication', 'Línea del plan de comunicaciones eliminada.');
    }

    public function storeQuality(StoreQualityCriterionRequest $request, Project $project): RedirectResponse
    {
        return $this->run($request, $project, 'quality', 'Criterio de calidad registrado.',
            fn (User $u) => $this->registers->createQualityCriterion($project, $request->validated(), $u));
    }

    public function destroyQuality(Request $request, Project $project, QualityCriterion $qualityCriterion): RedirectResponse
    {
        return $this->destroy($request, $project, $qualityCriterion, 'quality', 'Criterio de calidad eliminado.');
    }

    private function destroy(Request $request, Project $project, Model $row, string $errorKey, string $message): RedirectResponse
    {
        $this->assertBelongs($project, $row);

        return $this->run($request, $project, $errorKey, $message,
            fn (User $u) => $this->registers->delete($project, $row, $u));
    }

    /**
     * @param  Closure(User): mixed  $action
     */
    private function run(Request $request, Project $project, string $errorKey, string $message, Closure $action): RedirectResponse
    {
        $this->authorize('manage', $project);

        /** @var User $user */
        $user = $request->user();

        try {
            $action($user);
        } catch (DomainException $e) {
            return redirect()->route('projects.show', $project)->withErrors([$errorKey => $e->getMessage()])->withInput();
        }

        return redirect()->route('projects.show', $project)->with('status', $message);
    }

    private function assertBelongs(Project $project, Model $row): void
    {
        $this->authorize('manage', $project);
        abort_if((string) $row->getAttribute('project_id') !== (string) $project->getKey(), 404);
    }
}
