@extends('layouts.app')
@section('title', 'Historial EVM · '.$project->code)
@section('content')
    <div class="mb-6">
        <p class="text-sm text-slate-600">{{ $project->code }} · {{ $project->name }}</p>
        <h1 class="text-2xl font-bold">Historial de valor ganado</h1>
        <p class="mt-2 text-slate-700">Informes guardados por fecha de corte. Cada registro conserva la línea base y los indicadores usados en ese informe.</p>
    </div>

    <section class="card" aria-labelledby="evm-history-heading">
        <h2 id="evm-history-heading" class="mb-3 text-lg font-semibold">Informes guardados</h2>
        <form method="POST" action="{{ route('projects.evm.store', $project) }}" class="mb-5 flex flex-wrap items-end gap-3">
            @csrf
            <div>
                <label for="cutoff_date" class="form-label">Fecha de corte</label>
                <input id="cutoff_date" name="cutoff_date" type="date" value="{{ old('cutoff_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
            </div>
            <button type="submit" class="btn-primary">Generar informe</button>
        </form>
        @error('evm_report')<p class="text-red-700">{{ $message }}</p>@enderror
        @if ($snapshots->isEmpty())
            <p class="text-slate-700">Todavía no hay informes de valor ganado guardados.</p>
        @else
            <div class="overflow-x-auto rounded-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700" role="region" aria-label="Historial EVM; desplazamiento horizontal" tabindex="0">
                <table class="table-base">
                    <caption class="sr-only">Historial de indicadores EVM ordenado por fecha de corte descendente</caption>
                    <thead>
                        <tr>
                            <th scope="col">Corte</th>
                            <th scope="col">Línea base</th>
                            <th scope="col">BAC</th>
                            <th scope="col">PV</th>
                            <th scope="col">EV</th>
                            <th scope="col">AC</th>
                            <th scope="col">CV</th>
                            <th scope="col">SV</th>
                            <th scope="col">CPI</th>
                            <th scope="col">SPI</th>
                            <th scope="col">EAC</th>
                            <th scope="col">EAC alternativo</th>
                            <th scope="col">ETC</th>
                            <th scope="col">VAC</th>
                            <th scope="col">TCPI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($snapshots as $snapshot)
                            <tr>
                                <td>{{ $snapshot->cutoff_date->format('d/m/Y') }}</td>
                                <td>v{{ $snapshot->baseline_version }}</td>
                                @foreach (['bac', 'pv', 'ev', 'ac', 'cv', 'sv'] as $metric)
                                    <td>{{ $snapshot->indicators[$metric] === null ? 'No aplica' : number_format($snapshot->indicators[$metric], 2) }}</td>
                                @endforeach
                                @foreach (['cpi', 'spi'] as $metric)
                                    @php($status = $snapshot->indicators[$metric.'_status'])
                                    @php($badge = match ($status) {
                                        'verde' => 'bg-green-100 text-green-900',
                                        'amarillo' => 'bg-amber-100 text-amber-900',
                                        'rojo' => 'bg-red-100 text-red-900',
                                        default => 'bg-slate-100 text-slate-800',
                                    })
                                    <td>
                                        <span>{{ $snapshot->indicators[$metric] === null ? 'No aplica' : number_format($snapshot->indicators[$metric], 3) }}</span>
                                        <span class="badge {{ $badge }}">{{ str_replace('_', ' ', ucfirst($status)) }}</span>
                                    </td>
                                @endforeach
                                @foreach (['eac', 'eac_alternative', 'etc', 'vac', 'tcpi'] as $metric)
                                    <td>{{ $snapshot->indicators[$metric] === null ? 'No aplica' : number_format($snapshot->indicators[$metric], 2) }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <p class="mt-4"><a class="btn-secondary" href="{{ route('projects.show', $project) }}">Volver al proyecto</a></p>
@endsection
