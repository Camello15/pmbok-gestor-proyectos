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
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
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
        // La perspectiva la fija el catálogo: si no llega, se deduce del código.
        $code = (string) $request->input('code');
        if (! $request->filled('perspective') && isset(KpiDefinition::CATALOG[$code])) {
            $request->merge(['perspective' => KpiDefinition::CATALOG[$code]['perspective']]);
        }
        $data = $this->validateDefinition($request, [
            'code' => ['required', 'string', Rule::in(array_keys(KpiDefinition::CATALOG)), 'unique:kpi_definitions,code'],
            'name' => ['required', 'string', 'max:160'],
            'perspective' => ['required', Rule::in(array_keys(KpiDefinition::PERSPECTIVES))],
            'formula' => ['required', 'string', 'max:500'],
            'goal' => ['nullable', 'numeric'],
            'sense' => ['required', Rule::in(array_keys(KpiDefinition::SENSES))],
            'thresholds.green' => ['nullable', 'numeric'],
            'thresholds.yellow' => ['nullable', 'numeric'],
            'thresholds.red' => ['nullable', 'numeric'],
        ], $code);
        $this->kpis->saveDefinition($data, $request->user());

        return back()->with('status', 'Indicador configurado y auditado.');
    }

    public function updateDefinition(Request $request, KpiDefinition $definition): RedirectResponse
    {
        abort_unless($request->user()?->isSuperadmin(), 403);
        $data = $this->validateDefinition($request, [
            'name' => ['sometimes', 'required', 'string', 'max:160'],
            'perspective' => ['sometimes', 'required', Rule::in(array_keys(KpiDefinition::PERSPECTIVES))],
            'formula' => ['sometimes', 'required', 'string', 'max:500'],
            'goal' => ['sometimes', 'nullable', 'numeric'],
            'sense' => ['sometimes', 'required', Rule::in(array_keys(KpiDefinition::SENSES))],
            'thresholds' => ['sometimes', 'required', 'array:green,yellow,red'],
            'thresholds.green' => ['nullable', 'numeric'],
            'thresholds.yellow' => ['nullable', 'numeric'],
            'thresholds.red' => ['nullable', 'numeric'],
        ], $definition->code, $definition->sense);
        $this->kpis->saveDefinition($data, $request->user(), $definition);

        return back()->with('status', 'Configuración del indicador actualizada y auditada.');
    }

    /**
     * Valida una definición del catálogo: la perspectiva debe ser la del indicador
     * y, si se indican los tres umbrales, deben estar ordenados según el sentido.
     *
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>
     */
    private function validateDefinition(Request $request, array $rules, string $code, ?string $currentSense = null): array
    {
        $validator = Validator::make($request->all(), $rules, [
            'code.in' => 'Seleccione un indicador del catálogo del CMI.',
        ], [
            'code' => 'indicador', 'name' => 'nombre', 'perspective' => 'perspectiva', 'formula' => 'fórmula',
            'goal' => 'meta', 'sense' => 'sentido', 'thresholds' => 'umbrales',
            'thresholds.green' => 'umbral verde', 'thresholds.yellow' => 'umbral amarillo', 'thresholds.red' => 'umbral rojo',
        ]);

        $validator->after(function ($validator) use ($request, $code, $currentSense): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $expected = KpiDefinition::CATALOG[$code]['perspective'] ?? null;
            if ($request->has('perspective') && $expected !== null && $request->input('perspective') !== $expected) {
                $validator->errors()->add('perspective', 'El indicador pertenece a la perspectiva '.KpiDefinition::PERSPECTIVES[$expected].'.');
            }

            $limits = (array) $request->input('thresholds', []);
            $values = array_filter([$limits['green'] ?? null, $limits['yellow'] ?? null, $limits['red'] ?? null], static fn ($value) => $value !== null && $value !== '');
            if (count($values) !== 3) {
                return;
            }
            [$green, $yellow, $red] = array_map('floatval', [$limits['green'], $limits['yellow'], $limits['red']]);
            $sense = (string) $request->input('sense', $currentSense);
            $ordered = $sense === 'menos_es_mejor' ? ($green < $yellow && $yellow <= $red) : ($green > $yellow && $yellow >= $red);
            if (! $ordered) {
                $validator->errors()->add('thresholds', $sense === 'menos_es_mejor'
                    ? 'Con «menos es mejor» los umbrales deben cumplir verde < amarillo ≤ rojo.'
                    : 'Con «más es mejor» los umbrales deben cumplir verde > amarillo ≥ rojo.');
            }
        });

        return $validator->validate();
    }

    public function showProject(Project $project, Request $request): View
    {
        $this->authorize('view', $project);
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ], [], ['from' => 'fecha desde', 'to' => 'fecha hasta']);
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
        ], [], ['from' => 'fecha desde', 'to' => 'fecha hasta']);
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
        ], [], ['activity_id' => 'hito', 'sponsor_name' => 'nombre del sponsor', 'rating' => 'calificación', 'comment' => 'comentario']);
        $this->kpis->recordSponsorSurvey($project, $data, $request->user());

        return back()->with('status', 'Encuesta de sponsor registrada.');
    }

    public function recordTraining(Project $project, Request $request): RedirectResponse
    {
        $this->authorize('manage', $project);
        $data = $request->validate([
            'team_member_id' => ['required', 'string'], 'description' => ['required', 'string', 'max:500'],
            'hours' => ['required', 'numeric', 'gt:0'],
        ], [], ['team_member_id' => 'miembro del equipo', 'description' => 'descripción', 'hours' => 'horas']);
        $this->kpis->recordTraining($project, $data, $request->user());

        return back()->with('status', 'Capacitación registrada.');
    }

    public function recordDeparture(Project $project, Request $request): RedirectResponse
    {
        $this->authorize('manage', $project);
        $data = $request->validate([
            'team_member_id' => ['required', 'string'], 'effective_at' => ['required', 'date', 'before_or_equal:today'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ], ['effective_at.before_or_equal' => 'La fecha efectiva de la baja no puede ser posterior a hoy.'],
            ['team_member_id' => 'miembro del equipo', 'effective_at' => 'fecha efectiva', 'reason' => 'motivo']);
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
