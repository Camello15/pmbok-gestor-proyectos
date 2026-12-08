<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\KpiDefinition;
use App\Models\Project;
use App\Models\TeamMember;
use App\Models\User;
use App\Services\CmiExportService;
use App\Services\KpiService;
use App\Services\PhaseService;
use App\Services\ScorecardService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KpiController extends Controller
{
    public function __construct(private readonly KpiService $kpis) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->isSuperadmin(), 403);

        return view('cmi.indicators', ['definitions' => KpiDefinition::orderBy('perspective')->orderBy('name')->get()]);
    }

    public function storeDefinition(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperadmin(), 403);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9_]+$/', 'unique:kpi_definitions,code'],
            'name' => ['required', 'string', 'max:160'],
            'perspective' => ['required', 'in:financiera,clientes_interesados,procesos_internos,aprendizaje_crecimiento'],
            'formula' => ['required', 'string', 'max:500'],
            'goal' => ['nullable', 'numeric'],
            'sense' => ['required', 'in:mas_es_mejor,menos_es_mejor'],
            'thresholds.green' => ['nullable', 'numeric'],
            'thresholds.yellow' => ['nullable', 'numeric'],
            'thresholds.red' => ['nullable', 'numeric'],
        ]);
        $this->kpis->saveDefinition($data, $request->user());

        return back()->with('status', 'Indicador configurado y auditado.');
    }

    public function updateDefinition(Request $request, KpiDefinition $definition): RedirectResponse
    {
        abort_unless($request->user()?->isSuperadmin(), 403);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:160'],
            'perspective' => ['sometimes', 'required', 'in:financiera,clientes_interesados,procesos_internos,aprendizaje_crecimiento'],
            'formula' => ['sometimes', 'required', 'string', 'max:500'],
            'goal' => ['sometimes', 'nullable', 'numeric'],
            'sense' => ['sometimes', 'required', 'in:mas_es_mejor,menos_es_mejor'],
            'thresholds' => ['sometimes', 'required', 'array:green,yellow,red'],
            'thresholds.green' => ['nullable', 'numeric'],
            'thresholds.yellow' => ['nullable', 'numeric'],
            'thresholds.red' => ['nullable', 'numeric'],
        ]);
        $this->kpis->saveDefinition($data, $request->user(), $definition);

        return back()->with('status', 'Configuración del indicador actualizada y auditada.');
    }

    public function showProject(Project $project, Request $request): View
    {
        $this->authorize('view', $project);
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $project->load('manager');
        $kpis = app(ScorecardService::class)->projectKpis($project);
        $definitions = KpiDefinition::all()->keyBy('code');
        $signals = $kpis['cmi_signals'];
        $history = $this->kpis->history($project, $filters['from'] ?? null, $filters['to'] ?? null);
        $projectId = (string) $project->getKey();
        $milestones = Activity::where('project_id', $projectId)->where('is_milestone', true)->orderBy('name')->get();
        $members = TeamMember::where('project_id', $projectId)->orderBy('name')->get();

        return view('scorecard.projects.show', compact('project', 'kpis', 'definitions') + [
            'progress' => app(PhaseService::class)->progress($project),
            'signals' => $signals,
            'history' => $history,
            'historyFilters' => $filters,
            'milestones' => $milestones,
            'members' => $members,
        ]);
    }

    public function exportProject(Project $project, string $format, Request $request, CmiExportService $exports): mixed
    {
        $this->authorize('view', $project);
        abort_unless(in_array($format, ['pdf', 'xlsx'], true), 404);
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $data = $exports->projectRows($project, $filters['from'] ?? null, $filters['to'] ?? null);
        $filename = 'cmi-'.$project->code;

        return $this->download($format, $data, $filename, $exports);
    }

    public function exportPortfolio(Request $request, string $format, CmiExportService $exports): mixed
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isSuperadmin(), 403);
        abort_unless(in_array($format, ['pdf', 'xlsx'], true), 404);
        $data = $exports->portfolioRows($user);

        return $this->download($format, $data, 'cmi-portafolio', $exports);
    }

    /** @param array{title: string, rows: list<array{0: string, 1: string, 2: string, 3: string}>} $data */
    private function download(string $format, array $data, string $filename, CmiExportService $exports): mixed
    {
        abort_unless(in_array($format, ['pdf', 'xlsx'], true), 404);

        if ($format === 'pdf') {
            return Pdf::loadView('cmi.export', $data)->setPaper('a4', 'landscape')->download($filename.'.pdf');
        }

        $path = $exports->writeXlsx($data['rows']);

        return response()->streamDownload(static function () use ($path): void {
            readfile($path);
            @unlink($path);
        }, $filename.'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function recordSponsorSurvey(Project $project, Request $request): RedirectResponse
    {
        $this->authorize('manage', $project);
        $data = $request->validate([
            'activity_id' => ['required', 'string'], 'sponsor_name' => ['required', 'string', 'max:160'],
            'rating' => ['required', 'integer', 'between:1,5'], 'comment' => ['nullable', 'string', 'max:2000'],
        ]);
        $this->kpis->recordSponsorSurvey($project, $data, $request->user());

        return back()->with('status', 'Encuesta de sponsor registrada.');
    }

    public function recordTraining(Project $project, Request $request): RedirectResponse
    {
        $this->authorize('manage', $project);
        $data = $request->validate([
            'team_member_id' => ['required', 'string'], 'description' => ['required', 'string', 'max:500'],
            'hours' => ['required', 'numeric', 'gt:0'],
        ]);
        $this->kpis->recordTraining($project, $data, $request->user());

        return back()->with('status', 'Capacitación registrada.');
    }

    public function recordDeparture(Project $project, Request $request): RedirectResponse
    {
        $this->authorize('manage', $project);
        $data = $request->validate([
            'team_member_id' => ['required', 'string'], 'effective_at' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);
        $this->kpis->recordDeparture($project, $data + ['change_type' => 'baja'], $request->user());

        return back()->with('status', 'Baja del equipo registrada.');
    }

    public function snapshot(Project $project, Request $request): JsonResponse
    {
        $this->authorize('manage', $project);
        $snapshot = $this->kpis->snapshot($project, app(ScorecardService::class)->projectKpis($project)['cmi_signals']);

        return response()->json(['id' => (string) $snapshot->getKey(), 'captured_at' => $snapshot->captured_at, 'indicators' => $snapshot->indicators], 201);
    }
}
