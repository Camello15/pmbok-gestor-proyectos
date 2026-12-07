@extends('layouts.app')
@section('title', 'Inicio')
@section('content')
    <h1 class="mb-1 text-2xl font-bold">Hola, {{ $user->name }}</h1>
    <p class="mb-6 text-slate-700">
        {{ $user->isSuperadmin() ? 'Resumen del portafolio de la PMO.' : 'Resumen de los proyectos que tiene asignados.' }}
    </p>

    @if ($portfolio['total_projects'] === 0)
        <div class="card mb-6 text-slate-700">
            @if ($user->isSuperadmin())
                Aún no hay proyectos. <a class="text-brand-700 underline" href="{{ route('projects.create') }}">Cree el primero</a> y asígnele un gerente.
            @else
                Todavía no tiene proyectos asignados. La PMO le asignará uno.
            @endif
        </div>
    @endif

    @if ($user->isSuperadmin())
        <section class="mb-6" aria-labelledby="proyectos-estado">
            <h2 id="proyectos-estado" class="mb-3 text-lg font-semibold">Proyectos por estado</h2>
            <p class="mb-3 text-slate-700">{{ $portfolio['total_projects'] }} proyectos en el portafolio.</p>
            <dl class="grid gap-3 sm:grid-cols-3">
                @foreach (\App\Enums\ProjectStatus::cases() as $status)
                    <div class="card">
                        <dt class="text-sm text-slate-700">{{ $status->label() }}</dt>
                        <dd class="text-3xl font-bold">{{ $portfolio['projects_by_status'][$status->value] ?? 0 }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section class="card mb-6" aria-labelledby="proyectos-gerente">
            <h2 id="proyectos-gerente" class="mb-3 text-lg font-semibold">Proyectos por gerente</h2>
            @if (count($portfolio['projects_by_manager']) > 0)
                <ul class="divide-y divide-slate-100">
                    @foreach ($portfolio['projects_by_manager'] as $manager)
                        <li class="flex justify-between gap-4 py-2">
                            <span>{{ $manager['manager_name'] ?? 'Gerente sin nombre' }}</span>
                            <span class="font-semibold">{{ $manager['total'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-slate-700">No hay proyectos asignados a gerentes.</p>
            @endif
        </section>
    @else
        <section class="card mb-6" aria-labelledby="resumen-proyectos">
            <h2 id="resumen-proyectos" class="mb-2 text-lg font-semibold">Mis proyectos</h2>
            <p class="text-slate-700">{{ $portfolio['total_projects'] }} proyectos asignados.</p>
        </section>
    @endif

    <section class="mb-6" aria-labelledby="por-fase"
        data-phase-distribution="{{ json_encode($phaseDistribution, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}">
        <h2 id="por-fase" class="mb-3 text-lg font-semibold">Proyectos por fase</h2>
        <div class="card mb-3 h-72">
            <canvas data-phase-chart hidden role="img" aria-label="Gráfico de barras: cantidad de proyectos por fase"></canvas>
        </div>
        <div class="card overflow-x-auto">
            <table class="w-full text-left">
                <caption class="sr-only">Distribución de proyectos por fase</caption>
                <thead>
                    <tr class="border-b border-slate-200">
                        <th scope="col" class="px-3 py-2 font-semibold">Fase</th>
                        <th scope="col" class="px-3 py-2 text-right font-semibold">Proyectos</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($phaseDistribution as $phase)
                        <tr class="border-b border-slate-100 last:border-0">
                            <td class="px-3 py-2">{{ $phase['label'] }}</td>
                            <td class="px-3 py-2 text-right font-semibold">{{ $phase['count'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if ($user->isSuperadmin())
        <section class="card mb-6" aria-labelledby="proyectos-alerta">
            <h2 id="proyectos-alerta" class="mb-3 text-lg font-semibold">Proyectos con alertas</h2>
            @if (count($portfolio['projects_with_alerts']) > 0)
                <ul class="divide-y divide-slate-100">
                    @foreach ($portfolio['projects_with_alerts'] as $item)
                        <li class="py-3">
                            <a class="font-medium text-brand-700 underline" href="{{ route('projects.scorecard', $item['project']) }}">
                                {{ $item['project']->code }} · {{ $item['project']->name }}
                            </a>
                            <span class="badge ml-2 {{ $item['health']['color'] === 'rojo' ? 'bg-red-100 text-red-900' : 'bg-amber-100 text-amber-900' }}">
                                {{ ucfirst($item['health']['color']) }}
                            </span>
                            <ul class="mt-1 list-disc pl-5 text-sm text-slate-700">
                                @foreach ($item['health']['reasons'] as $reason)
                                    <li>{{ $reason }}</li>
                                @endforeach
                            </ul>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-slate-700">No hay proyectos con alertas.</p>
            @endif
        </section>

        @if (count($portfolio['pending_approvals']) > 0)
            <section class="card mb-6 border-amber-600" aria-labelledby="aprobaciones-pendientes">
                <h2 id="aprobaciones-pendientes" class="mb-3 text-lg font-semibold">Aprobaciones pendientes</h2>
                <ul class="list-disc pl-5">
                    @foreach ($portfolio['pending_approvals'] as $project)
                        <li>
                            <a class="text-brand-700 underline" href="{{ route('projects.scorecard', $project) }}">
                                {{ $project->code }} · {{ $project->name }}
                            </a>
                            <a class="ml-2 text-sm text-slate-700 underline" href="{{ route('projects.show', $project) }}">
                                Revisar solicitud
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    @else
        <section class="card mb-6" aria-labelledby="proyectos-gerente-detalle">
            <h2 id="proyectos-gerente-detalle" class="mb-3 text-lg font-semibold">Estado de mis proyectos</h2>
            @if ($projects->isNotEmpty())
                <ul class="divide-y divide-slate-100">
                    @foreach ($projects as $item)
                        <li class="py-3">
                            <a class="font-medium text-brand-700 underline" href="{{ route('projects.scorecard', $item['project']) }}">
                                {{ $item['project']->code }} · {{ $item['project']->name }}
                            </a>
                            <p class="text-sm text-slate-700">
                                {{ $item['project']->current_phase->label() }} · Salud: {{ ucfirst($item['health']['color']) }}
                            </p>
                            @if ($item['health']['reasons'] !== [])
                                <ul class="list-disc pl-5 text-sm text-slate-700">
                                    @foreach ($item['health']['reasons'] as $reason)
                                        <li>{{ $reason }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-slate-700">Todavía no tiene proyectos asignados.</p>
            @endif
        </section>
    @endif
@endsection
