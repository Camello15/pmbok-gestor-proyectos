<?php

namespace App\Http\Controllers;

use App\Enums\PerformanceDomain;
use App\Enums\ProjectStatus;
use App\Models\ConsolidatedLesson;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LessonRepositoryController extends Controller
{
    public function __invoke(Request $request): View
    {
        $domainFilter = (string) $request->query('domain', '');
        $closedProjectIds = Project::where('status', ProjectStatus::Cerrado->value)
            ->get()
            ->map(static fn (Project $p): string => (string) $p->getKey())
            ->values()
            ->all();

        $query = ConsolidatedLesson::whereIn('project_id', $closedProjectIds);
        if ($domainFilter !== '') {
            $query->where('domain', $domainFilter);
        }

        return view('lessons.index', [
            'lessons' => $query->orderByDesc('created_at')->get(),
            'domains' => PerformanceDomain::cases(),
            'selectedDomain' => $domainFilter,
        ]);
    }
}
