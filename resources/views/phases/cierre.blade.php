@php
    $projectId = (string) $project->getKey();
    $canManage = auth()->user()?->can('manage', $project) ?? false;
    $canDecideClosure = auth()->user()?->can('decideAdvance', $project) ?? false;
    /** @var \App\Services\ClosureService $closureService */
    $closureService = app(\App\Services\ClosureService::class);
    $closure = $closureService->forProject($project);
    $checklist = $closureService->checklistStatus($project);
    $report = $closure->final_report ?? $closureService->buildComparisonMetrics($project);
    $consolidatedLessons = \App\Models\ConsolidatedLesson::where('project_id', $projectId)->get();
    $ongoingLessons = $closureService->ongoingLessonsFromControl($projectId);
    $missingRequired = $project->pendingRequiredDeliverables();
@endphp

@error('closure')
    <div role="alert" class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-900">{{ $message }}</div>
@enderror

<section class="card mb-6" aria-labelledby="cierre-aceptacion-titulo">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="cierre-aceptacion-titulo" class="text-lg font-semibold">1. Lista de verificación y aceptación formal</h2>
            <p class="text-sm text-slate-600">Dominio PMBOK: Entrega · Todos los entregables del cliente deben estar aceptados y sin solicitudes de cambio pendientes</p>
        </div>
        @if ($closure->formal_acceptance_confirmed_at)
            <span class="badge bg-emerald-100 text-emerald-900">Confirmada por {{ $closure->formal_acceptance_confirmed_by }}</span>
        @endif
    </div>

    <div class="mb-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div class="rounded border border-slate-200 bg-slate-50/60 p-3">
            <h3 class="mb-2 text-sm font-semibold text-slate-800">Entregables del cliente ({{ $checklist['deliverables']->count() }})</h3>
            <ul class="space-y-1 text-sm">
                @forelse ($checklist['deliverables'] as $del)
                    <li class="flex items-center justify-between rounded bg-white px-3 py-1.5">
                        <span>{{ $del->name }}</span>
                        <span class="badge {{ $del->status === 'aceptado' ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-900' }}">
                            {{ $del->statusLabel() }}
                        </span>
                    </li>
                @empty
                    <li class="text-slate-600">Sin entregables del cliente registrados.</li>
                @endforelse
            </ul>
        </div>

        <div class="rounded border border-slate-200 bg-slate-50/60 p-3">
            <h3 class="mb-2 text-sm font-semibold text-slate-800">Solicitudes de cambio pendientes ({{ count($checklist['pending_changes']) }})</h3>
            @if (count($checklist['pending_changes']) === 0)
                <p class="text-sm text-emerald-800">No existen solicitudes de cambio pendientes de resolución.</p>
            @else
                <ul class="space-y-1 text-sm">
                    @foreach ($checklist['pending_changes'] as $chg)
                        <li class="rounded bg-amber-50 px-3 py-1.5 text-amber-950">
                            {{ $chg['title'] ?? $chg['description'] ?? 'Solicitud de cambio pendiente' }}
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    @if (! $checklist['can_confirm'])
        <div id="cierre-bloqueo" role="note" class="mb-4 rounded border border-amber-300 bg-amber-50 p-3 text-sm text-amber-950">
            <strong>Confirmación formal bloqueada:</strong> {{ implode(' ', $checklist['blocking_reasons']) }}
        </div>
    @endif

    @if ($closure->formal_acceptance_note)
        <p class="mb-3 text-sm text-slate-700"><strong>Acta de conformidad:</strong> {{ $closure->formal_acceptance_note }}</p>
    @endif

    @if ($canManage)
        <form method="POST" action="{{ route('projects.closure.formal-acceptance', $project) }}" class="space-y-3">
            @csrf
            <x-field name="note" label="Observaciones de conformidad del cliente (opcional)" :value="$closure->formal_acceptance_note" />
            @if ($checklist['can_confirm'])
                <button type="submit" class="btn-primary">Confirmar aceptación formal</button>
            @else
                {{-- aria-disabled en lugar de disabled: el botón sigue recibiendo el foco y anuncia el motivo del bloqueo. --}}
                <button type="button" class="btn-primary cursor-not-allowed opacity-60" aria-disabled="true" aria-describedby="cierre-bloqueo">
                    Confirmar aceptación formal
                </button>
            @endif
        </form>
    @endif
</section>

