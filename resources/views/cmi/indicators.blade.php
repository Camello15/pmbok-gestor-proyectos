@extends('layouts.app')
@section('title', 'Catálogo de indicadores CMI')
@section('content')
    @php
        $catalog = \App\Models\KpiDefinition::CATALOG;
        $perspectives = \App\Models\KpiDefinition::PERSPECTIVES;
        $senses = \App\Models\KpiDefinition::SENSES;
        $limit = fn ($value) => $value === null || $value === '' ? 'sin definir' : \App\Support\KpiFormat::value((float) $value);
        $configured = $definitions->pluck('code')->all();
    @endphp
    <div class="mb-6">
        <h1 class="text-2xl font-bold">Catálogo de indicadores CMI</h1>
        <p class="text-slate-600">La configuración no asigna metas ni umbrales por defecto; cada cambio queda auditado. Para “más es mejor”, verde requiere alcanzar el límite verde, amarillo el límite amarillo, y valores menores quedan rojos; los límites deben cumplir verde &gt; amarillo ≥ rojo. Para “menos es mejor”, verde es menor o igual al límite verde, amarillo menor o igual al amarillo, y valores mayores quedan rojos; los límites deben cumplir verde &lt; amarillo ≤ rojo. Sin los tres límites, el semáforo configurable no está disponible.</p>
    </div>
    {{-- Los mensajes de estado y errores se muestran una sola vez desde layouts.app. --}}
    <section class="card mb-6" aria-labelledby="indicadores-configurados">
        <h2 id="indicadores-configurados" class="mb-3 text-lg font-semibold">Indicadores configurados</h2>
        @forelse ($definitions as $definition)
            <article class="border-b py-3" aria-labelledby="kpi-{{ $definition->getKey() }}">
                <h3 id="kpi-{{ $definition->getKey() }}" class="font-semibold">{{ $definition->name }} <span class="font-normal text-slate-600">({{ $catalog[$definition->code]['label'] ?? $definition->code }})</span></h3>
                <p>Perspectiva: {{ $perspectives[$definition->perspective] ?? $definition->perspective }} · Sentido: {{ $senses[$definition->sense] ?? $definition->sense }} · Meta: {{ $definition->goal === null ? 'sin definir' : \App\Support\KpiFormat::value($definition->goal) }}</p>
                <p>Fórmula: {{ $definition->formula }}</p>
                <p>Umbrales: verde {{ $limit($definition->thresholds['green'] ?? null) }} · amarillo {{ $limit($definition->thresholds['yellow'] ?? null) }} · rojo {{ $limit($definition->thresholds['red'] ?? null) }}</p>
                @unless ($definition->isApplicable())
                    <p class="mt-1 rounded border border-amber-300 bg-amber-50 p-2 text-amber-900">No se aplica en el CMI: el código o la perspectiva no coinciden con un indicador del catálogo.</p>
                @endunless
                @php
                    // Tras un error de validación se conservan los valores escritos, solo en el formulario editado.
                    $editing = old('definition_id') === (string) $definition->getKey();
                    $field = fn (string $key, mixed $stored) => $editing ? old($key) : $stored;
                @endphp
                <form method="post" action="{{ route('cmi.indicators.update', $definition) }}" class="mt-2 grid gap-2 md:grid-cols-4">@csrf @method('PATCH')
                    <input type="hidden" name="definition_id" value="{{ $definition->getKey() }}">
                    <label class="form-label">Meta <input class="form-input" type="number" step="any" name="goal" value="{{ $field('goal', $definition->goal) }}"></label>
                    <label class="form-label">Umbral verde <input class="form-input" type="number" step="any" name="thresholds[green]" value="{{ $field('thresholds.green', $definition->thresholds['green'] ?? '') }}"></label>
                    <label class="form-label">Umbral amarillo <input class="form-input" type="number" step="any" name="thresholds[yellow]" value="{{ $field('thresholds.yellow', $definition->thresholds['yellow'] ?? '') }}"></label>
                    <label class="form-label">Umbral rojo <input class="form-input" type="number" step="any" name="thresholds[red]" value="{{ $field('thresholds.red', $definition->thresholds['red'] ?? '') }}"></label>
                    <button class="btn-primary md:col-span-2">Actualizar metas y umbrales</button>
                </form>
            </article>
        @empty
            <p>No hay indicadores configurados.</p>
        @endforelse
    </section>
    <section class="card" aria-labelledby="registrar-indicador">
        <h2 id="registrar-indicador" class="mb-3 text-lg font-semibold">Registrar indicador</h2>
        @php($new = fn (string $key) => old('definition_id') === null ? old($key) : null)
        <form method="post" action="{{ route('cmi.indicators.store') }}" class="grid gap-3 md:grid-cols-2">@csrf
            <label class="form-label">Indicador
                <select class="form-input" name="code" required aria-describedby="kpi-code-hint">
                    <option value="">Seleccione</option>
                    @foreach ($perspectives as $perspective => $perspectiveLabel)
                        <optgroup label="{{ $perspectiveLabel }}">
                            @foreach ($catalog as $code => $item)
                                @if ($item['perspective'] === $perspective && ! in_array($code, $configured, true))
                                    <option value="{{ $code }}" @selected($new('code') === $code)>{{ $item['label'] }}</option>
                                @endif
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <span id="kpi-code-hint" class="block text-sm font-normal text-slate-600">La perspectiva se asigna según el indicador elegido.</span>
            </label>
            <label class="form-label">Nombre <input class="form-input" name="name" required maxlength="160" value="{{ $new('name') }}"></label>
            <label class="form-label">Sentido <select class="form-input" name="sense" required>@foreach ($senses as $value => $label)<option value="{{ $value }}" @selected($new('sense') === $value)>{{ $label }}</option>@endforeach</select></label>
            <label class="form-label">Fórmula <input class="form-input" name="formula" required maxlength="500" value="{{ $new('formula') }}"></label>
            <label class="form-label">Meta <input class="form-input" type="number" step="any" name="goal" value="{{ $new('goal') }}"></label>
            <label class="form-label">Umbral verde <input class="form-input" type="number" step="any" name="thresholds[green]" value="{{ $new('thresholds.green') }}"></label>
            <label class="form-label">Umbral amarillo <input class="form-input" type="number" step="any" name="thresholds[yellow]" value="{{ $new('thresholds.yellow') }}"></label>
            <label class="form-label">Umbral rojo <input class="form-input" type="number" step="any" name="thresholds[red]" value="{{ $new('thresholds.red') }}"></label>
            <button class="btn-primary md:col-span-2">Guardar configuración</button>
        </form>
    </section>
@endsection
