@extends('layouts.app')
@section('title', 'Lecciones aprendidas · '.$project->code)
@section('content')
    <div class="mb-6">
        <p class="text-sm text-slate-600">{{ $project->code }} · {{ $project->name }}</p>
        <h1 class="text-2xl font-bold">Lecciones aprendidas en curso</h1>
    </div>

    {{-- Los mensajes de estado y errores se muestran una sola vez desde layouts.app. --}}

    @can('manage', $project)
        <section class="card mb-6" aria-labelledby="lesson-create-heading">
            <h2 id="lesson-create-heading" class="mb-3 text-lg font-semibold">Registrar una lección</h2>
            <form method="POST" action="{{ route('projects.lessons.store', $project) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="form-label" for="lesson-situation">Situación <span aria-hidden="true" class="text-red-700">*</span></label>
                    <textarea class="form-input" id="lesson-situation" name="situation" required>{{ old('situation') }}</textarea>
                    @error('situation')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="lesson-outcome">Qué funcionó o no <span aria-hidden="true" class="text-red-700">*</span></label>
                    <textarea class="form-input" id="lesson-outcome" name="what_worked_or_not" required>{{ old('what_worked_or_not') }}</textarea>
                    @error('what_worked_or_not')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="lesson-recommendation">Recomendación <span aria-hidden="true" class="text-red-700">*</span></label>
                    <textarea class="form-input" id="lesson-recommendation" name="recommendation" required>{{ old('recommendation') }}</textarea>
                    @error('recommendation')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="lesson-domain">Dominio PMBOK <span aria-hidden="true" class="text-red-700">*</span></label>
                    <select class="form-input" id="lesson-domain" name="domain" required>
                        <option value="">Seleccione</option>
                        @foreach (\App\Enums\PerformanceDomain::cases() as $domain)
                            <option value="{{ $domain->value }}" @selected(old('domain') === $domain->value)>{{ $domain->label() }}</option>
                        @endforeach
                    </select>
                    @error('domain')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                </div>
                <button class="btn-primary" type="submit">Guardar lección</button>
            </form>
        </section>
    @endcan

    <section class="card" aria-labelledby="lesson-list-heading">
        <h2 id="lesson-list-heading" class="mb-3 text-lg font-semibold">Lecciones registradas</h2>
        @if ($lessons->isEmpty())
            <p class="text-slate-700">No hay lecciones aprendidas registradas.</p>
        @else
            <div class="space-y-4">
                @foreach ($lessons as $lesson)
                    <article class="rounded border border-slate-200 p-4">
                        <dl class="space-y-2">
                            <div><dt class="font-semibold">Situación</dt><dd>{{ $lesson->situation }}</dd></div>
                            <div><dt class="font-semibold">Qué funcionó o no</dt><dd>{{ $lesson->what_worked_or_not }}</dd></div>
                            <div><dt class="font-semibold">Recomendación</dt><dd>{{ $lesson->recommendation }}</dd></div>
                            <div><dt class="font-semibold">Dominio PMBOK</dt><dd>{{ \App\Enums\PerformanceDomain::from($lesson->domain)->label() }}</dd></div>
                        </dl>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <p class="mt-4"><a class="btn-secondary" href="{{ route('projects.show', $project) }}">Volver al proyecto</a></p>
@endsection