<section class="card mb-6" aria-labelledby="cierre-informe-titulo">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="cierre-informe-titulo" class="text-lg font-semibold">2. Informe final frente a la última línea base</h2>
            <p class="text-sm text-slate-600">
                Dominio PMBOK: Medición · Referencia: <strong>{{ $report['baseline_version'] !== null ? 'Línea base v' . $report['baseline_version'] : 'Plan base del proyecto' }}</strong>
            </p>
        </div>
        <a href="{{ route('projects.closure.final-report.pdf', $project) }}" class="btn-secondary">Descargar informe en PDF</a>
    </div>

    <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
        <article class="rounded border border-slate-200 bg-slate-50/60 p-3">
            <h3 class="text-xs font-semibold uppercase text-slate-600">Alcance</h3>
            <p class="mt-1 text-sm">Elementos planificados: <strong>{{ $report['scope']['planned_items'] }}</strong></p>
            <p class="text-sm">Entregables aceptados: <strong>{{ $report['scope']['accepted_deliverables'] }} / {{ $report['scope']['total_deliverables'] }}</strong></p>
            <p class="text-xs text-slate-600">Tareas cerradas: {{ $report['scope']['tasks_done'] }} / {{ $report['scope']['tasks_total'] }}</p>
        </article>

        <article class="rounded border border-slate-200 bg-slate-50/60 p-3">
            <h3 class="text-xs font-semibold uppercase text-slate-600">Cronograma</h3>
            <p class="mt-1 text-sm">Fin planificado: <strong>{{ $report['schedule']['planned_end_date'] ?? '—' }}</strong></p>
            <p class="text-sm">Fin real: <strong>{{ $report['schedule']['actual_end_date'] ?? '—' }}</strong></p>
            <p class="text-sm">SPI final: <strong>{{ $report['schedule']['spi'] !== null ? number_format((float) $report['schedule']['spi'], 3) : 'No aplica' }}</strong></p>
        </article>

        <article class="rounded border border-slate-200 bg-slate-50/60 p-3">
            <h3 class="text-xs font-semibold uppercase text-slate-600">Costo</h3>
            <p class="mt-1 text-sm">BAC: <strong>USD {{ number_format((float) $report['cost']['bac'], 2) }}</strong></p>
            <p class="text-sm">AC final: <strong>USD {{ number_format((float) $report['cost']['ac'], 2) }}</strong></p>
            <p class="text-sm">CPI final: <strong>{{ $report['cost']['cpi'] !== null ? number_format((float) $report['cost']['cpi'], 3) : 'No aplica' }}</strong></p>
        </article>

        <article class="rounded border border-slate-200 bg-slate-50/60 p-3">
            <h3 class="text-xs font-semibold uppercase text-slate-600">Calidad e incidentes</h3>
            <p class="mt-1 text-sm">Criterios de calidad: <strong>{{ $report['quality']['criteria_defined'] ? 'Aprobados' : 'Pendientes' }}</strong></p>
            <p class="text-sm">Incidentes: <strong>{{ $report['quality']['incidents_resolved'] }} / {{ $report['quality']['incidents_total'] }} resueltos</strong></p>
            <p class="text-xs text-slate-600">Reportados por cliente: {{ $report['quality']['client_incidents'] }}</p>
        </article>
    </div>

    @if (! empty($closure->final_report['conclusion']))
        <div class="mb-4 rounded border border-slate-200 bg-white p-3 text-sm">
            <strong>Conclusión registrada ({{ $closure->final_report['generated_by'] ?? 'Gerente' }}):</strong>
            <p class="mt-1 text-slate-700">{{ $closure->final_report['conclusion'] }}</p>
        </div>
    @endif

    @if ($canManage)
        <form method="POST" action="{{ route('projects.closure.final-report.store', $project) }}" class="space-y-3">
            @csrf
            <x-field name="conclusion" label="Conclusión ejecutiva del gerente de proyecto" type="textarea" required :value="$closure->final_report['conclusion'] ?? ''" />
            <button type="submit" class="btn-primary">Generar informe final</button>
        </form>
    @endif
</section>

