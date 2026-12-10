@extends('layouts.app')
@section('title', 'CMI · '.$project->code)
@section('content')
    @php
        $historyFilters = $historyFilters ?? [];
        $definitions = $definitions ?? [];
    @endphp
    <div class="mb-6">
        <p class="text-sm text-slate-600">{{ $project->code }} · Gerente: {{ $project->manager?->name ?? '—' }} · Estado: {{ $project->status->label() }}</p>
        <h1 class="text-2xl font-bold">CMI del proyecto · {{ $project->name }}</h1>
        <nav class="mt-3 flex gap-3" aria-label="Exportar CMI del proyecto">
            <a class="text-brand-700 underline" href="{{ route('projects.cmi.export', [$project, 'format' => 'pdf'] + $historyFilters) }}">Exportar PDF</a>
            <a class="text-brand-700 underline" href="{{ route('projects.cmi.export', [$project, 'format' => 'xlsx'] + $historyFilters) }}">Exportar Excel</a>
        </nav>
    </div>

    <section class="card mb-6" aria-labelledby="fase-actual">
        <h2 id="fase-actual" class="mb-3 text-lg font-semibold">Fase actual</h2>
        <p class="text-xl font-semibold">{{ $kpis['phase']->label() }}</p>
        <p class="text-slate-700">Días en fase: {{ $kpis['days_in_phase'] }}</p>
    </section>

    <section class="card mb-6" aria-labelledby="entregables-obligatorios">
        <h2 id="entregables-obligatorios" class="mb-3 text-lg font-semibold">Entregables obligatorios</h2>
        <p class="mb-3 text-slate-700">
            {{ $kpis['required_deliverables']['completed'] }} de {{ $kpis['required_deliverables']['total'] }} entregables obligatorios completados;
            {{ $kpis['required_deliverables']['pending'] }} pendientes.
        </p>
        @php
            $requiredDeliverables = array_filter(
                $project->deliverablesFor($kpis['phase']),
                fn (array $deliverable): bool => $deliverable['required'],
            );
        @endphp
        @if (count($requiredDeliverables) > 0)
            <ul class="divide-y divide-slate-100">
                @foreach ($requiredDeliverables as $deliverable)
                    <li class="flex items-center gap-3 py-2">
                        <span class="badge {{ $deliverable['completed'] ? 'bg-green-100 text-green-900' : 'bg-slate-100 text-slate-800' }}">
                            {{ $deliverable['completed'] ? 'Completo' : 'Pendiente' }}
                        </span>
                        <span class="font-medium">{{ $deliverable['name'] }}</span>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="text-slate-700">No hay entregables obligatorios configurados para esta fase.</p>
        @endif
    </section>

    <section class="card mb-6" aria-labelledby="avance-ciclo">
        <h2 id="avance-ciclo" class="mb-3 text-lg font-semibold">Avance del ciclo de vida</h2>
        <p class="mb-3 text-slate-700">
            {{ $kpis['lifecycle']['completed_phases'] }} de {{ $kpis['lifecycle']['total_phases'] }} fases completadas.
        </p>
        <x-phase-stepper :progress="$progress" />
    </section>

    <section class="card mb-6" aria-labelledby="transicion-pendiente">
        <h2 id="transicion-pendiente" class="mb-3 text-lg font-semibold">Transición pendiente</h2>
        @if ($kpis['pending_transition'])
            @php
                $transition = $kpis['pending_transition'];
            @endphp
            <p>
                Solicitud pendiente para pasar de
                <strong>{{ \App\Enums\Phase::from($transition['from'])->label() }}</strong> a
                <strong>{{ \App\Enums\Phase::from($transition['to'])->label() }}</strong>.
            </p>
            <p class="text-slate-700">
                Solicitó {{ $transition['requested_by_name'] }} el
                {{ \Illuminate\Support\Carbon::parse($transition['requested_at'])->format('d/m/Y H:i') }}.
            </p>
            @if ($transition['request_comment'])
                <p class="text-slate-700">Comentario: «{{ $transition['request_comment'] }}»</p>
            @endif
        @else
            <p class="text-slate-700">No hay una solicitud de paso de fase pendiente.</p>
        @endif
    </section>

    @php
        $healthStyle = match ($kpis['health']['color']) {
            'rojo' => 'border-red-700 bg-red-50 text-red-900',
            'amarillo' => 'border-amber-600 bg-amber-50 text-amber-900',
            default => 'border-green-700 bg-green-50 text-green-900',
        };
    @endphp
    <section class="card border-l-4 {{ $healthStyle }}" aria-labelledby="salud-proyecto">
        <h2 id="salud-proyecto" class="mb-2 text-lg font-semibold">Semáforo de salud: {{ ucfirst($kpis['health']['color']) }}</h2>
        @if (count($kpis['health']['reasons']) > 0)
            <ul class="list-disc pl-5">
                @foreach ($kpis['health']['reasons'] as $reason)
                    <li>{{ $reason }}</li>
                @endforeach
            </ul>
        @else
            <p>Sin alertas de salud.</p>
        @endif
    </section>

    @isset($kpis['cmi_signals'])
        <section class="card mt-6" aria-labelledby="perspectivas-cmi">
            <h2 id="perspectivas-cmi" class="mb-4 text-lg font-semibold">Indicadores disponibles del CMI</h2>
            <p class="mb-4 text-sm text-slate-600">Los datos sin meta o umbral configurado se muestran como valor de origen; no se asigna un semáforo por defecto.</p>
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($kpis['cmi_signals'] as $perspective => $indicators)
                    <article class="min-w-0 rounded border p-4">
                        <h3 class="font-semibold">{{ \App\Support\KpiLabel::for($perspective) }}</h3>
                        <dl class="mt-2 space-y-1">
                            @foreach ($indicators as $name => $value)
                                @if (str_ends_with($name, '_status'))
                                    @continue
                                @endif
                                @if (str_ends_with($name, '_disponible') || str_ends_with($name, '_motivo_no_disponible') || str_ends_with($name, '_motivo'))
                                    @continue
                                @endif
                                <div class="flex justify-between gap-3 border-b py-1">
                                    <dt class="min-w-0 flex-1 break-words">{{ \App\Support\KpiLabel::for($name) }}</dt>
                                    <dd class="min-w-0 max-w-[65%] break-words text-right">
                                        @if ($name === 'encuestas_sponsor' && is_iterable($value))
                                            <ul class="text-left">
                                                @forelse ($value as $survey)
                                                    <li>{{ $survey['milestone'] }}: {{ $survey['rating'] }}/5 · {{ $survey['recorded_at'] ? \Illuminate\Support\Carbon::parse($survey['recorded_at'])->format('d/m/Y H:i') : 'sin fecha' }}
                                                        @if (($survey['status'] ?? null) !== null)
                                                            <span class="rounded px-2 py-1 text-xs {{ $survey['status'] === 'verde' ? 'bg-green-100 text-green-900' : ($survey['status'] === 'amarillo' ? 'bg-amber-100 text-amber-900' : 'bg-red-100 text-red-900') }}">{{ ucfirst($survey['status']) }}</span>
                                                        @else
                                                            <span class="text-xs text-slate-600">Semáforo no disponible</span>
                                                        @endif
                                                    </li>
                                                @empty
                                                    <li>Sin encuestas registradas</li>
                                                @endforelse
                                            </ul>
                                        @elseif ($name === 'hitos' && is_iterable($value))
                                            <ul class="text-left">
                                                @forelse ($value as $milestone)
                                                    <li>{{ $milestone['name'] }} ·
                                                        @switch($milestone['state'])
                                                            @case('completado_con_evidencia') Completado con evidencia @break
                                                            @case('cierre_sin_fecha_real') Cierre sin fecha real @break
                                                            @case('cierre_posterior_al_corte') Cierre posterior al corte @break
                                                            @case('en_curso') En curso @break
                                                            @default No iniciado
                                                        @endswitch
                                                        · Fecha planificada: {{ $milestone['planned_end_date'] ?: 'Sin fecha' }}
                                                    </li>
                                                @empty
                                                    <li>No hay hitos planificados</li>
                                                @endforelse
                                            </ul>
                                        @elseif (in_array($name, ['porcentaje_hitos_a_tiempo', 'rotacion_porcentaje'], true) && $value === null)
                                            <span>No disponible</span>
                                            <span class="block text-xs text-slate-600">{{ $indicators[$name === 'rotacion_porcentaje' ? 'rotacion_motivo_no_disponible' : 'porcentaje_hitos_a_tiempo_motivo'] }}</span>
                                        @else
                                        {{ ($value instanceof \Countable && ! is_array($value)) ? $value->count() : \App\Support\KpiFormat::value($value) }}
                                        @endif
                                        @if (isset($definitions[$name]) && $definitions[$name]->goal !== null)
                                            <span class="block text-xs text-slate-600">Meta: {{ $definitions[$name]->goal }}</span>
                                        @endif
                                        @if ($name === 'encuestas_sponsor' && isset($definitions['satisfaccion_sponsor']) && $definitions['satisfaccion_sponsor']->goal !== null)
                                            <span class="block text-xs text-slate-600">Meta satisfacción sponsor: {{ $definitions['satisfaccion_sponsor']->goal }}/5</span>
                                        @endif
                                        @php
                                            $semaphore = $kpis['cmi_signals'][$perspective][$name.'_status'] ?? null;
                                        @endphp
                                        @if ($semaphore !== null)
                                            <span class="ml-2 rounded px-2 py-1 text-xs {{ $semaphore === 'verde' ? 'bg-green-100 text-green-900' : ($semaphore === 'amarillo' ? 'bg-amber-100 text-amber-900' : 'bg-red-100 text-red-900') }}">{{ ucfirst($semaphore) }}</span>
                                        @elseif (is_numeric($value) || in_array($name, ['porcentaje_hitos_a_tiempo', 'rotacion_porcentaje'], true))
                                            <span class="ml-2 text-xs text-slate-600">Semáforo no disponible</span>
                                        @endif
                                        @php
                                            $trend = collect($history ?? [])->map(function ($snapshot) use ($perspective, $name) {
                                                return [
                                                    'captured_at' => $snapshot->captured_at,
                                                    'value' => data_get($snapshot->indicators, $perspective.'.'.$name),
                                                ];
                                            })->filter(fn ($point) => $point['value'] !== null);
                                        @endphp
                                        @if ($trend->isNotEmpty())
                                            <span class="block text-xs text-slate-600" aria-label="Tendencia de instantáneas disponibles">
                                                Tendencia: {{ $trend->map(fn ($point) => $point['captured_at']?->format('d/m/Y H:i').': '.\App\Support\KpiFormat::value($point['value']))->implode(' → ') }}
                                            </span>
                                        @endif
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                    </article>
                @endforeach
            </div>
            <section class="mt-4 border-t pt-3" aria-labelledby="historial-cmi">
                <h3 id="historial-cmi" class="font-semibold">Instantáneas disponibles (más recientes primero)</h3>
                <form method="get" action="{{ route('projects.cmi.full', $project) }}" class="my-3 flex flex-wrap items-end gap-3">
                    <label>Desde <input type="date" name="from" value="{{ $historyFilters['from'] ?? '' }}"></label>
                    <label>Hasta <input type="date" name="to" value="{{ $historyFilters['to'] ?? '' }}"></label>
                    <button class="btn-primary">Filtrar historial</button>
                    @if (($historyFilters['from'] ?? null) || ($historyFilters['to'] ?? null))
                        <a href="{{ route('projects.cmi.full', $project) }}" class="underline">Quitar filtros</a>
                    @endif
                </form>
                @forelse ($history ?? [] as $snapshot)
                    <details class="py-1">
                        <summary>{{ $snapshot->captured_at?->format('d/m/Y H:i') }} · {{ ['evm_report' => 'Informe EVM', 'weekly' => 'Captura semanal', 'manual' => 'Captura manual'][$snapshot->source] ?? $snapshot->source }}</summary>
                        <pre class="overflow-x-auto whitespace-pre-wrap text-xs">{{ json_encode($snapshot->indicators, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
                    </details>
                @empty
                    <p class="text-slate-600">Aún no hay instantáneas históricas.</p>
                @endforelse
            </section>
            @isset($milestones, $members)
                @can('manage', $project)
                <div class="mt-4 grid gap-4 border-t pt-4 md:grid-cols-3">
                    <form method="post" action="{{ route('projects.cmi.surveys.store', $project) }}" class="space-y-2">@csrf
                        <h3 class="font-semibold">Registrar satisfacción del sponsor</h3>
                        <label class="block">Hito <select name="activity_id" required>@foreach ($milestones as $milestone)<option value="{{ $milestone->getKey() }}">{{ $milestone->name }}</option>@endforeach</select></label>
                        <label class="block">Sponsor <input name="sponsor_name" required maxlength="160"></label>
                        <label class="block">Calificación (1–5) <input type="number" name="rating" min="1" max="5" required></label>
                        <label class="block">Comentario <input name="comment" maxlength="2000"></label>
                        <button class="btn-primary">Guardar encuesta</button>
                    </form>
                    <form method="post" action="{{ route('projects.cmi.trainings.store', $project) }}" class="space-y-2">@csrf
                        <h3 class="font-semibold">Registrar capacitación</h3>
                        <label class="block">Miembro <select name="team_member_id" required>@foreach ($members as $member)<option value="{{ $member->getKey() }}">{{ $member->name }}</option>@endforeach</select></label>
                        <label class="block">Capacitación <input name="description" required maxlength="500"></label>
                        <label class="block">Horas <input type="number" name="hours" min="0.01" step="0.01" required></label>
                        <button class="btn-primary">Guardar capacitación</button>
                    </form>
                    <form method="post" action="{{ route('projects.cmi.departures.store', $project) }}" class="space-y-2">@csrf
                        <h3 class="font-semibold">Registrar baja de equipo</h3>
                        <label class="block">Miembro <select name="team_member_id" required>@foreach ($members as $member)<option value="{{ $member->getKey() }}">{{ $member->name }}</option>@endforeach</select></label>
                        <label class="block">Fecha efectiva <input type="date" name="effective_at" max="{{ now()->toDateString() }}" required></label>
                        <label class="block">Motivo <input name="reason" maxlength="1000"></label>
                        <button class="btn-primary">Guardar baja</button>
                    </form>
                </div>
                @endcan
            @endisset
        </section>
    @endisset
@endsection
