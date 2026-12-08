@extends('layouts.app')
@section('title', 'Proyectos')
@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">{{ auth()->user()->isSuperadmin() ? 'Portafolio de proyectos' : 'Mis proyectos' }}</h1>
        @can('create', App\Models\Project::class)
            <a href="{{ route('projects.create') }}" class="btn-primary">Nuevo proyecto</a>
        @endcan
    </div>

    <form method="GET" class="card mb-4 grid gap-3 sm:grid-cols-5" role="search" aria-label="Filtrar proyectos">
        <div>
            <label for="q" class="form-label">Buscar</label>
            <input id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-input" placeholder="Código o nombre">
        </div>
        <div>
            <label for="phase" class="form-label">Fase</label>
            <select id="phase" name="phase" class="form-input">
                <option value="">Todas</option>
                @foreach (\App\Enums\Phase::cases() as $phase)
                    <option value="{{ $phase->value }}" @selected(($filters['phase'] ?? '') === $phase->value)>{{ $phase->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status" class="form-label">Estado</label>
            <select id="status" name="status" class="form-input">
                <option value="">Todos</option>
                @foreach (\App\Enums\ProjectStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        @if (auth()->user()->isSuperadmin())
            <div>
                <label for="manager_id" class="form-label">Gerente</label>
                <select id="manager_id" name="manager_id" class="form-input">
                    <option value="">Todos</option>
                    @foreach ($managers as $manager)
                        <option value="{{ $manager->id }}" @selected(($filters['manager_id'] ?? '') === (string) $manager->id)>{{ $manager->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="flex items-end gap-2">
            <button type="submit" class="btn-primary">Filtrar</button>
            <a href="{{ route('projects.index') }}" class="btn-secondary">Limpiar</a>
        </div>
    </form>

    @if ($projects->isEmpty())
        <div class="card text-slate-700">No hay proyectos que coincidan con los filtros.</div>
    @else
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700" role="region" aria-label="Tabla de proyectos; desplazamiento horizontal" tabindex="0">
            <table class="table-base">
                <caption class="sr-only">Listado de proyectos</caption>
                <thead>
                    <tr>
                        <th scope="col">Código</th>
                        <th scope="col">Nombre</th>
                        <th scope="col">Gerente</th>
                        <th scope="col">Fase</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Pendiente</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($projects as $project)
                        <tr>
                            <td><a class="font-medium text-brand-700 underline" href="{{ route('projects.show', $project) }}">{{ $project->code }}</a></td>
                            <td>{{ $project->name }}</td>
                            <td>{{ $project->manager?->name ?? '—' }}</td>
                            <td>{{ $project->current_phase->order() }}. {{ $project->current_phase->label() }}</td>
                            <td>{{ $project->status->label() }}</td>
                            <td>
                                @if ($project->pendingTransition())
                                    <span class="badge bg-amber-100 text-amber-900">Paso de fase por aprobar</span>
                                @else
                                    {{ count($project->pendingRequiredDeliverables()) }} entregables
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $projects->links() }}
    @endif
@endsection
