<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\PhaseService;
use App\Services\ScorecardService;
use Illuminate\View\View;

class ScorecardController extends Controller
{
    public function __construct(
        private readonly ScorecardService $scorecards,
        private readonly PhaseService $phases,
    ) {}

    public function __invoke(Project $project): View
    {
        $this->authorize('view', $project);

        $project->load('manager');
        $kpis = $this->scorecards->projectKpis($project);
        $progress = $this->phases->progress($project);

        return view('scorecard.projects.show', compact('project', 'kpis', 'progress'));
    }
}
