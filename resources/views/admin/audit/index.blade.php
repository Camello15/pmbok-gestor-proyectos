@extends('layouts.app')
@section('title', 'Auditoría')
@section('content')
    <h1 class="mb-4 text-2xl font-bold">Bitácora de auditoría</h1>

    <form method="GET" class="card mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6" role="search" aria-label="Filtrar la auditoría">
        <div>
            <label for="user_id" class="form-label">Usuario</label>
            <select id="user_id" name="user_id" class="form-input">
                <option value="">Todos</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" @selected(($filters['user_id'] ?? '') === (string) $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="action" class="form-label">Acción</label>
            <input id="action" name="action" class="form-input" value="{{ $filters['action'] ?? '' }}" placeholder="p. ej. fase., usuario.">
        </div>
        <div>
            <label for="entity_type" class="form-label">Entidad</label>
            <select id="entity_type" name="entity_type" class="form-input">
                <option value="">Todas</option>
                @foreach (['User' => 'Usuario', 'Project' => 'Proyecto', 'PhaseTemplate' => 'Plantilla de fase'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['entity_type'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="from" class="form-label">Desde</label>
            <input id="from" name="from" type="date" class="form-input" value="{{ $filters['from'] ?? '' }}">
        </div>
        <div>
            <label for="to" class="form-label">Hasta</label>
            <input id="to" name="to" type="date" class="form-input" value="{{ $filters['to'] ?? '' }}">
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="btn-primary">Filtrar</button>
            <a href="{{ route('admin.audit.index') }}" class="btn-secondary">Limpiar</a>
        </div>
    </form>

    @if ($logs->isEmpty())
        <div class="card text-slate-700">No hay registros con esos filtros.</div>
    @else
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700" role="region" aria-label="Resultados de auditoría; desplazamiento horizontal" tabindex="0">
            <table class="table-base">
                <caption class="sr-only">Registros de auditoría</caption>
                <thead>
                    <tr><th scope="col">Fecha</th><th scope="col">Usuario</th><th scope="col">Acción</th><th scope="col">Entidad</th><th scope="col">Antes</th><th scope="col">Después</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($logs as $log)
                        <tr>
                            <td class="whitespace-nowrap">{{ $log->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i:s') }}</td>
                            <td>{{ $log->user_name ?? 'Sistema / anónimo' }}</td>
                            <td><code>{{ $log->action }}</code></td>
                            <td>{{ $log->entity_type }} <span class="text-xs text-slate-600">{{ $log->entity_id }}</span></td>
                            <td><pre class="whitespace-pre-wrap text-xs">{{ json_encode($log->old_values, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre></td>
                            <td><pre class="whitespace-pre-wrap text-xs">{{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $logs->links() }}
    @endif
@endsection
