@php($p = $project ?? null)
<div class="grid gap-4 sm:grid-cols-2">
    <x-field name="code" label="Código" :value="$p?->code" hint="Ejemplo: PRY-001" required maxlength="20" />
    <x-field name="name" label="Nombre del proyecto" :value="$p?->name" required maxlength="150" />
    <div class="sm:col-span-2">
        <x-field name="description" label="Descripción" type="textarea" :value="$p?->description" maxlength="2000" />
    </div>
    <div>
        <label for="f-manager_id" class="form-label">Gerente responsable <span aria-hidden="true" class="text-red-700">*</span></label>
        <select id="f-manager_id" name="manager_id" class="form-input" required @error('manager_id') aria-invalid="true" aria-describedby="f-manager_id-error" @enderror>
            <option value="">Seleccione un gerente</option>
            @foreach ($managers as $manager)
                <option value="{{ $manager->id }}" @selected(old('manager_id', $p?->manager_id) === (string) $manager->id)>{{ $manager->name }}</option>
            @endforeach
        </select>
        @if ($managers->isEmpty())
            <p class="form-hint">No hay gerentes activos. <a class="underline" href="{{ route('admin.users.create') }}">Cree uno</a>.</p>
        @endif
        @error('manager_id')<p id="f-manager_id-error" class="form-error">{{ $message }}</p>@enderror
    </div>
    <x-field name="budget" label="Presupuesto preliminar (USD)" type="number" :value="$p?->budget" min="0" step="0.01" required />
    <x-field name="start_date" label="Fecha de inicio" type="date" :value="$p?->start_date" />
    <x-field name="end_date" label="Fecha de fin prevista" type="date" :value="$p?->end_date" />
    @if ($p)
        <div>
            <label for="f-status" class="form-label">Estado</label>
            <select id="f-status" name="status" class="form-input">
                @foreach ([\App\Enums\ProjectStatus::Activo, \App\Enums\ProjectStatus::Suspendido] as $status)
                    <option value="{{ $status->value }}" @selected(old('status', $p->status->value) === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <p class="form-hint">El cierre se hace desde la fase de Cierre.</p>
        </div>
    @endif
</div>
