@extends('layouts.app')
@section('title', 'Editar '.$project->code)
@section('content')
    <h1 class="mb-4 text-2xl font-bold">Editar {{ $project->code }}</h1>
    <form method="POST" action="{{ route('projects.update', $project) }}" class="card space-y-4" novalidate>
        @csrf
        @method('PUT')
        @include('projects._form', ['project' => $project])
        <div class="flex gap-2">
            <button type="submit" class="btn-primary">Guardar cambios</button>
            <a href="{{ route('projects.show', $project) }}" class="btn-secondary">Cancelar</a>
        </div>
    </form>
@endsection
