@extends('layouts.app')
@section('title', 'Editar usuario')
@section('content')
    <h1 class="mb-1 text-2xl font-bold">{{ $user->name }}</h1>
    <p class="mb-4 text-slate-700">{{ $user->email }}</p>
    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="card max-w-xl space-y-4"
          data-confirm="¿Confirma los cambios de rol o estado de {{ $user->name }}? Quedarán en la auditoría.">
        @csrf
        @method('PUT')
        <fieldset>
            <legend class="form-label">Rol</legend>
            @foreach ($roles as $role)
                <div class="flex items-center gap-2">
                    <input type="radio" id="role-{{ $role->value }}" name="role" value="{{ $role->value }}" @checked(old('role', $user->role->value) === $role->value)>
                    <label for="role-{{ $role->value }}">{{ $role->label() }}</label>
                </div>
            @endforeach
        </fieldset>
        <fieldset>
            <legend class="form-label">Estado</legend>
            <div class="flex items-center gap-2">
                <input type="radio" id="active-1" name="active" value="1" @checked((bool) old('active', $user->active))>
                <label for="active-1">Activo</label>
            </div>
            <div class="flex items-center gap-2">
                <input type="radio" id="active-0" name="active" value="0" @checked(! (bool) old('active', $user->active))>
                <label for="active-0">Desactivado (no podrá iniciar sesión)</label>
            </div>
        </fieldset>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary">Guardar</button>
            <a href="{{ route('admin.users.index') }}" class="btn-secondary">Cancelar</a>
        </div>
    </form>
@endsection
