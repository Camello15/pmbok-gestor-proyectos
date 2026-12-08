@extends('layouts.app')
@section('title', 'Repositorio de lecciones aprendidas')
@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold">Repositorio de lecciones aprendidas del portafolio</h1>
            <p class="text-sm text-slate-600">Consulta de solo lectura de las lecciones consolidadas en proyectos cerrados</p>
        </div>
    </div>

    <form method="GET" action="{{ route('lessons.repository') }}" class="card mb-6 flex flex-wrap items-end gap-3">
        <div>
            <label for="flt-domain" class="form-label">Filtrar por dominio PMBOK</label>
            <select id="flt-domain" name="domain" class="form-input">
                <option value="">Todos los dominios</option>
                @foreach ($domains as $dom)
                    <option value="{{ $dom->value }}" @selected($selectedDomain === $dom->value)>{{ $dom->label() }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn-secondary">Filtrar</button>
        @if ($selectedDomain !== '')
            <a href="{{ route('lessons.repository') }}" class="text-sm text-slate-600 underline">Limpiar</a>
        @endif
    </form>

    <div class="space-y-4">
        @forelse ($lessons as $lesson)
            <article class="card">
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="badge bg-slate-200 text-slate-800">{{ $lesson->project_code }}</span>
                        <strong class="ml-1 text-slate-900">{{ $lesson->project_name }}</strong>
                    </div>
                    <span class="badge bg-blue-100 text-blue-900">{{ \App\Enums\PerformanceDomain::from($lesson->domain)->label() }}</span>
                </div>
                <div class="grid grid-cols-1 gap-3 text-sm md:grid-cols-3">
                    <div>
                        <h2 class="font-semibold text-slate-800">Qué salió bien</h2>
                        <p class="text-slate-700">{{ $lesson->what_went_well }}</p>
                    </div>
                    <div>
                        <h2 class="font-semibold text-slate-800">Qué mejorar</h2>
                        <p class="text-slate-700">{{ $lesson->what_to_improve }}</p>
                    </div>
                    <div>
                        <h2 class="font-semibold text-slate-800">Recomendación</h2>
                        <p class="text-slate-700">{{ $lesson->recommendation }}</p>
                    </div>
                </div>
            </article>
        @empty
            <div class="card">
                <p class="text-slate-600">No hay lecciones aprendidas de proyectos cerrados registradas todavía.</p>
            </div>
        @endforelse
    </div>
@endsection