<section class="card mb-6" aria-labelledby="cierre-lecciones-titulo">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="cierre-lecciones-titulo" class="text-lg font-semibold">3. Lecciones aprendidas consolidadas</h2>
            <p class="text-sm text-slate-600">Dominio PMBOK: Equipo · Al aprobarse el cierre, estas lecciones pasan al repositorio de consulta del portafolio</p>
        </div>
        <a href="{{ route('lessons.repository') }}" class="btn-secondary">Ver repositorio del portafolio</a>
    </div>

    @if (count($ongoingLessons) > 0)
        <div class="mb-4 rounded border border-blue-200 bg-blue-50/50 p-3 text-xs text-slate-800">
            <strong>Lecciones registradas durante el seguimiento ({{ count($ongoingLessons) }}):</strong>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($ongoingLessons as $ol)
                    <li>{{ $ol['situation'] ?? $ol['what_went_well'] ?? 'Lección en curso' }} — {{ $ol['recommendation'] ?? '' }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($canManage)
        <form method="POST" action="{{ route('projects.closure.lessons.store', $project) }}" class="mb-6 space-y-3 rounded border border-slate-200 bg-slate-50/60 p-4">
            @csrf
            <h3 class="font-semibold">Consolidar lección aprendida</h3>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <x-field name="what_went_well" label="¿Qué salió bien?" type="textarea" required />
                <x-field name="what_to_improve" label="¿Qué se debe mejorar?" type="textarea" required />
            </div>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <x-field name="recommendation" label="Recomendación para futuros proyectos" type="textarea" required />
                <div>
                    <label for="f-lesson-domain" class="form-label">Dominio de desempeño PMBOK</label>
                    <select id="f-lesson-domain" name="domain" class="form-input">
                        @foreach (\App\Enums\PerformanceDomain::cases() as $dom)
                            <option value="{{ $dom->value }}">{{ $dom->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <button type="submit" class="btn-primary">Guardar lección consolidada</button>
        </form>
    @endif

    <div class="space-y-3">
        @forelse ($consolidatedLessons as $lesson)
            <article class="rounded border border-slate-200 bg-white p-3 text-sm">
                <div class="mb-1 flex items-center justify-between">
                    <span class="badge bg-blue-100 text-blue-900">{{ \App\Enums\PerformanceDomain::from($lesson->domain)->label() }}</span>
                    <span class="text-xs text-slate-500">Consolidada por {{ $lesson->consolidated_by }}</span>
                </div>
                <p><strong>Qué salió bien:</strong> {{ $lesson->what_went_well }}</p>
                <p><strong>Qué mejorar:</strong> {{ $lesson->what_to_improve }}</p>
                <p><strong>Recomendación:</strong> {{ $lesson->recommendation }}</p>
            </article>
        @empty
            <p class="text-sm text-slate-500">Aún no se han consolidado lecciones aprendidas para este proyecto.</p>
        @endforelse
    </div>
</section>

<section class="card mb-6" aria-labelledby="cierre-aprobacion-titulo">
    <h2 id="cierre-aprobacion-titulo" class="mb-2 text-lg font-semibold">4. Aprobación del cierre y archivo del proyecto</h2>

    @if ($project->isReadOnly())
        <div class="rounded border border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-950">
            <strong>Proyecto cerrado y archivado en modo solo lectura</strong>
            @if ($closure->decided_by_name)
                <p class="mt-1">Aprobado por <strong>{{ $closure->decided_by_name }}</strong>: «{{ $closure->decision_comment }}»</p>
            @endif
        </div>
    @elseif ($closure->closure_status === 'pendiente')
        <p class="mb-3 text-sm text-slate-700">
            Solicitud de cierre enviada por <strong>{{ $closure->requested_by_name }}</strong>
            @if ($closure->request_comment) · «{{ $closure->request_comment }}» @endif
        </p>
        @if ($canDecideClosure)
            <form method="POST" action="{{ route('projects.closure.decide', $project) }}" class="space-y-3">
                @csrf
                <x-field name="comment" label="Comentario de la decisión de cierre" type="textarea" required />
                <div class="flex gap-2">
                    <button type="submit" name="decision" value="aprobar" class="btn-primary"
                            data-confirm="¿Aprobar el cierre de {{ $project->code }}? El proyecto quedará archivado en solo lectura y no se podrá reabrir.">Aprobar cierre y archivar</button>
                    <button type="submit" name="decision" value="rechazar" class="btn-danger"
                            data-confirm="¿Rechazar el cierre de {{ $project->code }}? El proyecto seguirá en la fase de Cierre y el gerente verá su comentario.">Rechazar cierre</button>
                </div>
            </form>
        @else
            <p class="text-sm text-slate-600">Esperando la aprobación final del Superadmin (PMO).</p>
        @endif
    @else
        @if ($closure->closure_status === 'rechazada' && $closure->decision_comment)
            <p class="mb-3 rounded border border-amber-300 bg-amber-50 p-3 text-sm text-amber-950">
                <strong>Último cierre rechazado por {{ $closure->decided_by_name }}:</strong> {{ $closure->decision_comment }}
            </p>
        @endif

        @if ($canManage)
            @if (count($missingRequired) > 0)
                <p class="text-sm text-slate-700">Para solicitar el cierre formal debes completar primero los {{ count($missingRequired) }} entregables obligatorios de Cierre.</p>
            @else
                <form method="POST" action="{{ route('projects.closure.request', $project) }}" class="space-y-3">
                    @csrf
                    <x-field name="comment" label="Comentario de cierre para la PMO (opcional)" type="textarea" />
                    <button type="submit" class="btn-primary">Solicitar cierre formal del proyecto</button>
                </form>
            @endif
        @else
            <p class="text-sm text-slate-600">Solo el gerente asignado puede solicitar el cierre del proyecto.</p>
        @endif
    @endif
</section>