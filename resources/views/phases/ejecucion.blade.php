@php
    $projectId = (string) $project->getKey();
    $canManage = auth()->user()?->can('manage', $project) ?? false;
    $tasks = \App\Models\Task::where('project_id', $projectId)->get();
    $latestBaseline = \App\Models\Baseline::where('project_id', $projectId)->orderByDesc('version')->first();
    $baselineActivities = $latestBaseline?->activities ?? [];
    $columns = \App\Models\Task::STATUSES;

    $teamMembers = \App\Models\TeamMember::where('project_id', $projectId)->get();
    $timeEntries = \App\Models\TimeEntry::where('project_id', $projectId)->orderByDesc('date')->get();
    $directCosts = \App\Models\DirectCost::where('project_id', $projectId)->orderByDesc('date')->get();
    $totalLaborCost = round((float) $timeEntries->sum('cost'), 2);
    $totalDirectCost = round((float) $directCosts->sum('amount'), 2);
    $totalActualCost = round($totalLaborCost + $totalDirectCost, 2);
    $tasksById = $tasks->keyBy(fn ($t) => (string) $t->getKey());
    $membersById = $teamMembers->keyBy(fn ($m) => (string) $m->getKey());

    $incidentStatusFilter = (string) request()->query('incident_status', '');
    $incidentPriorityFilter = (string) request()->query('incident_priority', '');
    $incidentClientFilter = (string) request()->query('incident_client', '');

    $incidentQuery = \App\Models\Incident::where('project_id', $projectId);
    if ($incidentStatusFilter !== '') {
        $incidentQuery->where('status', $incidentStatusFilter);
    }
    if ($incidentPriorityFilter !== '') {
        $incidentQuery->where('priority', $incidentPriorityFilter);
    }
    if ($incidentClientFilter === '1') {
        $incidentQuery->where('reported_by_client', true);
    } elseif ($incidentClientFilter === '0') {
        $incidentQuery->where('reported_by_client', false);
    }
    $incidents = $incidentQuery->get();

    $clientDeliverables = \App\Models\ClientDeliverable::where('project_id', $projectId)->get();
@endphp

