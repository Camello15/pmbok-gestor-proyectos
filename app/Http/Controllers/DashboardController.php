<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Página de inicio tras iniciar sesión. La spec 005 (Bryan) la sustituye por el CMI.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $projects = Project::visibleTo($user)->orderBy('name')->get();

        $pendingApprovals = $user->isSuperadmin()
            ? $projects->filter(fn (Project $p) => $p->pendingTransition() !== null)
            : collect();

        return view('dashboard', [
            'projects' => $projects,
            'pendingApprovals' => $pendingApprovals,
        ]);
    }
}
