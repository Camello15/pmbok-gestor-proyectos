@extends('layouts.app')
@section('title', 'Catálogo de indicadores CMI')
@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold">Catálogo de indicadores CMI</h1>
        <p class="text-slate-600">La configuración no asigna metas ni umbrales por defecto; cada cambio queda auditado. Para “más es mejor”, verde requiere alcanzar el límite verde, amarillo el límite amarillo, y valores menores quedan rojos; los límites deben cumplir verde &gt; amarillo &gt;= rojo. Para “menos es mejor”, verde es menor o igual al límite verde, amarillo menor o igual al amarillo, y valores mayores quedan rojos; los límites deben cumplir verde &lt; amarillo &lt;= rojo. Sin los tres límites ordenados, el semáforo configurable no está disponible.</p>
    </div>
    @if (session('status'))<p class="mb-4 text-green-800">{{ session('status') }}</p>@endif
    <section class="card mb-6">
        <h2 class="mb-3 text-lg font-semibold">Indicadores configurados</h2>
        @forelse ($definitions as $definition)
            <article class="border-b py-3">
                <strong>{{ $definition->name }}</strong> ({{ $definition->code }}) · {{ $definition->perspective }}
                <p>{{ $definition->formula }} · Meta: {{ $definition->goal ?? 'Sin definir' }} · Sentido: {{ $definition->sense }}</p>
                <p>Umbrales: {{ json_encode($definition->thresholds, JSON_UNESCAPED_UNICODE) }}</p>
                <form method="post" action="{{ route('cmi.indicators.update', $definition) }}" class="mt-2 grid gap-2 md:grid-cols-3">@csrf @method('PATCH')
                    <label>Meta <input type="number" step="any" name="goal" value="{{ $definition->goal }}"></label>
                    <label>Umbral verde <input type="number" step="any" name="thresholds[green]" value="{{ $definition->thresholds['green'] ?? '' }}"></label>
                    <label>Umbral amarillo <input type="number" step="any" name="thresholds[yellow]" value="{{ $definition->thresholds['yellow'] ?? '' }}"></label>
                    <label>Umbral rojo <input type="number" step="any" name="thresholds[red]" value="{{ $definition->thresholds['red'] ?? '' }}"></label>
                    <button class="btn-primary md:col-span-2">Actualizar metas y umbrales</button>
                </form>
            </article>
        @empty
            <p>No hay indicadores configurados.</p>
        @endforelse
    </section>
    <section class="card">
        <h2 class="mb-3 text-lg font-semibold">Registrar indicador</h2>
        <form method="post" action="{{ route('cmi.indicators.store') }}" class="grid gap-3 md:grid-cols-2">@csrf
            <label>Código <input name="code" required pattern="[a-z0-9_]+" maxlength="80"></label>
            <label>Nombre <input name="name" required maxlength="160"></label>
            <label>Perspectiva <select name="perspective" required>@foreach (['financiera'=>'Financiera','clientes_interesados'=>'Clientes e interesados','procesos_internos'=>'Procesos internos','aprendizaje_crecimiento'=>'Aprendizaje y crecimiento'] as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></label>
            <label>Sentido <select name="sense" required><option value="mas_es_mejor">Más es mejor</option><option value="menos_es_mejor">Menos es mejor</option></select></label>
            <label class="md:col-span-2">Fórmula <input name="formula" required maxlength="500"></label>
            <label>Meta <input type="number" step="any" name="goal"></label>
            <label>Umbral verde <input type="number" step="any" name="thresholds[green]"></label>
            <label>Umbral amarillo <input type="number" step="any" name="thresholds[yellow]"></label>
            <label>Umbral rojo <input type="number" step="any" name="thresholds[red]"></label>
            <button class="btn-primary md:col-span-2">Guardar configuración</button>
        </form>
    </section>
@endsection
