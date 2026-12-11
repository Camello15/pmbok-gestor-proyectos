@php
    $projectId = (string) $project->getKey();
    $plan = \App\Models\ProjectPlan::where('project_id', $projectId)->first();
    $wbsItems = \App\Models\WbsItem::where('project_id', $projectId)->get()->sortBy('code', SORT_NATURAL)->values();
    $backlogItems = \App\Models\BacklogItem::where('project_id', $projectId)->orderBy('order')->get();
    $activities = \App\Models\Activity::where('project_id', $projectId)->orderBy('start_date')->get();
    $canManage = auth()->user()?->can('manage', $project) ?? false;
    $hasScopeItems = $wbsItems->isNotEmpty() || $backlogItems->isNotEmpty();

    $wbsMap = $wbsItems->keyBy(fn ($i) => (string) $i->getKey());
    $backlogMap = $backlogItems->keyBy(fn ($i) => (string) $i->getKey());
    $activityMap = $activities->keyBy(fn ($a) => (string) $a->getKey());

    $minStart = $activities->min('start_date');
    $maxEnd = $activities->max('end_date');
    $spanStart = $minStart ? \Illuminate\Support\Carbon::parse($minStart) : null;
    $spanEnd = $maxEnd ? \Illuminate\Support\Carbon::parse($maxEnd) : null;
    $totalDays = ($spanStart && $spanEnd) ? max(1, (int) $spanStart->diffInDays($spanEnd) + 1) : 1;
@endphp

<section class="card mb-6" aria-labelledby="enfoque-titulo">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="enfoque-titulo" class="text-lg font-semibold">1. Enfoque de desarrollo</h2>
            <p class="text-sm text-slate-600">Dominio PMBOK: Enfoque de desarrollo y ciclo de vida</p>
        </div>
        @if ($plan)
            <span class="badge bg-green-100 text-green-900">Enfoque: {{ $plan->approachLabel() }}</span>
        @else
            <span class="badge bg-slate-100 text-slate-800">Sin definir</span>
        @endif
    </div>

    @error('approach')
        <div role="alert" class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-900">{{ $message }}</div>
    @enderror

    <form method="POST" action="{{ route('projects.planning.approach.store', $project) }}" class="space-y-4"
          @if($hasScopeItems) data-confirm="Ya existen elementos en la EDT o el backlog. ¿Confirmas el cambio de enfoque de desarrollo?" @endif>
        @csrf
        <div>
            <label for="f-approach" class="form-label">Enfoque elegido <span aria-hidden="true" class="text-red-700">*</span></label>
            <select id="f-approach" name="approach" class="form-input" required @disabled(! $canManage)>
                <option value="predictivo" @selected(old('approach', $plan?->approach) === 'predictivo')>Predictivo (EDT / WBS jerárquica)</option>
                <option value="agil" @selected(old('approach', $plan?->approach) === 'agil')>Ágil (Backlog priorizado en puntos)</option>
                <option value="hibrido" @selected(old('approach', $plan?->approach) === 'hibrido')>Híbrido (EDT + Backlog)</option>
            </select>
        </div>

        <x-field name="justification" label="Justificación del enfoque" type="textarea" :value="$plan?->justification" required :disabled="! $canManage" />

        @if ($canManage)
            <button type="submit" class="btn-primary">Guardar enfoque</button>
        @endif
    </form>
</section>

