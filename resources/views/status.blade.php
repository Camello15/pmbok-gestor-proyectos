@extends('layouts.app')
@section('title', 'Estado del sistema')
@section('content')
    <h1 class="mb-4 text-2xl font-bold">Estado del sistema</h1>
    <dl class="card grid max-w-xl grid-cols-2 gap-3 text-sm">
        <dt class="font-semibold">Aplicación</dt><dd>{{ $status['app'] }}</dd>
        <dt class="font-semibold">Versión</dt><dd>{{ $status['version'] }}</dd>
        <dt class="font-semibold">Entorno</dt><dd>{{ $status['environment'] }}</dd>
        <dt class="font-semibold">Base de datos</dt>
        <dd>
            @if ($status['database'] === 'ok')
                <span class="badge bg-green-100 text-green-900">Conectada</span>
            @else
                <span class="badge bg-red-100 text-red-900">Sin conexión</span>
            @endif
        </dd>
        <dt class="font-semibold">Hora del servidor</dt><dd>{{ $status['time'] }}</dd>
    </dl>
@endsection
