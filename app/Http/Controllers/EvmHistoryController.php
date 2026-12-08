<?php

namespace App\Http\Controllers;

use App\Http\Requests\Seguimiento\StoreEvmReportRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\EvmReportService;
use App\Services\EvmSnapshotService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EvmHistoryController extends Controller
{
    public function __construct(private readonly EvmSnapshotService $snapshots) {}

    public function index(Project $project): View
    {
        $this->authorize('view', $project);

        return view('phases.evm-history', [
            'project' => $project,
            'snapshots' => $this->snapshots->history($project),
        ]);
    }

    public function store(StoreEvmReportRequest $request, Project $project, EvmReportService $reports): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $reports->generate($project, $request->validated('cutoff_date'), $actor);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['evm_report' => $exception->getMessage()]);
        }

        return redirect()->route('projects.evm.history', $project)->with('status', 'Informe EVM válido guardado.');
    }
}
