@php
    $projectId = (string) $project->getKey();
    $charter = \App\Models\ProjectCharter::where('project_id', $projectId)->first();
    $stakeholders = \App\Models\Stakeholder::where('project_id', $projectId)
        ->orderByDesc('power')
        ->orderByDesc('interest')
        ->get();
    $canManage = auth()->user()?->can('manage', $project) ?? false;
    $editable = $canManage && ($charter === null || $charter->isEditable());
    $quadrants = \App\Models\Stakeholder::quadrantMeta();
@endphp

<section class="card mb-6" aria-labelledby="acta-constitucion-titulo">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="acta-constitucion-titulo" class="text-lg font-semibold">1. Acta de constitución del proyecto</h2>
            <p class="text-sm text-slate-600">Dominio PMBOK: Enfoque de desarrollo y ciclo de vida</p>
        </div>
        @if ($charter)
            <span class="badge {{ $charter->isApproved() ? 'bg-green-100 text-green-900' : ($charter->isPending() ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-800') }}">
                Estado: {{ $charter->statusLabel() }}
            </span>
        @else
            <span class="badge bg-slate-100 text-slate-800">Sin redactar</span>
        @endif
    </div>

    @error('charter')
        <div role="alert" class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-900">
            {{ $message }}
        </div>
    @enderror

    @if ($charter?->rejection_reason)
        <div role="alert" class="mb-4 rounded border border-amber-300 bg-amber-50 p-3 text-sm text-amber-950">
            <strong>Observaciones del sponsor (acta devuelta a borrador):</strong> {{ $charter->rejection_reason }}
        </div>
    @endif

    @if ($charter?->isApproved() && is_array($charter->approval))
        <div class="mb-4 rounded border border-green-300 bg-green-50 p-3 text-sm text-green-950">
            <p><strong>Aprobada por:</strong> {{ $charter->approval['approved_by_name'] ?? '—' }} el {{ $charter->approval['approved_at'] ?? '—' }}</p>
            <p><strong>Comentario:</strong> {{ $charter->approval['comment'] ?? '—' }}</p>
            @if (! empty($charter->approval['evidence']))
                <p><strong>Evidencia:</strong> {{ $charter->approval['evidence'] }}</p>
            @endif
        </div>
    @endif

    <form method="POST" action="{{ route('projects.charter.store', $project) }}" class="space-y-4">
        @csrf
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <x-field name="sponsor_name" label="Sponsor / Patrocinador" :value="$charter?->sponsor_name" required :disabled="! $editable" />
            <x-field name="preliminary_budget" label="Presupuesto preliminar (USD)" type="number" step="0.01" min="0" :value="$charter?->preliminary_budget ?? $project->budget" required :disabled="! $editable" hint="Al aprobarse, sincroniza el presupuesto del proyecto." />
            <x-field name="preliminary_start_date" label="Fecha de inicio prevista" type="date" :value="$charter?->preliminary_start_date ?? $project->start_date" required :disabled="! $editable" />
            <x-field name="preliminary_end_date" label="Fecha de fin prevista" type="date" :value="$charter?->preliminary_end_date ?? $project->end_date" required :disabled="! $editable" />
        </div>

        <x-field name="objective" label="Objetivo del proyecto" type="textarea" :value="$charter?->objective" required :disabled="! $editable" />
        <x-field name="business_justification" label="Justificación de negocio" type="textarea" :value="$charter?->business_justification" required :disabled="! $editable" />
        <x-field name="high_level_scope" label="Alcance de alto nivel" type="textarea" :value="$charter?->high_level_scope" required :disabled="! $editable" />
        <x-field name="success_criteria" label="Criterios de éxito de alto nivel" type="textarea" :value="$charter?->success_criteria" required :disabled="! $editable" />

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <x-field name="assumptions" label="Supuestos iniciales" type="textarea" :value="$charter?->assumptions" :disabled="! $editable" />
            <x-field name="constraints" label="Restricciones iniciales" type="textarea" :value="$charter?->constraints" :disabled="! $editable" />
        </div>

        @if ($editable)
            <div class="flex flex-wrap items-center gap-3 pt-2">
                <button type="submit" class="btn-primary">Guardar borrador</button>
            </div>
        @endif
    </form>

    @if ($editable && $charter !== null)
        <form method="POST" action="{{ route('projects.charter.submit', $project) }}" class="mt-3"
              data-confirm="¿Enviar el acta de constitución al sponsor para su aprobación? Mientras esté pendiente no podrá editarse.">
            @csrf
            <button type="submit" class="btn-secondary">Enviar al sponsor para aprobación</button>
        </form>
    @endif

    @if ($canManage && $charter?->isPending())
        <div class="mt-6 grid grid-cols-1 gap-6 border-t border-slate-200 pt-4 md:grid-cols-2">
            <form method="POST" action="{{ route('projects.charter.approve', $project) }}" class="space-y-3 rounded border border-green-200 bg-green-50/40 p-4">
                @csrf
                <h3 class="font-semibold text-green-950">Registrar aprobación del sponsor</h3>
                <x-field name="approved_by_name" label="Nombre del sponsor que aprueba" :value="$charter->sponsor_name" required />
                <x-field name="approved_at" label="Fecha de aprobación" type="date" :value="now()->format('Y-m-d')" required />
                <x-field name="comment" label="Comentario de aprobación" type="textarea" required />
                <x-field name="evidence" label="Evidencia o referencia (opcional)" placeholder="Ej. Acta firmada / Oficio #12" />
                <button type="submit" class="btn-primary">Registrar aprobación</button>
            </form>

            <form method="POST" action="{{ route('projects.charter.reject', $project) }}" class="space-y-3 rounded border border-amber-200 bg-amber-50/40 p-4">
                @csrf
                <h3 class="font-semibold text-amber-950">Registrar rechazo del sponsor</h3>
                <x-field name="rejection_reason" label="Motivo del rechazo / ajustes requeridos" type="textarea" required />
                <button type="submit" class="btn-danger">Devolver a borrador</button>
            </form>
        </div>
    @endif
