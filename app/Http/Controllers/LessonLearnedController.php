<?php

namespace App\Http\Controllers;

use App\Http\Requests\Seguimiento\StoreLessonLearnedRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\LessonLearnedService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LessonLearnedController extends Controller
{
    public function __construct(private readonly LessonLearnedService $lessons) {}

    public function index(Project $project): View
    {
        $this->authorize('view', $project);

        return view('phases.lessons-learned', [
            'project' => $project,
            'lessons' => $this->lessons->forProject($project),
        ]);
    }

    public function store(StoreLessonLearnedRequest $request, Project $project): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->lessons->create($project, $request->validated(), $actor);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['lesson' => $exception->getMessage()]);
        }

        return redirect()->route('projects.lessons.index', $project)->with('status', 'Lección aprendida registrada.');
    }
}