<section class="card mb-6" aria-labelledby="alcance-titulo">
    <div class="mb-4">
        <h2 id="alcance-titulo" class="text-lg font-semibold">2. Descomposición del alcance (EDT / WBS o Backlog)</h2>
        <p class="text-sm text-slate-600">Dominio PMBOK: Planificación · Al menos un paquete de trabajo o historia completa «edt_backlog»</p>
    </div>

    @error('wbs')
        <div role="alert" class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-900">{{ $message }}</div>
    @enderror
    @error('backlog')
        <div role="alert" class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-900">{{ $message }}</div>
    @enderror

    @if ($plan === null || $plan->usesWbs())
        <div class="mb-6">
            <h3 class="mb-3 font-semibold">Estructura de Desglose del Trabajo (EDT / WBS)</h3>
            @if ($canManage)
                <form method="POST" action="{{ route('projects.planning.wbs.store', $project) }}" class="mb-4 space-y-3 rounded border border-slate-200 bg-slate-50/60 p-4">
                    @csrf
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <x-field name="code" label="Código jerárquico (ej. 1, 1.1, 1.1.1)" placeholder="1.1" required />
                        <x-field name="name" label="Nombre del paquete de trabajo" required />
                        <x-field name="deliverable_description" label="Entregable asociado" required />
                    </div>
                    <x-field name="description" label="Descripción del alcance (opcional)" />
                    <button type="submit" class="btn-primary">Agregar paquete EDT</button>
                </form>
            @endif

            @if ($wbsItems->isEmpty())
                <p class="text-slate-700">Aún no hay paquetes registrados en la EDT.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead>
                            <tr>
                                <th scope="col">Código</th>
                                <th scope="col">Paquete de trabajo</th>
                                <th scope="col">Entregable asociado</th>
                                <th scope="col">Descripción</th>
                                @if ($canManage)<th scope="col">Acciones</th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($wbsItems as $wbs)
                                <tr>
                                    <td class="font-mono font-semibold" style="padding-left: {{ 0.75 + $wbs->depth() * 1.25 }}rem">{{ $wbs->code }}</td>
                                    <td class="font-medium">{{ $wbs->name }}</td>
                                    <td>{{ $wbs->deliverable_description }}</td>
                                    <td>{{ $wbs->description ?? '—' }}</td>
                                    @if ($canManage)
                                        <td>
                                            <form method="POST" action="{{ route('projects.planning.wbs.destroy', [$project, $wbs]) }}"
                                                  data-confirm="¿Eliminar el paquete EDT {{ $wbs->code }}?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-danger">Eliminar</button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    @if ($plan === null || $plan->usesBacklog())
        <div>
            <h3 class="mb-3 font-semibold">Backlog de historias priorizadas</h3>
            @if ($canManage)
                <form method="POST" action="{{ route('projects.planning.backlog.store', $project) }}" class="mb-4 space-y-3 rounded border border-slate-200 bg-slate-50/60 p-4">
                    @csrf
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                        <x-field name="code" label="Código (ej. HU-01)" placeholder="HU-01" required />
                        <x-field name="title" label="Historia de usuario" required />
                        <div>
                            <label for="f-priority" class="form-label">Prioridad <span aria-hidden="true" class="text-red-700">*</span></label>
                            <select id="f-priority" name="priority" class="form-input" required>
                                <option value="alta">Alta</option>
                                <option value="media" selected>Media</option>
                                <option value="baja">Baja</option>
                            </select>
                        </div>
                        <x-field name="story_points" label="Estimación (puntos)" type="number" min="1" max="100" value="5" required />
                    </div>
                    <x-field name="description" label="Criterios o detalle (opcional)" />
                    <button type="submit" class="btn-primary">Agregar historia al backlog</button>
                </form>
            @endif

            @if ($backlogItems->isEmpty())
                <p class="text-slate-700">Aún no hay historias registradas en el backlog.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead>
                            <tr>
                                <th scope="col">Orden</th>
                                <th scope="col">Código</th>
                                <th scope="col">Historia</th>
                                <th scope="col">Prioridad</th>
                                <th scope="col">Puntos</th>
                                @if ($canManage)<th scope="col">Acciones</th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($backlogItems as $item)
                                <tr>
                                    <td>#{{ $item->order }}</td>
                                    <td class="font-mono font-semibold">{{ $item->code }}</td>
                                    <td class="font-medium">{{ $item->title }}</td>
                                    <td>{{ $item->priorityLabel() }}</td>
                                    <td>{{ $item->story_points }} pts</td>
                                    @if ($canManage)
                                        <td>
                                            <form method="POST" action="{{ route('projects.planning.backlog.destroy', [$project, $item]) }}"
                                                  data-confirm="¿Eliminar la historia {{ $item->code }}?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-danger">Eliminar</button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif
</section>

