@extends('layouts.app')
@section('title', 'Solicitudes de cambio · '.$project->code)
@section('content')
    <div class="mb-6">
        <p class="text-sm text-slate-600">{{ $project->code }} · {{ $project->name }}</p>
        <h1 class="text-2xl font-bold">Solicitudes de cambio</h1>
    </div>

    {{-- Los mensajes de estado y errores se muestran una sola vez desde layouts.app. --}}

    @can('manage', $project)
        @if ($hasBaseline)
            <section class="card mb-6" aria-labelledby="new-change-heading">
                <h2 id="new-change-heading" class="mb-3 text-lg font-semibold">Registrar solicitud</h2>
                <form method="POST" action="{{ route('projects.changes.store', $project) }}" class="grid gap-4 md:grid-cols-2">
                    @csrf
                    <div class="md:col-span-2">
                        <label class="form-label" for="description">Descripción <span aria-hidden="true" class="text-red-700">*</span></label>
                        <textarea class="form-input" id="description" name="description" required>{{ old('description') }}</textarea>
                        @error('description')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <div class="md:col-span-2">
                        <label class="form-label" for="justification">Justificación <span aria-hidden="true" class="text-red-700">*</span></label>
                        <textarea class="form-input" id="justification" name="justification" required>{{ old('justification') }}</textarea>
                        @error('justification')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="type">Tipo <span aria-hidden="true" class="text-red-700">*</span></label>
                        <select class="form-input" id="type" name="type" required>
                            <option value="">Seleccione</option>
                            @foreach (\App\Models\ChangeRequest::TYPES as $value => $label)
                                <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('type')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="impact_days">Impacto estimado en días <span aria-hidden="true" class="text-red-700">*</span></label>
                        <input class="form-input" id="impact_days" name="impact_days" type="number" min="0" step="1" value="{{ old('impact_days') }}" required>
                        @error('impact_days')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="impact_cost">Impacto estimado en costo <span aria-hidden="true" class="text-red-700">*</span></label>
                        <input class="form-input" id="impact_cost" name="impact_cost" type="number" min="0" step="any" value="{{ old('impact_cost') }}" required>
                        @error('impact_cost')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="affected_deliverables">Entregables afectados (uno por línea) <span aria-hidden="true" class="text-red-700">*</span></label>
                        @php($baselineActivityNames = collect($baseline?->activities ?? [])->pluck('name')->filter()->unique()->values())
                        <textarea class="form-input" id="affected_deliverables" name="affected_deliverables_text" aria-describedby="affected_deliverables_hint" required>{{ old('affected_deliverables_text') }}</textarea>
                        <p id="affected_deliverables_hint" class="text-sm text-slate-600">Si el impacto en días es mayor que 0, escriba el nombre exacto de cada actividad de la línea base vigente que se desplaza{{ $baselineActivityNames->isNotEmpty() ? ': '.$baselineActivityNames->implode('; ') : '' }}.</p>
                        @error('affected_deliverables')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                        @error('affected_deliverables.*')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <fieldset class="md:col-span-2 rounded border border-slate-300 p-4">
                        <legend class="px-2 font-semibold">Operación de alcance (solo para cambios de alcance)</legend>
                        <p class="mb-3 text-sm text-slate-600">Agregue, retire o sustituya un elemento WBS/backlog. Para retirar o sustituir, selecciónelo por su id de la baseline vigente. Elementos con actividades o presupuesto asociados no se pueden retirar/sustituir.</p>
                        <div class="grid gap-3 md:grid-cols-2">
                            <div>
                                <label class="form-label" for="scope-operation">Operación</label>
                                <select class="form-input" id="scope-operation" name="scope_change[operation]">
                                    <option value="">No aplica</option>
                                    @foreach (['add' => 'Agregar', 'remove' => 'Retirar', 'replace' => 'Sustituir'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('scope_change.operation') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label" for="scope-kind">Tipo de entregable</label>
                                <select class="form-input" id="scope-kind" name="scope_change[kind]">
                                    <option value="">Seleccione</option>
                                    <option value="wbs" @selected(old('scope_change.kind') === 'wbs')>WBS</option>
                                    <option value="backlog" @selected(old('scope_change.kind') === 'backlog')>Backlog</option>
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <label class="form-label" for="scope-target">Entregable existente (retirar/sustituir)</label>
                                <select class="form-input" id="scope-target" name="scope_change[target_ref]">
                                    <option value="">No aplica para agregar</option>
                                    @foreach (($baseline?->wbs_snapshot ?? []) as $item)
                                        <option value="wbs:{{ $item['id'] ?? '' }}" @selected(old('scope_change.target_ref') === 'wbs:'.($item['id'] ?? ''))>WBS · {{ $item['code'] ?? '' }} · {{ $item['name'] ?? '' }}</option>
                                    @endforeach
                                    @foreach (($baseline?->backlog_snapshot ?? []) as $item)
                                        <option value="backlog:{{ $item['id'] ?? '' }}" @selected(old('scope_change.target_ref') === 'backlog:'.($item['id'] ?? ''))>Backlog · {{ $item['code'] ?? '' }} · {{ $item['title'] ?? '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label" for="scope-code">Código del nuevo entregable</label>
                                <input class="form-input" id="scope-code" name="scope_change[new_item][code]" value="{{ old('scope_change.new_item.code') }}">
                            </div>
                            <div>
                                <label class="form-label" for="scope-name">Nombre WBS / título backlog</label>
                                <input class="form-input" id="scope-name" name="scope_change[new_item][name]" value="{{ old('scope_change.new_item.name') }}">
                                <input class="form-input mt-2" name="scope_change[new_item][title]" aria-label="Título backlog" placeholder="Título backlog" value="{{ old('scope_change.new_item.title') }}">
                            </div>
                            <div class="md:col-span-2">
                                <label class="form-label" for="scope-description">Descripción</label>
                                <textarea class="form-input" id="scope-description" name="scope_change[new_item][description]">{{ old('scope_change.new_item.description') }}</textarea>
                            </div>
                            <div class="md:col-span-2">
                                <label class="form-label" for="scope-deliverable-description">Descripción del entregable WBS</label>
                                <textarea class="form-input" id="scope-deliverable-description" name="scope_change[new_item][deliverable_description]">{{ old('scope_change.new_item.deliverable_description') }}</textarea>
                            </div>
                            <div>
                                <label class="form-label" for="scope-priority">Prioridad backlog</label>
                                <select class="form-input" id="scope-priority" name="scope_change[new_item][priority]">
                                    <option value="">No aplica</option>
                                    @foreach (['alta', 'media', 'baja'] as $priority)
                                        <option value="{{ $priority }}" @selected(old('scope_change.new_item.priority') === $priority)>{{ ucfirst($priority) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label" for="scope-story-points">Story points backlog</label>
                                <input class="form-input" id="scope-story-points" name="scope_change[new_item][story_points]" type="number" min="1" value="{{ old('scope_change.new_item.story_points') }}">
                            </div>
                        </div>
                    </fieldset>
                    <div class="md:col-span-2">
                        <button class="btn-primary" type="submit">Enviar solicitud</button>
                    </div>
                </form>
            </section>
        @else
            <p class="card mb-6 text-slate-700">Se requiere una línea base aprobada para registrar solicitudes de cambio.</p>
        @endif
    @endcan

    <section class="card" aria-labelledby="change-list-heading">
        <h2 id="change-list-heading" class="mb-3 text-lg font-semibold">Solicitudes registradas</h2>
        @if ($requests->isEmpty())
            <p class="text-slate-700">No hay solicitudes de cambio registradas.</p>
        @else
            <div class="space-y-4">
                @foreach ($requests as $change)
                    <article class="rounded border border-slate-200 p-4" aria-labelledby="change-{{ $change->getKey() }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 id="change-{{ $change->getKey() }}" class="font-semibold">{{ $change->description }}</h3>
                            <span class="badge bg-slate-100 text-slate-800">{{ $change->statusLabel() }}</span>
                        </div>
                        <p class="mt-2">Tipo: {{ \App\Models\ChangeRequest::TYPES[$change->type] ?? $change->type }}</p>
                        <p>Justificación: {{ $change->justification }}</p>
                        <p>Impacto estimado: {{ $change->impact_days }} días; {{ number_format($change->impact_cost, 2, ',', '.') }} de costo.</p>
                        <p>Entregables afectados: {{ implode(', ', $change->affected_deliverables ?? []) ?: '—' }}</p>
                        @if ($change->scope_change)
                            <p>Operación de alcance: {{ ucfirst($change->scope_change['operation'] ?? '') }} · {{ strtoupper($change->scope_change['kind'] ?? '') }}</p>
                            @if ($change->scope_change['target_ref'] ?? null)<p>Objetivo: {{ $change->scope_change['target_ref'] }}</p>@endif
                            @if ($change->scope_change['new_item'] ?? null)<p>Nuevo entregable: {{ $change->scope_change['new_item']['code'] ?? '' }} · {{ $change->scope_change['new_item']['name'] ?? $change->scope_change['new_item']['title'] ?? '' }}</p>@endif
                        @endif
                        @if ($change->applied_baseline_version)<p>Línea base aplicada: v{{ $change->applied_baseline_version }}</p>@endif
                        @if ($change->decision_comment)<p>Comentario de aprobación: {{ $change->decision_comment }}</p>@endif
                        @if ($change->rejection_reason)<p>Motivo de rechazo: {{ $change->rejection_reason }}</p>@endif

                        @if (auth()->user()->isSuperadmin() && in_array($change->status, [\App\Models\ChangeRequest::STATUS_PENDING, \App\Models\ChangeRequest::STATUS_APPLYING], true))
                            <div class="mt-4 grid gap-4 md:grid-cols-2">
                                <form method="POST" action="{{ route('projects.changes.approve', [$project, $change]) }}" class="space-y-2">
                                    @csrf
                                    <label class="form-label" for="approve-comment-{{ $change->getKey() }}">Comentario de aprobación <span aria-hidden="true" class="text-red-700">*</span></label>
                                    <textarea class="form-input" id="approve-comment-{{ $change->getKey() }}" name="comment" required>{{ $change->decision_comment }}</textarea>
                                    <button class="btn-primary" type="submit">{{ $change->status === \App\Models\ChangeRequest::STATUS_APPLYING ? 'Reintentar recuperación' : 'Aprobar solicitud' }}</button>
                                </form>
                                @if ($change->status === \App\Models\ChangeRequest::STATUS_PENDING)
                                    <form method="POST" action="{{ route('projects.changes.reject', [$project, $change]) }}" class="space-y-2">
                                        @csrf
                                        <label class="form-label" for="reject-reason-{{ $change->getKey() }}">Motivo de rechazo <span aria-hidden="true" class="text-red-700">*</span></label>
                                        <textarea class="form-input" id="reject-reason-{{ $change->getKey() }}" name="reason" required></textarea>
                                        <button class="btn-danger" type="submit">Rechazar solicitud</button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <p class="mt-4"><a class="btn-secondary" href="{{ route('projects.show', $project) }}">Volver al proyecto</a></p>
@endsection
