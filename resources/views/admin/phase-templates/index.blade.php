@extends('layouts.app')
@section('title', 'Plantillas de fase')
@section('content')
    <h1 class="mb-1 text-2xl font-bold">Plantillas de fase</h1>
    <p class="mb-4 text-slate-700">Entregables de cada fase. Los cambios se aplican a los proyectos que se creen a partir de ahora; los existentes conservan su copia.</p>

    @foreach ($phases as $phase)
        <section class="card mb-4" aria-labelledby="fase-{{ $phase->value }}">
            <h2 id="fase-{{ $phase->value }}" class="mb-2 text-lg font-semibold">{{ $phase->order() }}. {{ $phase->label() }}</h2>
            @php($items = $templates->get($phase->value, collect()))
            @if ($items->isEmpty())
                <p class="text-slate-700">Sin entregables configurados.</p>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($items as $t)
                        <li class="flex flex-wrap items-center gap-3 py-2">
                            <span class="font-medium">{{ $t->name }}</span>
                            <code class="text-xs">{{ $t->key }}</code>
                            <span class="text-xs text-slate-600">{{ $t->domain->label() }}</span>
                            @if ($t->auto)<span class="badge bg-brand-50 text-brand-800">Gestionado por la fase</span>@endif
                            <form method="POST" action="{{ route('admin.phase-templates.update', $t) }}" class="ml-auto">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="required" value="{{ $t->required ? 0 : 1 }}">
                                <button type="submit" class="btn-secondary">{{ $t->required ? 'Obligatorio · hacer opcional' : 'Opcional · hacer obligatorio' }}</button>
                            </form>
                            @unless ($t->auto)
                                <form method="POST" action="{{ route('admin.phase-templates.destroy', $t) }}" data-confirm="¿Eliminar «{{ $t->name }}» de la plantilla?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-secondary">Eliminar</button>
                                </form>
                            @endunless
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endforeach

    <section class="card" aria-labelledby="nuevo">
        <h2 id="nuevo" class="mb-3 text-lg font-semibold">Añadir entregable</h2>
        <form method="POST" action="{{ route('admin.phase-templates.store') }}" class="grid gap-3 sm:grid-cols-2" novalidate>
            @csrf
            <div>
                <label for="f-phase" class="form-label">Fase</label>
                <select id="f-phase" name="phase" class="form-input" required>
                    @foreach ($phases as $phase)
                        <option value="{{ $phase->value }}" @selected(old('phase') === $phase->value)>{{ $phase->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="f-domain" class="form-label">Dominio de desempeño</label>
                <select id="f-domain" name="domain" class="form-input" required>
                    @foreach ($domains as $domain)
                        <option value="{{ $domain->value }}" @selected(old('domain') === $domain->value)>{{ $domain->label() }}</option>
                    @endforeach
                </select>
            </div>
            <x-field name="name" label="Nombre" required maxlength="150" />
            <x-field name="key" label="Clave" hint="Minúsculas y guiones bajos, p. ej. plan_pruebas" required maxlength="60" />
            <div class="flex items-center gap-2">
                <input type="hidden" name="required" value="0">
                <input id="f-required" type="checkbox" name="required" value="1" class="h-4 w-4" @checked(old('required', true))>
                <label for="f-required">Obligatorio para avanzar de fase</label>
            </div>
            <div><button type="submit" class="btn-primary">Añadir</button></div>
        </form>
    </section>
@endsection