</section>

<section class="card mb-6" aria-labelledby="interesados-titulo">
    <div class="mb-4">
        <h2 id="interesados-titulo" class="text-lg font-semibold">2. Registro de interesados y matriz poder / interés</h2>
        <p class="text-sm text-slate-600">Dominio PMBOK: Interesados · Escala 1 a 5 (≥ 3 se clasifica como Alto)</p>
    </div>

    @error('stakeholder')
        <div role="alert" class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-900">
            {{ $message }}
        </div>
    @enderror

    @if ($canManage)
        <form method="POST" action="{{ route('projects.stakeholders.store', $project) }}" class="mb-6 space-y-4 rounded border border-slate-200 bg-slate-50/60 p-4">
            @csrf
            <h3 class="font-semibold">Agregar interesado</h3>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <x-field name="name" label="Nombre" required />
                <x-field name="role_or_organization" label="Rol u organización" required />
                <x-field name="contact" label="Contacto (correo / teléfono)" />
            </div>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <x-field name="power" label="Nivel de poder (1 a 5)" type="number" min="1" max="5" value="3" required />
                <x-field name="interest" label="Nivel de interés (1 a 5)" type="number" min="1" max="5" value="3" required />
                <x-field name="engagement_strategy" label="Estrategia de involucramiento" required />
            </div>
            <button type="submit" class="btn-primary">Registrar interesado</button>
        </form>
    @endif

    <div class="mb-6">
        <h3 class="mb-3 font-semibold">Matriz poder / interés (4 cuadrantes)</h3>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @foreach ($quadrants as $key => $meta)
                @php($items = $stakeholders->where('quadrant', $key))
                <div class="rounded border border-slate-200 p-4">
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <div>
                            <h4 class="font-semibold">{{ $meta['title'] }}</h4>
                            <p class="text-xs text-slate-600">{{ $meta['subtitle'] }}</p>
                        </div>
                        <span class="badge {{ $meta['badge'] }}">{{ $items->count() }}</span>
                    </div>
                    @if ($items->isEmpty())
                        <p class="text-sm text-slate-600">Sin interesados en este cuadrante.</p>
                    @else
                        <ul class="space-y-1 text-sm">
                            @foreach ($items as $st)
                                <li class="rounded bg-slate-50 px-2 py-1">
                                    <strong>{{ $st->name }}</strong> ({{ $st->role_or_organization }}) — P: {{ $st->power }} / I: {{ $st->interest }}
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    @if ($stakeholders->isEmpty())
        <p class="text-slate-700">Aún no hay interesados registrados en este proyecto.</p>
    @else
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th scope="col">Interesado</th>
                        <th scope="col">Rol / Organización</th>
                        <th scope="col">Contacto</th>
                        <th scope="col">Poder / Interés</th>
                        <th scope="col">Cuadrante</th>
                        <th scope="col">Estrategia</th>
                        @if ($canManage)<th scope="col">Acciones</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($stakeholders as $st)
                        @php($meta = $quadrants[$st->quadrant] ?? $quadrants[\App\Models\Stakeholder::QUADRANT_MONITOR])
                        <tr>
                            <td class="font-medium">{{ $st->name }}</td>
                            <td>{{ $st->role_or_organization }}</td>
                            <td>{{ $st->contact ?? '—' }}</td>
                            <td>{{ $st->power }} / {{ $st->interest }}</td>
                            <td><span class="badge {{ $meta['badge'] }}">{{ $meta['title'] }}</span></td>
                            <td>{{ $st->engagement_strategy }}</td>
                            @if ($canManage)
                                <td class="space-y-2">
                                    <details>
                                        <summary class="cursor-pointer text-sm font-medium text-blue-700">Editar</summary>
                                        <form method="POST" action="{{ route('projects.stakeholders.update', [$project, $st]) }}" class="mt-2 space-y-2 rounded border border-slate-200 bg-white p-3">
                                            @csrf
                                            @method('PATCH')
                                            <x-field name="name" label="Nombre" :value="$st->name" required />
                                            <x-field name="role_or_organization" label="Rol u organización" :value="$st->role_or_organization" required />
                                            <x-field name="contact" label="Contacto" :value="$st->contact" />
                                            <x-field name="power" label="Poder (1-5)" type="number" min="1" max="5" :value="$st->power" required />
                                            <x-field name="interest" label="Interés (1-5)" type="number" min="1" max="5" :value="$st->interest" required />
                                            <x-field name="engagement_strategy" label="Estrategia" :value="$st->engagement_strategy" required />
                                            <button type="submit" class="btn-primary">Actualizar</button>
                                        </form>
                                    </details>
                                    <form method="POST" action="{{ route('projects.stakeholders.destroy', [$project, $st]) }}"
                                          data-confirm="¿Seguro que deseas eliminar al interesado «{{ $st->name }}»?">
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
