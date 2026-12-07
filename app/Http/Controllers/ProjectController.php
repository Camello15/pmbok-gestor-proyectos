<?php

namespace App\Http\Controllers;

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Enums\Role;
use App\Http\Requests\ProjectRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\PhaseService;
use App\Services\ProjectService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(
        private readonly ProjectService $projects,
        private readonly PhaseService $phases,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Project::class);

        /** @var User $user */
        $user = $request->user();

        $filters = $request->validate([
            'phase' => ['nullable', 'string'],
            'manager_id' => ['nullable', 'string'],
            'status' => ['nullable', 'string'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $query = Project::visibleTo($user)->with('manager')->orderBy('code');

        if (! empty($filters['phase']) && Phase::tryFrom($filters['phase'])) {
            $query->where('current_phase', $filters['phase']);
        }
        if (! empty($filters['status']) && ProjectStatus::tryFrom($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['manager_id']) && $user->isSuperadmin()) {
            $query->where('manager_id', $filters['manager_id']);
        }
        if (! empty($filters['q'])) {
            $q = preg_quote($filters['q'], '/');
            $query->where(function ($w) use ($q) {
                $w->where('name', 'regex', "/{$q}/i")->orWhere('code', 'regex', "/{$q}/i");
            });
        }

        return view('projects.index', [
            'projects' => $query->paginate(15)->withQueryString(),
            'filters' => $filters,
            'managers' => $user->isSuperadmin() ? $this->managers() : collect(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Project::class);

        return view('projects.create', ['managers' => $this->managers()]);
    }

    public function store(ProjectRequest $request): RedirectResponse
    {
        try {
            $project = $this->projects->create($request->validated());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['manager_id' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', "Proyecto {$project->code} creado en la fase de Inicio.");
    }

    public function show(Project $project): View
    {
        $this->authorize('view', $project);

        return view('projects.show', [
            'project' => $project->load('manager'),
            'progress' => $this->phases->progress($project),
            'pendingTransition' => $project->pendingTransition(),
        ]);
    }

    public function edit(Project $project): View
    {
        $this->authorize('update', $project);

        return view('projects.edit', ['project' => $project, 'managers' => $this->managers()]);
    }

    public function update(ProjectRequest $request, Project $project): RedirectResponse
    {
        try {
            $this->projects->update($project, $request->validated());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['manager_id' => $e->getMessage()]);
        }

        return redirect()->route('projects.show', $project)->with('status', 'Proyecto actualizado.');
    }

    /**
     * @return Collection<int, User>
     */
    private function managers(): Collection
    {
        return User::where('role', Role::Gerente->value)->where('active', true)->orderBy('name')->get();
    }
}
