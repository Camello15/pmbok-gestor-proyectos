<?php

namespace App\Http\Controllers;

use App\Enums\Phase;
use App\Models\User;
use App\Services\ScorecardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Página de inicio con los indicadores del CMI básico (spec 005). */
class DashboardController extends Controller
{
    public function __invoke(Request $request, ScorecardService $scorecards): View
    {
        /** @var User $user */
        $user = $request->user();
        $portfolio = $scorecards->portfolioKpis($user);

        $phaseDistribution = array_map(
            static fn (Phase $phase): array => [
                'phase' => $phase->value,
                'label' => $phase->label(),
                'count' => $portfolio['projects_by_phase'][$phase->value] ?? 0,
            ],
            Phase::cases(),
        );

        // La lista proviene del mismo resumen limitado por Project::visibleTo().
        $projects = $user->isSuperadmin()
            ? collect()
            : collect($portfolio['cmi_projects']);

        return view('dashboard', [
            'user' => $user,
            'portfolio' => $portfolio,
            'phaseDistribution' => $phaseDistribution,
            'projects' => $projects,
        ]);
    }
}
