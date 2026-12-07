@extends('layouts.app')
@section('title', 'Nuevo proyecto')
@section('content')
    <h1 class="mb-1 text-2xl font-bold">Nuevo proyecto</h1>
    <p class="mb-4 text-slate-700">El proyecto empieza en la fase de Inicio con los entregables de la plantilla vigente.</p>
    <form method="POST" action="{{ route('projects.store') }}" class="card space-y-4" novalidate>
        @csrf
        @include('projects._form', ['project' => null])
        <div class="flex gap-2">
            <button type="submit" class="btn-primary">Crear proyecto</button>
            <a href="{{ route('projects.index') }}" class="btn-secondary">Cancelar</a>
        </div>
    </form>
@endsection