<section class="card mb-6" aria-labelledby="cronograma-titulo">
    <div class="mb-4">
        <h2 id="cronograma-titulo" class="text-lg font-semibold">3. Cronograma, hitos y diagrama de Gantt</h2>
        <p class="text-sm text-slate-600">Dominio PMBOK: Planificación · Dependencias Fin-Inicio con validación acíclica</p>
    </div>

    @error('activity')
        <div role="alert" class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-900">{{ $message }}</div>
    @enderror

    @if ($canManage)
        <form method="POST" action="{{ route('projects.planning.activities.store', $project) }}" class="mb-6 space-y-4 rounded border border-slate-200 bg-slate-50/60 p-4">
            @csrf
            <h3 class="font-semibold">Registrar actividad o hito</h3>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <x-field name="name" label="Nombre de actividad o hito" required />
                <x-field name="responsible" label="Responsable" required />
                <div>
                    <label for="f-scope-ref" class="form-label">Paquete EDT o Historia vinculada</label>
                    <select id="f-scope-ref" name="scope_ref" class="form-input">
                        <option value="">— Sin vincular —</option>
                        @foreach ($wbsItems as $wbs)
                            <option value="wbs:{{ $wbs->getKey() }}">EDT {{ $wbs->code }} · {{ $wbs->name }}</option>
                        @endforeach
                        @foreach ($backlogItems as $item)
                            <option value="backlog:{{ $item->getKey() }}">{{ $item->code }} · {{ $item->title }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <x-field name="start_date" label="Fecha de inicio" type="date" :value="$project->start_date" required />
                <x-field name="end_date" label="Fecha de fin" type="date" :value="$project->start_date" required />
                <div class="flex items-center pt-6">
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-800">
                        <input type="checkbox" name="is_milestone" value="1" class="rounded border-slate-300">
                        Marcar como hito (duración cero)
                    </label>
                </div>
            </div>

            @if ($activities->isNotEmpty())
                <div>
                    <label for="f-predecessors" class="form-label">Actividades predecesoras (Fin-Inicio, opcional)</label>
                    <select id="f-predecessors" name="predecessor_ids[]" multiple class="form-input" size="3">
                        @foreach ($activities as $cand)
                            <option value="{{ $cand->getKey() }}">{{ $cand->name }} ({{ $cand->start_date }} → {{ $cand->end_date }})</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <button type="submit" class="btn-primary">Agregar al cronograma</button>
        </form>
    @endif

    @if ($activities->isEmpty())
        <p class="text-slate-700">Aún no hay actividades registradas en el cronograma.</p>
    @else
        <div class="mb-6">
            <h3 class="mb-2 font-semibold">Diagrama de Gantt</h3>
            <p class="mb-3 text-xs text-slate-600">Horizonte: {{ $spanStart?->format('d/m/Y') }} al {{ $spanEnd?->format('d/m/Y') }} ({{ $totalDays }} días)</p>
            <div class="overflow-x-auto rounded border border-slate-200">
                <table class="table-base min-w-[720px]">
                    <thead>
                        <tr>
                            <th scope="col" class="w-56">Actividad / Hito</th>
                            <th scope="col" class="w-40">Fechas</th>
                            <th scope="col">Línea de tiempo ({{ $spanStart?->format('d/m') }} → {{ $spanEnd?->format('d/m') }})</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($activities as $act)
                            @php
                                $aStart = \Illuminate\Support\Carbon::parse($act->start_date);
                                $aEnd = \Illuminate\Support\Carbon::parse($act->end_date);
                                $offsetDays = $spanStart ? max(0, (int) $spanStart->diffInDays($aStart)) : 0;
                                $durationDays = max(1, (int) $aStart->diffInDays($aEnd) + 1);
                                $leftPct = round(($offsetDays / $totalDays) * 100, 2);
                                $widthPct = $act->is_milestone ? 3 : max(3, round(($durationDays / $totalDays) * 100, 2));
                            @endphp
                            <tr>
                                <td>
                                    <div class="font-medium">{{ $act->is_milestone ? '◆ ' : '' }}{{ $act->name }}</div>
                                    <div class="text-xs text-slate-600">Resp.: {{ $act->responsible }}</div>
                                </td>
                                <td class="text-xs text-slate-700">
                                    {{ $aStart->format('d/m/Y') }}<br>→ {{ $aEnd->format('d/m/Y') }}
                                </td>
                                <td>
                                    <div class="relative h-6 w-full rounded bg-slate-100" role="img"
                                         aria-label="{{ $act->name }}: del {{ $aStart->format('d/m/Y') }} al {{ $aEnd->format('d/m/Y') }}">
                                        <div class="absolute top-1 h-4 rounded {{ $act->is_milestone ? 'bg-amber-600' : 'bg-blue-600' }}"
                                             style="left: {{ min(97, $leftPct) }}%; width: {{ min(100 - min(97, $leftPct), $widthPct) }}%;"></div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th scope="col">Actividad</th>
                        <th scope="col">Alcance vinculado</th>
                        <th scope="col">Responsable</th>
                        <th scope="col">Inicio / Fin</th>
                        <th scope="col">Predecesoras (FI)</th>
                        @if ($canManage)<th scope="col">Acciones</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($activities as $act)
                        @php
                            $scopeLabel = '—';
                            if ($act->scope_ref_type === 'wbs' && $act->scope_ref_id && $wbsMap->has($act->scope_ref_id)) {
                                $w = $wbsMap->get($act->scope_ref_id);
                                $scopeLabel = "EDT {$w->code}";
                            } elseif ($act->scope_ref_type === 'backlog' && $act->scope_ref_id && $backlogMap->has($act->scope_ref_id)) {
                                $b = $backlogMap->get($act->scope_ref_id);
                                $scopeLabel = $b->code;
                            }
                            $predNames = collect($act->predecessor_ids ?? [])
                                ->map(fn ($id) => $activityMap->get($id)?->name)
                                ->filter()
                                ->implode(', ');
                        @endphp
                        <tr>
                            <td class="font-medium">{{ $act->name }} @if($act->is_milestone)<span class="badge bg-amber-100 text-amber-900">Hito</span>@endif</td>
                            <td>{{ $scopeLabel }}</td>
                            <td>{{ $act->responsible }}</td>
                            <td>{{ $act->start_date }} → {{ $act->end_date }}</td>
                            <td>{{ $predNames !== '' ? $predNames : '—' }}</td>
                            @if ($canManage)
                                <td class="space-y-2">
                                    <details>
                                        <summary class="cursor-pointer text-sm font-medium text-blue-700">Editar</summary>
                                        <form method="POST" action="{{ route('projects.planning.activities.update', [$project, $act]) }}" class="mt-2 space-y-2 rounded border border-slate-200 bg-white p-3">
                                            @csrf
                                            @method('PATCH')
                                            <x-field name="name" label="Nombre" :value="$act->name" required />
                                            <x-field name="responsible" label="Responsable" :value="$act->responsible" required />
                                            <x-field name="start_date" label="Inicio" type="date" :value="$act->start_date" required />
                                            <x-field name="end_date" label="Fin" type="date" :value="$act->end_date" required />
                                            <div class="inline-flex items-center gap-2 text-xs">
                                                <input type="checkbox" id="act-milestone-{{ $act->getKey() }}" name="is_milestone" value="1" @checked($act->is_milestone)>
                                                <label for="act-milestone-{{ $act->getKey() }}">Hito</label>
                                            </div>
                                            <div>
                                                <label for="act-pred-{{ $act->getKey() }}" class="form-label">Predecesoras</label>
                                                <select id="act-pred-{{ $act->getKey() }}" name="predecessor_ids[]" multiple class="form-input" size="3">
                                                    @foreach ($activities as $cand)
                                                        @if ((string) $cand->getKey() !== (string) $act->getKey())
                                                            <option value="{{ $cand->getKey() }}" @selected(in_array((string) $cand->getKey(), $act->predecessor_ids ?? [], true))>
                                                                {{ $cand->name }}
                                                            </option>
                                                        @endif
                                                    @endforeach
                                                </select>
                                            </div>
                                            <button type="submit" class="btn-primary">Guardar</button>
                                        </form>
                                    </details>
                                    <form method="POST" action="{{ route('projects.planning.activities.destroy', [$project, $act]) }}"
                                          data-confirm="¿Eliminar la actividad «{{ $act->name }}»?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger">Eliminar</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@php
    $budgetItems = \App\Models\BudgetItem::where('project_id', $projectId)->orderBy('month')->get();
    $budgetSummary = app(\App\Services\PlanningService::class)->budgetSummary($project);
    $baselines = \App\Models\Baseline::where('project_id', $projectId)->orderByDesc('version')->get();
    $isLocked = $baselines->isNotEmpty();
    $canEditBaselineScope = $canManage && ! $isLocked;
@endphp

<section class="card mb-6" aria-labelledby="presupuesto-titulo">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="presupuesto-titulo" class="text-lg font-semibold">4. Presupuesto por partidas y curva planificada (PV)</h2>
            <p class="text-sm text-slate-600">Dominio PMBOK: Planificación · Presupuesto Hasta la Conclusión (BAC): <strong>USD {{ number_format($budgetSummary['bac'], 2) }}</strong></p>
        </div>
        @if ($isLocked)
            <span class="badge bg-amber-100 text-amber-900">Congelado por Línea Base v{{ $baselines->first()->version }}</span>
        @endif
    </div>

    @error('budget')
        <div role="alert" class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-900">{{ $message }}</div>
    @enderror

    @if ($canEditBaselineScope)
        <form method="POST" action="{{ route('projects.planning.budget.store', $project) }}" class="mb-6 space-y-4 rounded border border-slate-200 bg-slate-50/60 p-4">
            @csrf
            <h3 class="font-semibold">Registrar partida presupuestaria</h3>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label for="f-budget-cat" class="form-label">Categoría <span aria-hidden="true" class="text-red-700">*</span></label>
                    <select id="f-budget-cat" name="category" class="form-input" required>
                        @foreach (\App\Models\BudgetItem::CATEGORIES as $catKey => $catLabel)
                            <option value="{{ $catKey }}">{{ $catLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <x-field name="month" label="Mes planificado (AAAA-MM)" type="month" required />
                <x-field name="amount" label="Monto (USD)" type="number" step="0.01" min="0" required />
            </div>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <x-field name="description" label="Descripción de la partida" required />
                <div>
                    <label for="f-budget-act" class="form-label">Actividad vinculada (opcional)</label>
                    <select id="f-budget-act" name="activity_id" class="form-input">
                        <option value="">— Sin vincular —</option>
                        @foreach ($activities as $act)
                            <option value="{{ $act->getKey() }}">{{ $act->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-budget-wbs" class="form-label">Paquete EDT vinculado (opcional)</label>
                    <select id="f-budget-wbs" name="wbs_item_id" class="form-input">
                        <option value="">— Sin vincular —</option>
                        @foreach ($wbsItems as $wbs)
                            <option value="{{ $wbs->getKey() }}">EDT {{ $wbs->code }} · {{ $wbs->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <button type="submit" class="btn-primary">Agregar partida</button>
        </form>
    @endif

    @if ($budgetSummary['by_month'] !== [])
        <div class="mb-4 rounded border border-slate-200 bg-slate-50 p-3">
            <h3 class="mb-2 text-sm font-semibold">Curva de costo planificado por mes (PV mensual)</h3>
            <div class="flex flex-wrap gap-3 text-sm">
                @foreach ($budgetSummary['by_month'] as $m => $val)
                    <span class="rounded bg-white px-3 py-1 shadow-xs"><strong>{{ $m }}:</strong> USD {{ number_format($val, 2) }}</span>
                @endforeach
            </div>
        </div>
    @endif

    @if ($budgetItems->isEmpty())
        <p class="text-slate-700">Aún no hay partidas presupuestarias registradas.</p>
    @else
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th scope="col">Mes</th>
                        <th scope="col">Categoría</th>
                        <th scope="col">Descripción</th>
                        <th scope="col">Actividad</th>
                        <th scope="col">Monto (USD)</th>
                        @if ($canEditBaselineScope)<th scope="col">Acciones</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($budgetItems as $bItem)
                        <tr>
                            <td class="font-mono">{{ $bItem->month }}</td>
                            <td>{{ $bItem->categoryLabel() }}</td>
                            <td>{{ $bItem->description }}</td>
                            <td>{{ $bItem->activity_id ? ($activityMap->get($bItem->activity_id)?->name ?? '—') : '—' }}</td>
                            <td class="font-semibold">{{ number_format($bItem->amount, 2) }}</td>
                            @if ($canEditBaselineScope)
                                <td>
                                    <form method="POST" action="{{ route('projects.planning.budget.destroy', [$project, $bItem]) }}"
                                          data-confirm="¿Eliminar esta partida presupuestaria?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger">Eliminar</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section class="card mb-6" aria-labelledby="lineas-base-titulo">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="lineas-base-titulo" class="text-lg font-semibold">5. Aprobación y congelamiento de líneas base</h2>
            <p class="text-sm text-slate-600">Alcance, cronograma y costo versionados e inmutables (contrato con EVM)</p>
        </div>
        @if ($isLocked)
            <span class="badge bg-green-100 text-green-900">Vigente: Versión {{ $baselines->first()->version }}</span>
        @else
            <span class="badge bg-slate-100 text-slate-800">Sin aprobar</span>
        @endif
    </div>

    @error('baseline')
        <div role="alert" class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-900">{{ $message }}</div>
    @enderror

    @if ($canManage && ! $isLocked)
        <form method="POST" action="{{ route('projects.planning.baselines.approve', $project) }}" class="mb-6 space-y-3 rounded border border-blue-200 bg-blue-50/40 p-4"
              data-confirm="Al aprobar la línea base v1, la EDT/backlog, actividades y presupuesto quedarán bloqueados contra edición directa. ¿Continuar?">
            @csrf
            <x-field name="reason" label="Motivo o acta de aprobación de líneas base" value="Línea base inicial aprobada" required />
            <button type="submit" class="btn-primary">Aprobar y congelar líneas base (v1)</button>
        </form>
    @elseif ($isLocked)
        <div class="mb-4 rounded border border-amber-300 bg-amber-50 p-3 text-sm text-amber-950">
            Las líneas base están congeladas. Para modificar alcance, cronograma o presupuesto utiliza una <strong>solicitud de cambio</strong> en Seguimiento y Control.
        </div>
    @endif

    @if ($baselines->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th scope="col">Versión</th>
                        <th scope="col">Fecha aprobación</th>
                        <th scope="col">Aprobada por</th>
                        <th scope="col">BAC (USD)</th>
                        <th scope="col">Motivo</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($baselines as $bl)
                        <tr>
                            <td class="font-semibold">v{{ $bl->version }}</td>
                            <td>{{ $bl->approved_at }}</td>
                            <td>{{ $bl->approved_by }}</td>
                            <td class="font-semibold">{{ number_format($bl->bac, 2) }}</td>
                            <td>{{ $bl->reason }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@php
    $teamMembers = \App\Models\TeamMember::where('project_id', $projectId)->get();
    $raciRows = \App\Models\RaciAssignment::where('project_id', $projectId)->get();
    $risks = \App\Models\Risk::where('project_id', $projectId)->get()->sortByDesc('severity')->values();
    $stakeholders = \App\Models\Stakeholder::where('project_id', $projectId)->orderBy('name')->get();
    $stakeholderMap = $stakeholders->keyBy(fn ($s) => (string) $s->getKey());
    $communications = \App\Models\CommunicationItem::where('project_id', $projectId)->get();
    $qualityCriteria = \App\Models\QualityCriterion::where('project_id', $projectId)->get();
    $levelBadge = ['baja' => 'bg-green-100 text-green-900', 'media' => 'bg-amber-100 text-amber-950', 'alta' => 'bg-red-100 text-red-900'];
@endphp

<p class="mb-4 rounded border border-slate-200 bg-slate-50 p-3 text-sm text-slate-800">
    Las secciones 6 a 9 no forman parte de las líneas base: puedes seguir editándolas después de aprobarlas.
</p>

<section class="card mb-6" aria-labelledby="raci-titulo">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="raci-titulo" class="text-lg font-semibold">6. Equipo y matriz RACI</h2>
            <p class="text-sm text-slate-600">Dominio PMBOK: Equipo · R = responsable, A = aprobador (uno por fila), C = consultado, I = informado</p>
        </div>
        <span class="badge {{ $raciRows->isNotEmpty() ? 'bg-green-100 text-green-900' : 'bg-slate-100 text-slate-800' }}">{{ $raciRows->count() }} fila(s)</span>
    </div>

    @error('raci')
        <div role="alert" class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-900">{{ $message }}</div>
    @enderror

    <h3 class="mb-2 font-semibold">Miembros del equipo</h3>
    @if ($teamMembers->isEmpty())
        <p class="mb-4 text-slate-700">Aún no hay miembros. No son usuarios del sistema: solo nombre, rol y tarifa por hora (se usa para el costo real en Ejecución).</p>
    @else
        <ul class="mb-4 flex flex-wrap gap-2 text-sm">
            @foreach ($teamMembers as $member)
                <li class="rounded bg-slate-100 px-3 py-1">{{ $member->name }} · {{ $member->role }} · USD {{ number_format($member->hourly_rate, 2) }}/h</li>
            @endforeach
        </ul>
    @endif

    @if ($canManage)
        <form method="POST" action="{{ route('projects.execution.team-members.store', $project) }}" class="mb-6 grid grid-cols-1 items-end gap-4 rounded border border-slate-200 bg-slate-50/60 p-4 md:grid-cols-4">
            @csrf
            <div>
                <label for="f-team-name" class="form-label">Nombre <span aria-hidden="true" class="text-red-700">*</span></label>
                <input id="f-team-name" name="name" class="form-input" required maxlength="150">
            </div>
            <div>
                <label for="f-team-role" class="form-label">Rol <span aria-hidden="true" class="text-red-700">*</span></label>
                <input id="f-team-role" name="role" class="form-input" required maxlength="120">
            </div>
            <div>
                <label for="f-team-rate" class="form-label">Tarifa por hora (USD) <span aria-hidden="true" class="text-red-700">*</span></label>
                <input id="f-team-rate" name="hourly_rate" type="number" step="0.01" min="0.01" class="form-input" required>
            </div>
            <button type="submit" class="btn-primary">Agregar miembro</button>
        </form>
    @endif

    @if ($canManage && $teamMembers->isNotEmpty())
        <form method="POST" action="{{ route('projects.planning.raci.store', $project) }}" class="mb-6 space-y-4 rounded border border-slate-200 bg-slate-50/60 p-4">
            @csrf
            <h3 class="font-semibold">Agregar fila a la matriz RACI</h3>
            <div>
                <label for="f-raci-item" class="form-label">Entregable o actividad <span aria-hidden="true" class="text-red-700">*</span></label>
                <input id="f-raci-item" name="item_label" class="form-input" required maxlength="200" list="raci-sugerencias" value="{{ old('item_label') }}">
                <datalist id="raci-sugerencias">
                    @foreach ($activities as $act)<option value="{{ $act->name }}"></option>@endforeach
                    @foreach ($wbsItems as $wbs)<option value="EDT {{ $wbs->code }} · {{ $wbs->name }}"></option>@endforeach
                </datalist>
            </div>
            <fieldset class="grid grid-cols-1 gap-3 md:grid-cols-4">
                <legend class="form-label">Letra de cada miembro</legend>
                @foreach ($teamMembers as $member)
                    <div>
                        <label for="f-raci-{{ $member->getKey() }}" class="text-sm">{{ $member->name }}</label>
                        <select id="f-raci-{{ $member->getKey() }}" name="assignments[{{ $member->getKey() }}]" class="form-input">
                            <option value="">—</option>
                            @foreach (\App\Models\RaciAssignment::ROLES as $letter => $roleLabel)
                                <option value="{{ $letter }}" @selected(old('assignments.'.$member->getKey()) === $letter)>{{ $letter }} · {{ $roleLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
            </fieldset>
            <button type="submit" class="btn-primary">Agregar fila</button>
        </form>
    @endif

    @if ($raciRows->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="table-base">
                <caption class="sr-only">Matriz RACI</caption>
                <thead>
                    <tr>
                        <th scope="col">Entregable o actividad</th>
                        @foreach ($teamMembers as $member)<th scope="col">{{ $member->name }}</th>@endforeach
                        @if ($canManage)<th scope="col">Acciones</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($raciRows as $row)
                        <tr>
                            <th scope="row" class="text-left font-normal">{{ $row->item_label }}</th>
                            @foreach ($teamMembers as $member)
                                <td class="text-center font-mono font-semibold">{{ $row->assignments[(string) $member->getKey()] ?? '—' }}</td>
                            @endforeach
                            @if ($canManage)
                                <td>
                                    <form method="POST" action="{{ route('projects.planning.raci.destroy', [$project, $row]) }}" data-confirm="¿Eliminar esta fila de la matriz RACI?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger">Eliminar</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section class="card mb-6" aria-labelledby="riesgos-titulo">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="riesgos-titulo" class="text-lg font-semibold">7. Registro de riesgos</h2>
            <p class="text-sm text-slate-600">Dominio PMBOK: Incertidumbre · severidad = probabilidad × impacto (baja 1-6, media 8-12, alta 15-25)</p>
        </div>
        <span class="badge {{ $risks->isNotEmpty() ? 'bg-green-100 text-green-900' : 'bg-slate-100 text-slate-800' }}">{{ $risks->count() }} riesgo(s)</span>
    </div>

    @error('risk')
        <div role="alert" class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-900">{{ $message }}</div>
    @enderror

    @if ($canManage)
        <form method="POST" action="{{ route('projects.planning.risks.store', $project) }}" class="mb-6 space-y-4 rounded border border-slate-200 bg-slate-50/60 p-4">
            @csrf
            <h3 class="font-semibold">Registrar riesgo</h3>
            <div>
                <label for="f-risk-desc" class="form-label">Descripción del riesgo <span aria-hidden="true" class="text-red-700">*</span></label>
                <textarea id="f-risk-desc" name="description" rows="2" class="form-input" required maxlength="1000"></textarea>
            </div>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                <div>
                    <label for="f-risk-cat" class="form-label">Categoría <span aria-hidden="true" class="text-red-700">*</span></label>
                    <select id="f-risk-cat" name="category" class="form-input" required>
                        @foreach (\App\Models\Risk::CATEGORIES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="f-risk-prob" class="form-label">Probabilidad (1-5) <span aria-hidden="true" class="text-red-700">*</span></label>
                    <input id="f-risk-prob" name="probability" type="number" min="1" max="5" class="form-input" required>
                </div>
                <div>
                    <label for="f-risk-imp" class="form-label">Impacto (1-5) <span aria-hidden="true" class="text-red-700">*</span></label>
                    <input id="f-risk-imp" name="impact" type="number" min="1" max="5" class="form-input" required>
                </div>
                <div>
                    <label for="f-risk-strat" class="form-label">Estrategia de respuesta <span aria-hidden="true" class="text-red-700">*</span></label>
                    <select id="f-risk-strat" name="response_strategy" class="form-input" required>
                        @foreach (\App\Models\Risk::STRATEGIES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label for="f-risk-plan" class="form-label">Plan de respuesta</label>
                    <input id="f-risk-plan" name="response_plan" class="form-input" maxlength="1000">
                </div>
                <div>
                    <label for="f-risk-owner" class="form-label">Responsable <span aria-hidden="true" class="text-red-700">*</span></label>
                    <input id="f-risk-owner" name="owner" class="form-input" required maxlength="150">
                </div>
                <div>
                    <label for="f-risk-trigger" class="form-label">Disparador</label>
                    <input id="f-risk-trigger" name="trigger" class="form-input" maxlength="500">
                </div>
            </div>
            <button type="submit" class="btn-primary">Registrar riesgo</button>
        </form>
    @endif

    @if ($risks->isEmpty())
        <p class="text-slate-700">Aún no hay riesgos registrados.</p>
    @else
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th scope="col">Riesgo</th>
                        <th scope="col">Categoría</th>
                        <th scope="col">P × I</th>
                        <th scope="col">Severidad</th>
                        <th scope="col">Respuesta</th>
                        <th scope="col">Responsable</th>
                        @if ($canManage)<th scope="col">Acciones</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($risks as $risk)
                        <tr>
                            <td>{{ $risk->description }}@if ($risk->trigger)<br><span class="text-xs text-slate-600">Disparador: {{ $risk->trigger }}</span>@endif</td>
                            <td>{{ \App\Models\Risk::CATEGORIES[$risk->category] ?? $risk->category }}</td>
                            <td class="font-mono">{{ $risk->probability }} × {{ $risk->impact }}</td>
                            <td><span class="badge {{ $levelBadge[$risk->severity_level] ?? '' }}">{{ $risk->severity }} · {{ $risk->levelLabel() }}</span></td>
                            <td>{{ \App\Models\Risk::STRATEGIES[$risk->response_strategy] ?? $risk->response_strategy }}@if ($risk->response_plan)<br><span class="text-xs text-slate-600">{{ $risk->response_plan }}</span>@endif</td>
                            <td>{{ $risk->owner }}</td>
                            @if ($canManage)
                                <td class="space-y-2">
                                    <details>
                                        <summary class="cursor-pointer text-sm text-blue-800 underline">Reevaluar</summary>
                                        <form method="POST" action="{{ route('projects.planning.risks.update', [$project, $risk]) }}" class="mt-2 space-y-2">
                                            @csrf
                                            @method('PATCH')
                                            <label class="block text-xs">Probabilidad <input name="probability" type="number" min="1" max="5" value="{{ $risk->probability }}" class="form-input" required></label>
                                            <label class="block text-xs">Impacto <input name="impact" type="number" min="1" max="5" value="{{ $risk->impact }}" class="form-input" required></label>
                                            <label class="block text-xs">Estrategia
                                                <select name="response_strategy" class="form-input">
                                                    @foreach (\App\Models\Risk::STRATEGIES as $k => $v)<option value="{{ $k }}" @selected($risk->response_strategy === $k)>{{ $v }}</option>@endforeach
                                                </select>
                                            </label>
                                            <input type="hidden" name="owner" value="{{ $risk->owner }}">
                                            <input type="hidden" name="response_plan" value="{{ $risk->response_plan }}">
                                            <input type="hidden" name="trigger" value="{{ $risk->trigger }}">
                                            <button type="submit" class="btn-secondary">Guardar</button>
                                        </form>
                                    </details>
                                    <form method="POST" action="{{ route('projects.planning.risks.destroy', [$project, $risk]) }}" data-confirm="¿Eliminar este riesgo?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger">Eliminar</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section class="card mb-6" aria-labelledby="comunicaciones-titulo">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="comunicaciones-titulo" class="text-lg font-semibold">8. Plan de comunicaciones</h2>
            <p class="text-sm text-slate-600">Dominio PMBOK: Interesados · qué información recibe cada interesado del registro de Inicio</p>
        </div>
        <span class="badge {{ $communications->isNotEmpty() ? 'bg-green-100 text-green-900' : 'bg-slate-100 text-slate-800' }}">{{ $communications->count() }} línea(s)</span>
    </div>

    @error('communication')
        <div role="alert" class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-900">{{ $message }}</div>
    @enderror

    @if ($canManage && $stakeholders->isEmpty())
        <p class="mb-4 text-slate-700">No hay interesados registrados en la fase de Inicio.</p>
    @elseif ($canManage)
        <form method="POST" action="{{ route('projects.planning.communications.store', $project) }}" class="mb-6 space-y-4 rounded border border-slate-200 bg-slate-50/60 p-4">
            @csrf
            <h3 class="font-semibold">Agregar línea al plan</h3>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label for="f-com-stk" class="form-label">Interesado <span aria-hidden="true" class="text-red-700">*</span></label>
                    <select id="f-com-stk" name="stakeholder_id" class="form-input" required>
                        @foreach ($stakeholders as $stk)<option value="{{ $stk->getKey() }}">{{ $stk->name }} ({{ $stk->role_or_organization }})</option>@endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label for="f-com-info" class="form-label">Información que recibe <span aria-hidden="true" class="text-red-700">*</span></label>
                    <input id="f-com-info" name="information" class="form-input" required maxlength="500">
                </div>
            </div>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <label for="f-com-freq" class="form-label">Frecuencia <span aria-hidden="true" class="text-red-700">*</span></label>
                    <select id="f-com-freq" name="frequency" class="form-input" required>
                        @foreach (\App\Models\CommunicationItem::FREQUENCIES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="f-com-channel" class="form-label">Canal <span aria-hidden="true" class="text-red-700">*</span></label>
                    <input id="f-com-channel" name="channel" class="form-input" required maxlength="120" placeholder="Correo, reunión, tablero…">
                </div>
                <div>
                    <label for="f-com-resp" class="form-label">Responsable <span aria-hidden="true" class="text-red-700">*</span></label>
                    <input id="f-com-resp" name="responsible" class="form-input" required maxlength="150">
                </div>
            </div>
            <button type="submit" class="btn-primary">Agregar al plan</button>
        </form>
    @endif

    @if ($communications->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th scope="col">Interesado</th>
                        <th scope="col">Información</th>
                        <th scope="col">Frecuencia</th>
                        <th scope="col">Canal</th>
                        <th scope="col">Responsable</th>
                        @if ($canManage)<th scope="col">Acciones</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($communications as $com)
                        <tr>
                            <td>{{ $stakeholderMap->get($com->stakeholder_id)?->name ?? '—' }}</td>
                            <td>{{ $com->information }}</td>
                            <td>{{ \App\Models\CommunicationItem::FREQUENCIES[$com->frequency] ?? $com->frequency }}</td>
                            <td>{{ $com->channel }}</td>
                            <td>{{ $com->responsible }}</td>
                            @if ($canManage)
                                <td>
                                    <form method="POST" action="{{ route('projects.planning.communications.destroy', [$project, $com]) }}" data-confirm="¿Eliminar esta línea del plan?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger">Eliminar</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section class="card mb-6" aria-labelledby="calidad-titulo">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="calidad-titulo" class="text-lg font-semibold">9. Criterios de calidad y aceptación</h2>
            <p class="text-sm text-slate-600">Dominio PMBOK: Entrega · cómo se verificará cada entregable antes de presentarlo al cliente</p>
        </div>
        <span class="badge {{ $qualityCriteria->isNotEmpty() ? 'bg-green-100 text-green-900' : 'bg-slate-100 text-slate-800' }}">{{ $qualityCriteria->count() }} criterio(s)</span>
    </div>

    @error('quality')
        <div role="alert" class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-900">{{ $message }}</div>
    @enderror

    @if ($canManage)
        <form method="POST" action="{{ route('projects.planning.quality.store', $project) }}" class="mb-6 space-y-4 rounded border border-slate-200 bg-slate-50/60 p-4">
            @csrf
            <h3 class="font-semibold">Agregar criterio</h3>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="f-q-deliv" class="form-label">Entregable <span aria-hidden="true" class="text-red-700">*</span></label>
                    <input id="f-q-deliv" name="deliverable_name" class="form-input" required maxlength="200" list="raci-sugerencias">
                </div>
                <div>
                    <label for="f-q-method" class="form-label">Método de verificación</label>
                    <input id="f-q-method" name="verification_method" class="form-input" maxlength="500" placeholder="Pruebas automatizadas, revisión, demo…">
                </div>
                <div>
                    <label for="f-q-standard" class="form-label">Estándar de calidad <span aria-hidden="true" class="text-red-700">*</span></label>
                    <textarea id="f-q-standard" name="quality_standard" rows="2" class="form-input" required maxlength="1000"></textarea>
                </div>
                <div>
                    <label for="f-q-accept" class="form-label">Criterios de aceptación <span aria-hidden="true" class="text-red-700">*</span></label>
                    <textarea id="f-q-accept" name="acceptance_criteria" rows="2" class="form-input" required maxlength="1000"></textarea>
                </div>
            </div>
            <button type="submit" class="btn-primary">Agregar criterio</button>
        </form>
    @endif

    @if ($qualityCriteria->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th scope="col">Entregable</th>
                        <th scope="col">Estándar de calidad</th>
                        <th scope="col">Criterios de aceptación</th>
                        <th scope="col">Verificación</th>
                        @if ($canManage)<th scope="col">Acciones</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($qualityCriteria as $qc)
                        <tr>
                            <td class="font-semibold">{{ $qc->deliverable_name }}</td>
                            <td>{{ $qc->quality_standard }}</td>
                            <td>{{ $qc->acceptance_criteria }}</td>
                            <td>{{ $qc->verification_method ?? '—' }}</td>
                            @if ($canManage)
                                <td>
                                    <form method="POST" action="{{ route('projects.planning.quality.destroy', [$project, $qc]) }}" data-confirm="¿Eliminar este criterio?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger">Eliminar</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
