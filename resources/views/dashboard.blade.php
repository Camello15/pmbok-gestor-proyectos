@extends('layouts.app')
@section('title', 'Inicio')
@section('content')
    <h1 class="mb-1 text-2xl font-bold">Hola, {{ auth()->user()->name }}</h1>
    <p class="mb-6 text-slate-700">
        {{ auth()->user()->isSuperadmin() ? 'Resumen del portafolio de la PMO.' : 'Resumen de los proyectos que tiene asignados.' }}
        {{-- La spec 005 (CMI básico) reemplaza esta página por el cuadro de mando. --}}
    </p>

    @if ($pendingApprovals->isNotEmpty())
        <section class="card mb-6 border-amber-600" aria-labelledby="pendientes">
            <h2 id="pendientes" class="mb-2 text-lg font-semibold">Solicitudes de paso de fase por aprobar</h2>
            <ul class="list-disc pl-5">
                @foreach ($pendingApprovals as $project)
                    <li><a class="text-brand-700 underline" href="{{ route('projects.show', $project) }}">{{ $project->code }} · {{ $project->name }}</a></li>
                @endforeach
            </ul>
        </section>
    @endif

    <section aria-labelledby="por-fase">
        <h2 id="por-fase" class="mb-3 text-lg font-semibold">Proyectos por fase</h2>
        @if ($projects->isEmpty())
            <div class="card text-slate-700">
                @if (auth()->user()->isSuperadmin())
                    Aún no hay proyectos. <a class="text-brand-700 underline" href="{{ route('projects.create') }}">Cree el primero</a> y asígnele un gerente.
                @else
                    Todavía no tiene proyectos asignados. La PMO le asignará uno.
                @endif
            </div>
        @else
            <div class="grid gap-3 sm:grid-cols-5">
                @foreach (\App\Enums\Phase::cases() as $phase)
                    <div class="card">
                        <p class="text-sm text-slate-700">{{ $phase->label() }}</p>
                        <p class="text-3xl font-bold">{{ $projects->filter(fn ($p) => $p->current_phase === $phase)->count() }}</p>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