<section class="card mb-6" aria-labelledby="kanban-titulo">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="kanban-titulo" class="text-lg font-semibold">1. Tablero Kanban de ejecución</h2>
            <p class="text-sm text-slate-600">Dominios PMBOK: Trabajo del proyecto · Equipo · Usa los controles «Mover a» o arrastra las tarjetas entre columnas</p>
        </div>
        @if ($canManage && $latestBaseline !== null)
            <form method="POST" action="{{ route('projects.execution.tasks.sync-baseline', $project) }}">
                @csrf
                <button type="submit" class="btn-secondary">Derivar tareas de línea base v{{ $latestBaseline->version }}</button>
            </form>
        @endif
    </div>

    @error('task')
        <div role="alert" class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-900">{{ $message }}</div>
    @enderror

    @if ($canManage)
        <form method="POST" action="{{ route('projects.execution.tasks.store', $project) }}" class="mb-6 space-y-3 rounded border border-slate-200 bg-slate-50/60 p-4">
            @csrf
            <h3 class="font-semibold">Agregar tarea manual al tablero</h3>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <x-field name="title" label="Título de la tarea" required />
                <div>
                    <label for="f-task-act" class="form-label">Actividad de línea base (para cálculo EV)</label>
                    <select id="f-task-act" name="activity_id" class="form-input">
                        <option value="">— Sin vincular —</option>
                        @foreach ($baselineActivities as $bAct)
                            <option value="{{ $bAct['id'] }}">{{ $bAct['name'] }} (USD {{ number_format((float) ($bAct['planned_cost'] ?? 0), 2) }})</option>
                        @endforeach
                    </select>
                </div>
                <x-field name="responsible" label="Responsable" />
            </div>
            <button type="submit" class="btn-primary">Agregar tarea</button>
        </form>
    @endif

    <div class="grid grid-cols-1 gap-4 md:grid-cols-4" role="region" aria-label="Columnas del tablero Kanban">
        @foreach ($columns as $colKey => $colLabel)
            @php
                $colTasks = $tasks->where('status', $colKey);
            @endphp
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3"
                 data-kanban-column="{{ $colKey }}">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="font-semibold text-slate-800">{{ $colLabel }}</h3>
                    <span class="badge bg-slate-200 text-slate-800">{{ $colTasks->count() }}</span>
                </div>

                <div class="space-y-3">
                    @forelse ($colTasks as $task)
                        <article class="rounded border border-slate-200 bg-white p-3 shadow-xs"
                                 draggable="{{ $canManage ? 'true' : 'false' }}"
                                 data-kanban-task="{{ $task->getKey() }}">
                            <div class="mb-1 flex items-start justify-between gap-2">
                                <h4 class="font-semibold text-slate-900">{{ $task->title }}</h4>
                                <span class="badge bg-blue-100 text-blue-900">{{ $task->percent_complete }} %</span>
                            </div>
                            <p class="mb-2 text-xs text-slate-600">
                                Responsable: <strong>{{ $task->responsible ?? 'Sin asignar' }}</strong>
                                @if ($task->actual_start_date)
                                    · Inicio real: {{ $task->actual_start_date }}
                                @endif
                            </p>

                            @if ($canManage)
                                <form id="task-form-{{ $task->getKey() }}" method="POST" action="{{ route('projects.execution.tasks.update', [$project, $task]) }}" class="space-y-2 border-t border-slate-100 pt-2">
                                    @csrf
                                    @method('PATCH')
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label for="status-{{ $task->getKey() }}" class="block text-xs font-medium text-slate-700">Mover a</label>
                                            <select id="status-{{ $task->getKey() }}" name="status" class="form-input py-1 text-xs">
                                                @foreach ($columns as $optKey => $optLabel)
                                                    <option value="{{ $optKey }}" @selected($task->status === $optKey)>{{ $optLabel }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label for="pct-{{ $task->getKey() }}" class="block text-xs font-medium text-slate-700">Avance (%)</label>
                                            <input id="pct-{{ $task->getKey() }}" type="number" name="percent_complete" min="0" max="100" value="{{ $task->percent_complete }}" class="form-input py-1 text-xs">
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label for="resp-{{ $task->getKey() }}" class="block text-xs font-medium text-slate-700">Responsable</label>
                                            <input id="resp-{{ $task->getKey() }}" type="text" name="responsible" value="{{ $task->responsible }}" class="form-input py-1 text-xs">
                                        </div>
                                        <div>
                                            <label for="start-{{ $task->getKey() }}" class="block text-xs font-medium text-slate-700">Inicio real</label>
                                            <input id="start-{{ $task->getKey() }}" type="date" name="actual_start_date" value="{{ $task->actual_start_date }}" class="form-input py-1 text-xs">
                                        </div>
                                    </div>
                                    <button type="submit" class="btn-secondary w-full py-1 text-xs">Actualizar tarea</button>
                                </form>
                            @endif
                        </article>
                    @empty
                        <p class="text-xs text-slate-500">Sin tareas en esta columna.</p>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
</section>

<section class="card mb-6" aria-labelledby="costos-reales-titulo">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="costos-reales-titulo" class="text-lg font-semibold">2. Horas trabajadas y costos reales (AC)</h2>
            <p class="text-sm text-slate-600">Costo real acumulado (AC): <strong>USD {{ number_format($totalActualCost, 2) }}</strong> (Mano de obra: USD {{ number_format($totalLaborCost, 2) }} · Costos directos: USD {{ number_format($totalDirectCost, 2) }})</p>
        </div>
    </div>

    @error('cost')
        <div role="alert" class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-900">{{ $message }}</div>
    @enderror

    @if ($canManage)
        <div class="mb-6 grid grid-cols-1 gap-4 lg:grid-cols-3">
            <form method="POST" action="{{ route('projects.execution.team-members.store', $project) }}" class="space-y-3 rounded border border-slate-200 bg-slate-50/60 p-4">
                @csrf
                <h3 class="font-semibold">Equipo del proyecto (tarifa/h)</h3>
                <x-field name="name" label="Nombre del miembro" required />
                <x-field name="role" label="Rol" required />
                <div>
                    <label for="f-member-rate" class="form-label">Tarifa por hora (USD)</label>
                    <input id="f-member-rate" type="number" step="0.01" min="0.01" name="hourly_rate" required class="form-input">
                </div>
                <button type="submit" class="btn-secondary">Agregar miembro</button>
            </form>

            <form method="POST" action="{{ route('projects.execution.time-entries.store', $project) }}" class="space-y-3 rounded border border-slate-200 bg-slate-50/60 p-4">
                @csrf
                <h3 class="font-semibold">Registrar horas por tarea</h3>
                <div>
                    <label for="f-te-task" class="form-label">Tarea</label>
                    <select id="f-te-task" name="task_id" required class="form-input">
                        <option value="">Selecciona una tarea…</option>
                        @foreach ($tasks as $t)
                            <option value="{{ $t->getKey() }}">{{ $t->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-te-member" class="form-label">Miembro del equipo</label>
                    <select id="f-te-member" name="team_member_id" required class="form-input">
                        <option value="">Selecciona un miembro…</option>
                        @foreach ($teamMembers as $m)
                            <option value="{{ $m->getKey() }}">{{ $m->name }} (USD {{ number_format((float) $m->hourly_rate, 2) }}/h)</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="f-te-date" class="form-label">Fecha</label>
                        <input id="f-te-date" type="date" name="date" max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" required class="form-input">
                    </div>
                    <div>
                        <label for="f-te-hours" class="form-label">Horas</label>
                        <input id="f-te-hours" type="number" step="0.25" min="0.25" max="24" name="hours" required class="form-input">
                    </div>
                </div>
                <x-field name="description" label="Descripción del trabajo" required />
                <button type="submit" class="btn-primary">Registrar horas</button>
            </form>

            <form method="POST" action="{{ route('projects.execution.direct-costs.store', $project) }}" class="space-y-3 rounded border border-slate-200 bg-slate-50/60 p-4">
                @csrf
                <h3 class="font-semibold">Registrar costo directo</h3>
                <x-field name="concept" label="Concepto (licencia, servicio, insumo)" required />
                <x-field name="category" label="Categoría" />
                <div>
                    <label for="f-dc-task" class="form-label">Tarea asociada (opcional)</label>
                    <select id="f-dc-task" name="task_id" class="form-input">
                        <option value="">— General del proyecto —</option>
                        @foreach ($tasks as $t)
                            <option value="{{ $t->getKey() }}">{{ $t->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="f-dc-date" class="form-label">Fecha</label>
                        <input id="f-dc-date" type="date" name="date" max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" required class="form-input">
                    </div>
                    <div>
                        <label for="f-dc-amount" class="form-label">Importe (USD)</label>
                        <input id="f-dc-amount" type="number" step="0.01" min="0.01" name="amount" required class="form-input">
                    </div>
                </div>
                <button type="submit" class="btn-primary">Registrar costo directo</button>
            </form>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div class="overflow-x-auto">
            <h3 class="mb-2 text-sm font-semibold text-slate-800">Registro de horas ({{ $timeEntries->count() }})</h3>
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-600">
                    <tr>
                        <th class="px-3 py-2">Fecha</th>
                        <th class="px-3 py-2">Miembro / Tarea</th>
                        <th class="px-3 py-2 text-right">Horas</th>
                        <th class="px-3 py-2 text-right">Costo</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($timeEntries as $entry)
                        <tr>
                            <td class="px-3 py-2">{{ $entry->date }}</td>
                            <td class="px-3 py-2">
                                <strong>{{ $membersById->get((string) $entry->team_member_id)?->name ?? 'Miembro' }}</strong>
                                <div class="text-xs text-slate-500">{{ $tasksById->get((string) $entry->task_id)?->title ?? 'Tarea' }} · {{ $entry->description }}</div>
                            </td>
                            <td class="px-3 py-2 text-right">{{ number_format((float) $entry->hours, 2) }} h</td>
                            <td class="px-3 py-2 text-right font-medium">USD {{ number_format((float) $entry->cost, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-3 py-3 text-slate-500">Sin horas registradas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="overflow-x-auto">
            <h3 class="mb-2 text-sm font-semibold text-slate-800">Costos directos ({{ $directCosts->count() }})</h3>
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-600">
                    <tr>
                        <th class="px-3 py-2">Fecha</th>
                        <th class="px-3 py-2">Concepto</th>
                        <th class="px-3 py-2 text-right">Importe</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($directCosts as $dc)
                        <tr>
                            <td class="px-3 py-2">{{ $dc->date }}</td>
                            <td class="px-3 py-2">
                                <strong>{{ $dc->concept }}</strong>
                                @if ($dc->category)
                                    <span class="text-xs text-slate-500">({{ $dc->category }})</span>
                                @endif
                            </td>
                            <td class="px-3 py-2 text-right font-medium">USD {{ number_format((float) $dc->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-3 py-3 text-slate-500">Sin costos directos registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="card mb-6" aria-labelledby="incidentes-titulo">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="incidentes-titulo" class="text-lg font-semibold">3. Gestión de incidentes</h2>
            <p class="text-sm text-slate-600">Registro y seguimiento de impedimentos e incidentes reportados por el equipo o el cliente</p>
        </div>
    </div>

    @error('incident')
        <div role="alert" class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-900">{{ $message }}</div>
    @enderror

    @if ($canManage)
        <form method="POST" action="{{ route('projects.execution.incidents.store', $project) }}" class="mb-6 space-y-3 rounded border border-slate-200 bg-slate-50/60 p-4">
            @csrf
            <h3 class="font-semibold">Registrar nuevo incidente</h3>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <x-field name="title" label="Título del incidente" required />
                <div>
                    <label for="f-inc-priority" class="form-label">Prioridad</label>
                    <select id="f-inc-priority" name="priority" class="form-input">
                        @foreach (\App\Models\Incident::PRIORITIES as $pKey => $pLabel)
                            <option value="{{ $pKey }}" @selected($pKey === 'media')>{{ $pLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <x-field name="owner" label="Responsable" />
            </div>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <x-field name="description" label="Descripción" required />
                <x-field name="resolution" label="Resolución (si aplica)" />
            </div>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <label class="inline-flex items-center gap-2 text-sm text-slate-800">
                    <input type="checkbox" name="reported_by_client" value="1" class="rounded border-slate-300">
                    <span>Reportado por el cliente</span>
                </label>
                <button type="submit" class="btn-primary">Registrar incidente</button>
            </div>
        </form>
    @endif

    <form method="GET" action="{{ route('projects.show', $project) }}" class="mb-4 grid grid-cols-1 gap-3 rounded border border-slate-200 bg-white p-3 md:grid-cols-4">
        <div>
            <label for="flt-inc-status" class="block text-xs font-medium text-slate-700">Filtrar por estado</label>
            <select id="flt-inc-status" name="incident_status" class="form-input py-1 text-sm">
                <option value="">Todos</option>
                @foreach (\App\Models\Incident::STATUSES as $sKey => $sLabel)
                    <option value="{{ $sKey }}" @selected($incidentStatusFilter === $sKey)>{{ $sLabel }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="flt-inc-priority" class="block text-xs font-medium text-slate-700">Filtrar por prioridad</label>
            <select id="flt-inc-priority" name="incident_priority" class="form-input py-1 text-sm">
                <option value="">Todas</option>
                @foreach (\App\Models\Incident::PRIORITIES as $pKey => $pLabel)
                    <option value="{{ $pKey }}" @selected($incidentPriorityFilter === $pKey)>{{ $pLabel }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="flt-inc-client" class="block text-xs font-medium text-slate-700">Origen</label>
            <select id="flt-inc-client" name="incident_client" class="form-input py-1 text-sm">
                <option value="">Todos</option>
                <option value="1" @selected($incidentClientFilter === '1')>Reportado por el cliente</option>
                <option value="0" @selected($incidentClientFilter === '0')>Interno</option>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="btn-secondary py-1 text-sm">Filtrar</button>
            <a href="{{ route('projects.show', $project) }}" class="text-xs text-slate-600 underline">Limpiar</a>
        </div>
    </form>

    <div class="space-y-3">
        @forelse ($incidents as $incident)
            <article class="rounded border border-slate-200 bg-white p-4">
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="font-semibold text-slate-900">{{ $incident->title }}</h3>
                        <span class="badge bg-amber-100 text-amber-900">{{ $incident->priorityLabel() }}</span>
                        <span class="badge bg-slate-200 text-slate-800">{{ $incident->statusLabel() }}</span>
                        @if ($incident->reported_by_client)
                            <span class="badge bg-purple-100 text-purple-900">Reportado por el cliente</span>
                        @endif
                    </div>
                    <span class="text-xs text-slate-500">Responsable: <strong>{{ $incident->owner ?? 'Sin asignar' }}</strong></span>
                </div>
                <p class="mb-2 text-sm text-slate-700">{{ $incident->description }}</p>
                @if ($incident->resolution)
                    <p class="mb-2 rounded bg-emerald-50 p-2 text-xs text-emerald-900"><strong>Resolución:</strong> {{ $incident->resolution }}</p>
                @endif

                @if ($canManage)
                    <form method="POST" action="{{ route('projects.execution.incidents.update', [$project, $incident]) }}" class="mt-3 grid grid-cols-1 gap-2 border-t border-slate-100 pt-3 md:grid-cols-5">
                        @csrf
                        @method('PATCH')
                        <select name="priority" aria-label="Prioridad" class="form-input py-1 text-xs">
                            @foreach (\App\Models\Incident::PRIORITIES as $pKey => $pLabel)
                                <option value="{{ $pKey }}" @selected($incident->priority === $pKey)>{{ $pLabel }}</option>
                            @endforeach
                        </select>
                        <select name="status" aria-label="Estado" class="form-input py-1 text-xs">
                            @foreach (\App\Models\Incident::STATUSES as $sKey => $sLabel)
                                <option value="{{ $sKey }}" @selected($incident->status === $sKey)>{{ $sLabel }}</option>
                            @endforeach
                        </select>
                        <label for="inc-owner-{{ $incident->getKey() }}" class="sr-only">Responsable</label>
                        <input type="text" id="inc-owner-{{ $incident->getKey() }}" name="owner" value="{{ $incident->owner }}" placeholder="Responsable" class="form-input py-1 text-xs">
                        <label for="inc-resolution-{{ $incident->getKey() }}" class="sr-only">Resolución</label>
                        <input type="text" id="inc-resolution-{{ $incident->getKey() }}" name="resolution" value="{{ $incident->resolution }}" placeholder="Resolución" class="form-input py-1 text-xs">
                        <div class="flex items-center gap-2">
                            <input type="hidden" name="reported_by_client" value="{{ $incident->reported_by_client ? '1' : '0' }}">
                            <button type="submit" class="btn-secondary w-full py-1 text-xs">Actualizar</button>
                        </div>
                    </form>
                @endif
            </article>
        @empty
            <p class="text-sm text-slate-500">No hay incidentes que coincidan con el filtro.</p>
        @endforelse
    </div>
</section>

<section class="card mb-6" aria-labelledby="entregables-cliente-titulo">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="entregables-cliente-titulo" class="text-lg font-semibold">4. Entregables del producto y aceptación del cliente</h2>
            <p class="text-sm text-slate-600">Dominio PMBOK: Entrega · Presentación formal al cliente, aceptación o rechazo con motivo auditado</p>
        </div>
    </div>

    @error('client_deliverable')
        <div role="alert" class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-900">{{ $message }}</div>
    @enderror

    @if ($canManage)
        <form method="POST" action="{{ route('projects.execution.client-deliverables.store', $project) }}" class="mb-6 space-y-3 rounded border border-slate-200 bg-slate-50/60 p-4">
            @csrf
            <h3 class="font-semibold">Definir entregable del producto</h3>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <x-field name="name" label="Nombre del entregable" required />
                <div>
                    <label for="f-cd-type" class="form-label">Origen en planificación</label>
                    <select id="f-cd-type" name="scope_ref_type" class="form-input">
                        <option value="">— General —</option>
                        <option value="wbs">Paquete EDT</option>
                        <option value="backlog">Historia Backlog</option>
                    </select>
                </div>
                <x-field name="scope_ref_id" label="Código EDT / ID Backlog (opcional)" />
            </div>
            <x-field name="description" label="Descripción y criterios de entrega" />
            <button type="submit" class="btn-primary">Agregar entregable del producto</button>
        </form>
    @endif

    <div class="space-y-4">
        @forelse ($clientDeliverables as $cd)
            <article class="rounded border border-slate-200 bg-white p-4">
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="font-semibold text-slate-900">{{ $cd->name }}</h3>
                        @if ($cd->description)
                            <p class="text-sm text-slate-600">{{ $cd->description }}</p>
                        @endif
                    </div>
                    <span class="badge {{ $cd->status === 'aceptado' ? 'bg-emerald-100 text-emerald-900' : ($cd->status === 'en_revision_cliente' ? 'bg-blue-100 text-blue-900' : 'bg-slate-200 text-slate-800') }}">
                        {{ $cd->statusLabel() }}
                    </span>
                </div>

                @if ($cd->last_rejection_reason)
                    <div role="note" class="mb-3 rounded border border-amber-300 bg-amber-50 p-2 text-xs text-amber-950">
                        <strong>Último motivo de rechazo ({{ $cd->reviewed_by }} · {{ $cd->reviewed_at }}):</strong> {{ $cd->last_rejection_reason }}
                    </div>
                @endif

                @if ($cd->status === 'aceptado')
                    <p class="text-xs text-emerald-900">
                        Aceptado por <strong>{{ $cd->reviewed_by }}</strong> el {{ $cd->reviewed_at }}
                        @if ($cd->review_comment)
                            · «{{ $cd->review_comment }}»
                        @endif
                    </p>
                @endif

                @if ($canManage && $cd->status === 'en_trabajo')
                    <form method="POST" action="{{ route('projects.execution.client-deliverables.present', [$project, $cd]) }}" class="mt-2">
                        @csrf
                        <button type="submit" class="btn-primary text-xs">Presentar al cliente</button>
                    </form>
                @endif

                @if ($canManage && $cd->status === 'en_revision_cliente')
                    <div class="mt-3 grid grid-cols-1 gap-4 border-t border-slate-100 pt-3 md:grid-cols-2">
                        <form method="POST" action="{{ route('projects.execution.client-deliverables.accept', [$project, $cd]) }}" class="space-y-2 rounded border border-emerald-200 bg-emerald-50/40 p-3">
                            @csrf
                            <h4 class="text-xs font-semibold text-emerald-900">Registrar aceptación del cliente</h4>
                            <label for="cd-accept-by-{{ $cd->getKey() }}" class="sr-only">Nombre del representante del cliente</label>
                            <input type="text" id="cd-accept-by-{{ $cd->getKey() }}" name="reviewed_by" placeholder="Nombre del representante del cliente" required class="form-input py-1 text-xs">
                            <label for="cd-accept-at-{{ $cd->getKey() }}" class="sr-only">Fecha de aceptación</label>
                            <input type="date" id="cd-accept-at-{{ $cd->getKey() }}" name="reviewed_at" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required class="form-input py-1 text-xs">
                            <label for="cd-accept-comment-{{ $cd->getKey() }}" class="sr-only">Comentario de aceptación (opcional)</label>
                            <input type="text" id="cd-accept-comment-{{ $cd->getKey() }}" name="review_comment" placeholder="Comentario de aceptación (opcional)" class="form-input py-1 text-xs">
                            <button type="submit" class="btn-primary w-full py-1 text-xs">Registrar aceptación</button>
                        </form>

                        <form method="POST" action="{{ route('projects.execution.client-deliverables.reject', [$project, $cd]) }}" class="space-y-2 rounded border border-red-200 bg-red-50/40 p-3">
                            @csrf
                            <h4 class="text-xs font-semibold text-red-900">Registrar rechazo con motivo obligatorio</h4>
                            <label for="cd-reject-by-{{ $cd->getKey() }}" class="sr-only">Quién rechaza (opcional)</label>
                            <input type="text" id="cd-reject-by-{{ $cd->getKey() }}" name="reviewed_by" placeholder="Quién rechaza (opcional)" class="form-input py-1 text-xs">
                            <label for="cd-reject-reason-{{ $cd->getKey() }}" class="sr-only">Motivo obligatorio del rechazo</label>
                            <input type="text" id="cd-reject-reason-{{ $cd->getKey() }}" name="rejection_reason" placeholder="Motivo obligatorio del rechazo" required class="form-input py-1 text-xs">
                            <button type="submit" class="btn-secondary w-full py-1 text-xs">Registrar rechazo</button>
                        </form>
                    </div>
                @endif
            </article>
        @empty
            <p class="text-sm text-slate-500">Aún no se han definido entregables del producto.</p>
        @endforelse
    </div>
</section>

<script>
// Arrastrar y soltar es un atajo con ratón; el selector de estado de cada tarjeta es la alternativa accesible por teclado.
document.addEventListener('dragstart', (event) => {
    const card = event.target instanceof Element ? event.target.closest('[data-kanban-task]') : null;
    if (card && card.getAttribute('draggable') === 'true') {
        event.dataTransfer.setData('text/plain', card.dataset.kanbanTask);
    }
});
document.querySelectorAll('[data-kanban-column]').forEach((column) => {
    column.addEventListener('dragover', (event) => event.preventDefault());
    column.addEventListener('drop', (event) => {
        event.preventDefault();
        const form = document.getElementById('task-form-' + event.dataTransfer.getData('text/plain'));
        const select = form ? form.querySelector('select[name="status"]') : null;
        if (select) {
            select.value = column.dataset.kanbanColumn;
            form.submit();
        }
    });
});
</script>