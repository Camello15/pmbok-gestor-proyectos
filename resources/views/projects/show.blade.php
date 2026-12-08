@extends('layouts.app')
@section('title', $project->code)
@section('content')
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm text-slate-600">{{ $project->code }} · Gerente: {{ $project->manager?->name ?? '—' }} · Estado: {{ $project->status->label() }}</p>
            <h1 class="text-2xl font-bold">{{ $project->name }}</h1>
            @if ($project->isReadOnly())
                <p class="badge mt-1 bg-slate-200 text-slate-800">Proyecto cerrado · solo lectura</p>
            @elseif (auth()->user()->isSuperadmin())
                <p class="badge mt-1 bg-slate-100 text-slate-800">Vista de la PMO · solo lectura del contenido</p>
            @endif
        </div>
        @can('update', $project)
            <a href="{{ route('projects.edit', $project) }}" class="btn-secondary">Editar datos generales</a>
        @endcan
    </div>

    <section class="mb-6" aria-labelledby="ciclo">
        <h2 id="ciclo" class="mb-2 text-lg font-semibold">Ciclo de vida</h2>
        <x-phase-stepper :progress="$progress" />
    </section>

    {{-- Punto de extensión para las specs 004-009: cada fase añade su vista en resources/views/phases/{fase}.blade.php --}}
    @includeIf('phases.'.$project->current_phase->value, ['project' => $project])

    <section class="card mb-6" aria-labelledby="entregables">
        <h2 id="entregables" class="mb-3 text-lg font-semibold">Entregables de la fase {{ $project->current_phase->label() }}</h2>
        @php($deliverables = $project->deliverablesFor($project->current_phase))
        @if (count($deliverables) === 0)
            <p class="text-slate-700">Esta fase no tiene entregables configurados. La PMO puede añadirlos en «Plantillas de fase».</p>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($deliverables as $d)
                    <li class="flex flex-wrap items-center gap-3 py-2">
                        <span class="badge {{ $d['completed'] ? 'bg-green-100 text-green-900' : 'bg-slate-100 text-slate-800' }}">{{ $d['completed'] ? 'Completo' : 'Pendiente' }}</span>
                        <span class="font-medium">{{ $d['name'] }}</span>
                        @if ($d['required'])<span class="text-xs text-slate-600">(obligatorio)</span>@endif
                        <span class="text-xs text-slate-600">Dominio: {{ \App\Enums\PerformanceDomain::from($d['domain'])->label() }}</span>
                        @if ($d['completed'])
                            <span class="text-xs text-slate-600">por {{ $d['completed_by_name'] }} el {{ \Illuminate\Support\Carbon::parse($d['completed_at'])->format('d/m/Y') }}</span>
                        @endif
                        @can('manage', $project)
                            @if (! $d['auto'])
                                <form method="POST" action="{{ route('projects.deliverables.update', [$project, $d['key']]) }}" class="ml-auto flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="completed" value="{{ $d['completed'] ? 0 : 1 }}">
                                    @unless ($d['completed'])
                                        <label for="ev-{{ $d['key'] }}" class="sr-only">Evidencia de «{{ $d['name'] }}»</label>
                                        <input id="ev-{{ $d['key'] }}" name="evidence" class="form-input w-56" placeholder="Evidencia o enlace (opcional)">
                                    @endunless
                                    <button type="submit" class="btn-secondary">{{ $d['completed'] ? 'Reabrir' : 'Marcar completo' }}</button>
                                </form>
                            @else
                                <span class="ml-auto text-xs text-slate-600">Se completa desde su sección</span>
                            @endif
                        @endcan
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="card mb-6" aria-labelledby="paso-fase">
        <h2 id="paso-fase" class="mb-3 text-lg font-semibold">Paso de fase</h2>
        @if ($pendingTransition)
            <p class="mb-3">
                Solicitud pendiente para pasar a <strong>{{ ($pendingTransition['to'] ?? '') === 'cerrado' ? 'Proyecto cerrado' : \App\Enums\Phase::from($pendingTransition['to'])->label() }}</strong>,
                enviada por {{ $pendingTransition['requested_by_name'] }} el {{ \Illuminate\Support\Carbon::parse($pendingTransition['requested_at'])->format('d/m/Y H:i') }}.
                @if ($pendingTransition['request_comment']) Comentario: «{{ $pendingTransition['request_comment'] }}». @endif
            </p>
            @can('decideAdvance', $project)
                <form method="POST" action="{{ route('projects.transitions.decide', $project) }}" class="space-y-3">
                    @csrf
                    <x-field name="comment" label="Comentario de la decisión" type="textarea" required hint="Queda registrado en el historial y en la auditoría." />
                    <div class="flex gap-2">
                        <button type="submit" name="decision" value="aprobar" class="btn-primary">Aprobar paso de fase</button>
                        <button type="submit" name="decision" value="rechazar" class="btn-danger">Rechazar</button>
                    </div>
                </form>
            @else
                <p class="text-slate-700">Esperando la aprobación de la PMO.</p>
            @endcan
        @elseif ($project->current_phase->isLast())
            <p class="text-slate-700">El proyecto está en la última fase. El cierre formal se realiza desde la sección de Cierre.</p>
        @else
            @can('requestAdvance', $project)
                @php($missing = $project->pendingRequiredDeliverables())
                @if (count($missing) > 0)
                    <p class="text-slate-700">Para solicitar el paso a <strong>{{ $project->current_phase->next()?->label() }}</strong> faltan {{ count($missing) }} entregables obligatorios.</p>
                @else
                    <form method="POST" action="{{ route('projects.transitions.store', $project) }}" class="space-y-3"
                          data-confirm="¿Enviar a la PMO la solicitud de paso a {{ $project->current_phase->next()?->label() }}?">
                        @csrf
                        <x-field name="comment" label="Comentario para la PMO (opcional)" type="textarea" />
                        <button type="submit" class="btn-primary">Solicitar paso a {{ $project->current_phase->next()?->label() }}</button>
                    </form>
                @endif
            @else
                <p class="text-slate-700">Solo el gerente asignado puede solicitar el paso de fase.</p>
            @endcan
        @endif
    </section>

    <section class="card" aria-labelledby="historial">
        <h2 id="historial" class="mb-3 text-lg font-semibold">Historial de pasos de fase</h2>
        @if (count($project->transitions ?? []) === 0)
            <p class="text-slate-700">Todavía no hay solicitudes de paso de fase.</p>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th scope="col">De → a</th><th scope="col">Solicitó</th><th scope="col">Resultado</th><th scope="col">Decidió</th><th scope="col">Comentario</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (array_reverse($project->transitions) as $t)
                            <tr>
                                <td>{{ \App\Enums\Phase::from($t['from'])->label() }} → {{ ($t['to'] ?? '') === 'cerrado' ? 'Proyecto cerrado' : \App\Enums\Phase::from($t['to'])->label() }}</td>
                                <td>{{ $t['requested_by_name'] }}<br><span class="text-xs text-slate-600">{{ \Illuminate\Support\Carbon::parse($t['requested_at'])->format('d/m/Y H:i') }}</span></td>
                                <td>{{ ucfirst($t['status']) }}</td>
                                <td>@if ($t['decided_by_name']){{ $t['decided_by_name'] }}<br><span class="text-xs text-slate-600">{{ \Illuminate\Support\Carbon::parse($t['decided_at'])->format('d/m/Y H:i') }}</span>@else — @endif</td>
                                <td>{{ $t['decision_comment'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
