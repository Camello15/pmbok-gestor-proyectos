{{-- Indicador de progreso del ciclo de vida (spec 003). Recibe PhaseService::progress(). --}}
@props(['progress'])
<nav aria-label="Progreso del ciclo de vida del proyecto">
    <ol class="grid gap-3 sm:grid-cols-5">
        @foreach ($progress as $step)
            @php
                $styles = match ($step['state']) {
                    'completada' => 'border-green-700 bg-green-50',
                    'en_curso' => 'border-brand-700 bg-brand-50 ring-2 ring-brand-600',
                    default => 'border-slate-300 bg-white',
                };
                $stateLabel = match ($step['state']) {
                    'completada' => 'Completada',
                    'en_curso' => 'Fase actual',
                    default => 'Pendiente',
                };
            @endphp
            <li class="rounded-lg border p-3 {{ $styles }}" @if($step['state'] === 'en_curso') aria-current="step" @endif>
                <p class="text-xs font-medium uppercase tracking-wide text-slate-600">{{ $step['phase']->order() }}. {{ $stateLabel }}</p>
                <p class="font-semibold">{{ $step['phase']->label() }}</p>
                <p class="text-sm text-slate-700">{{ $step['required_done'] }} de {{ $step['required_total'] }} entregables obligatorios</p>
                @if ($step['state'] === 'en_curso' && count($step['pending']) > 0)
                    <p class="mt-1 text-sm text-slate-800">Falta para avanzar:</p>
                    <ul class="list-disc pl-5 text-sm text-slate-800">
                        @foreach ($step['pending'] as $name)
                            <li>{{ $name }}</li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
