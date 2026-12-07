@extends('layouts.app')
@section('title', 'CMI · '.$project->code)
@section('content')
    <div class="mb-6">
        <p class="text-sm text-slate-600">{{ $project->code }} · Gerente: {{ $project->manager?->name ?? '—' }} · Estado: {{ $project->status->label() }}</p>
        <h1 class="text-2xl font-bold">CMI del proyecto · {{ $project->name }}</h1>
    </div>

    <section class="card mb-6" aria-labelledby="fase-actual">
        <h2 id="fase-actual" class="mb-3 text-lg font-semibold">Fase actual</h2>
        <p class="text-xl font-semibold">{{ $kpis['phase']->label() }}</p>
        <p class="text-slate-700">Días en fase: {{ $kpis['days_in_phase'] }}</p>
    </section>

    <section class="card mb-6" aria-labelledby="entregables-obligatorios">
        <h2 id="entregables-obligatorios" class="mb-3 text-lg font-semibold">Entregables obligatorios</h2>
        <p class="mb-3 text-slate-700">
            {{ $kpis['required_deliverables']['completed'] }} de {{ $kpis['required_deliverables']['total'] }} entregables obligatorios completados;
            {{ $kpis['required_deliverables']['pending'] }} pendientes.
        </p>
        @php
            $requiredDeliverables = array_filter(
                $project->deliverablesFor($kpis['phase']),
                fn (array $deliverable): bool => $deliverable['required'],
            );
        @endphp
        @if (count($requiredDeliverables) > 0)
            <ul class="divide-y divide-slate-100">
                @foreach ($requiredDeliverables as $deliverable)
                    <li class="flex items-center gap-3 py-2">
                        <span class="badge {{ $deliverable['completed'] ? 'bg-green-100 text-green-900' : 'bg-slate-100 text-slate-800' }}">
                            {{ $deliverable['completed'] ? 'Completo' : 'Pendiente' }}
                        </span>
                        <span class="font-medium">{{ $deliverable['name'] }}</span>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="text-slate-700">No hay entregables obligatorios configurados para esta fase.</p>
        @endif
    </section>

    <section class="card mb-6" aria-labelledby="avance-ciclo">
        <h2 id="avance-ciclo" class="mb-3 text-lg font-semibold">Avance del ciclo de vida</h2>
        <p class="mb-3 text-slate-700">
            {{ $kpis['lifecycle']['completed_phases'] }} de {{ $kpis['lifecycle']['total_phases'] }} fases completadas.
        </p>
        <x-phase-stepper :progress="$progress" />
    </section>

    <section class="card mb-6" aria-labelledby="transicion-pendiente">
        <h2 id="transicion-pendiente" class="mb-3 text-lg font-semibold">Transición pendiente</h2>
        @if ($kpis['pending_transition'])
            @php
                $transition = $kpis['pending_transition'];
            @endphp
            <p>
                Solicitud pendiente para pasar de
                <strong>{{ \App\Enums\Phase::from($transition['from'])->label() }}</strong> a
                <strong>{{ \App\Enums\Phase::from($transition['to'])->label() }}</strong>.
            </p>
            <p class="text-slate-700">
                Solicitó {{ $transition['requested_by_name'] }} el
                {{ \Illuminate\Support\Carbon::parse($transition['requested_at'])->format('d/m/Y H:i') }}.
            </p>
            @if ($transition['request_comment'])
                <p class="text-slate-700">Comentario: «{{ $transition['request_comment'] }}»</p>
            @endif
        @else
            <p class="text-slate-700">No hay una solicitud de paso de fase pendiente.</p>
        @endif
    </section>

    @php
        $healthStyle = match ($kpis['health']['color']) {
            'rojo' => 'border-red-700 bg-red-50 text-red-900',
            'amarillo' => 'border-amber-600 bg-amber-50 text-amber-900',
            default => 'border-green-700 bg-green-50 text-green-900',
        };
    @endphp
    <section class="card border-l-4 {{ $healthStyle }}" aria-labelledby="salud-proyecto">
        <h2 id="salud-proyecto" class="mb-2 text-lg font-semibold">Semáforo de salud: {{ ucfirst($kpis['health']['color']) }}</h2>
        @if (count($kpis['health']['reasons']) > 0)
            <ul class="list-disc pl-5">
                @foreach ($kpis['health']['reasons'] as $reason)
                    <li>{{ $reason }}</li>
                @endforeach
            </ul>
        @else
            <p>Sin alertas de salud.</p>
        @endif
    </section>
@endsection
