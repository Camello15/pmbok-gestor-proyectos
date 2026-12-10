@extends('layouts.app')
@section('title', 'Riesgos · '.$project->code)
@section('content')
    <div class="mb-6">
        <p class="text-sm text-slate-600">{{ $project->code }} · {{ $project->name }}</p>
        <h1 class="text-2xl font-bold">Registro y seguimiento de riesgos</h1>
    </div>

    {{-- Los mensajes de estado y errores se muestran una sola vez desde layouts.app. --}}

    @can('manage', $project)
        <section class="card mb-6" aria-labelledby="risk-create-heading">
            <h2 id="risk-create-heading" class="mb-3 text-lg font-semibold">Registrar riesgo</h2>
            <form method="POST" action="{{ route('projects.risks.store', $project) }}" class="grid gap-4 md:grid-cols-2">
                @csrf
                <div class="md:col-span-2">
                    <label class="form-label" for="risk-description">Descripción <span aria-hidden="true" class="text-red-700">*</span></label>
                    <textarea class="form-input" id="risk-description" name="description" required>{{ old('description') }}</textarea>
                    @error('description')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="risk-category">Categoría <span aria-hidden="true" class="text-red-700">*</span></label>
                    <select class="form-input" id="risk-category" name="category" required>
                        <option value="">Seleccione</option>
                        @foreach (\App\Models\Risk::CATEGORIES as $value => $label)
                            <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('category')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="risk-status">Estado <span aria-hidden="true" class="text-red-700">*</span></label>
                    <select class="form-input" id="risk-status" name="status" required>
                        <option value="">Seleccione</option>
                        @foreach (\App\Models\Risk::STATUSES as $value => $label)
                            <option value="{{ $value }}" @selected(old('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="risk-probability">Probabilidad (1–5) <span aria-hidden="true" class="text-red-700">*</span></label>
                    <input class="form-input" id="risk-probability" name="probability" type="number" min="1" max="5" step="1" value="{{ old('probability') }}" required>
                    @error('probability')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="risk-impact">Impacto (1–5) <span aria-hidden="true" class="text-red-700">*</span></label>
                    <input class="form-input" id="risk-impact" name="impact" type="number" min="1" max="5" step="1" value="{{ old('impact') }}" required>
                    @error('impact')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="risk-response-strategy">Respuesta <span aria-hidden="true" class="text-red-700">*</span></label>
                    <select class="form-input" id="risk-response-strategy" name="response_strategy" required>
                        <option value="">Seleccione</option>
                        @foreach (\App\Models\Risk::RESPONSE_STRATEGIES as $strategy)
                            <option value="{{ $strategy }}" @selected(old('response_strategy') === $strategy)>{{ ucfirst($strategy) }}</option>
                        @endforeach
                    </select>
                    @error('response_strategy')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="risk-owner">Responsable <span aria-hidden="true" class="text-red-700">*</span></label>
                    <input class="form-input" id="risk-owner" name="owner" value="{{ old('owner') }}" required>
                    @error('owner')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="risk-trigger">Disparador <span aria-hidden="true" class="text-red-700">*</span></label>
                    <input class="form-input" id="risk-trigger" name="trigger" value="{{ old('trigger') }}" required>
                    @error('trigger')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-2">
                    <label class="form-label" for="risk-response-plan">Plan de respuesta <span aria-hidden="true" class="text-red-700">*</span></label>
                    <textarea class="form-input" id="risk-response-plan" name="response_plan" required>{{ old('response_plan') }}</textarea>
                    @error('response_plan')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div class="md:col-span-2">
                    <button class="btn-primary" type="submit">Guardar riesgo</button>
                </div>
            </form>
        </section>
    @endcan

    <section class="card" aria-labelledby="risk-list-heading">
        <h2 id="risk-list-heading" class="mb-3 text-lg font-semibold">Riesgos del proyecto</h2>
        @if ($risks->isEmpty())
            <p class="text-slate-700">No hay riesgos registrados.</p>
        @else
            <div class="space-y-4">
                @foreach ($risks as $risk)
                    <article class="rounded border border-slate-200 p-4" aria-labelledby="risk-{{ $risk->getKey() }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 id="risk-{{ $risk->getKey() }}" class="font-semibold">{{ $risk->description }}</h3>
                            <span class="badge bg-slate-100 text-slate-800">{{ $risk->statusLabel() }}</span>
                        </div>
                        <dl class="mt-3 grid gap-x-6 gap-y-1 sm:grid-cols-2">
                            <div><dt class="inline font-semibold">Categoría:</dt> <dd class="inline">{{ \App\Models\Risk::CATEGORIES[$risk->category] ?? ucfirst($risk->category) }}</dd></div>
                            <div><dt class="inline font-semibold">Probabilidad × impacto:</dt> <dd class="inline">{{ $risk->probability }} × {{ $risk->impact }} = {{ $risk->severity }}</dd></div>
                            <div><dt class="inline font-semibold">Nivel:</dt> <dd class="inline">{{ $risk->severity_level ? ucfirst($risk->severity_level) : 'Sin nivel definido' }}</dd></div>
                            <div><dt class="inline font-semibold">Responsable:</dt> <dd class="inline">{{ $risk->owner }}</dd></div>
                            <div><dt class="inline font-semibold">Respuesta:</dt> <dd class="inline">{{ ucfirst($risk->response_strategy) }} · {{ $risk->response_plan }}</dd></div>
                            <div><dt class="inline font-semibold">Disparador:</dt> <dd class="inline">{{ $risk->trigger }}</dd></div>
                        </dl>
                        @can('manage', $project)
                            <form method="POST" action="{{ route('projects.risks.status.update', [$project, $risk]) }}" class="mt-4 flex flex-wrap items-end gap-2">
                                @csrf
                                @method('PATCH')
                                <label class="form-label" for="risk-status-{{ $risk->getKey() }}">Actualizar estado</label>
                                <select class="form-input w-auto" id="risk-status-{{ $risk->getKey() }}" name="status" required>
                                    @foreach (\App\Models\Risk::STATUSES as $value => $label)
                                        <option value="{{ $value }}" @selected(($risk->status ?? 'abierto') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <button class="btn-secondary" type="submit">Guardar estado</button>
                            </form>
                        @endcan
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <p class="mt-4"><a class="btn-secondary" href="{{ route('projects.show', $project) }}">Volver al proyecto</a></p>
@endsection
