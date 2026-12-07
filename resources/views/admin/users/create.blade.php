@extends('layouts.app')
@section('title', 'Nuevo usuario')
@section('content')
    <h1 class="mb-4 text-2xl font-bold">Nuevo usuario</h1>
    <form method="POST" action="{{ route('admin.users.store') }}" class="card max-w-xl space-y-4" novalidate>
        @csrf
        <x-field name="name" label="Nombre completo" required maxlength="120" autocomplete="off" />
        <x-field name="email" label="Correo electrónico" type="email" required autocomplete="off" />
        <x-field name="password" label="Contraseña inicial" type="password" hint="Mínimo 8 caracteres. El usuario puede cambiarla con «¿Olvidó su contraseña?»." required autocomplete="new-password" />
        <x-field name="password_confirmation" label="Repita la contraseña" type="password" required autocomplete="new-password" />
        <fieldset>
            <legend class="form-label">Rol <span aria-hidden="true" class="text-red-700">*</span></legend>
            @foreach ($roles as $role)
                <div class="flex items-center gap-2">
                    <input type="radio" id="role-{{ $role->value }}" name="role" value="{{ $role->value }}" @checked(old('role', 'gerente') === $role->value)>
                    <label for="role-{{ $role->value }}">{{ $role->label() }}</label>
                </div>
            @endforeach
            @error('role')<p class="form-error">{{ $message }}</p>@enderror
        </fieldset>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary">Crear usuario</button>
            <a href="{{ route('admin.users.index') }}" class="btn-secondary">Cancelar</a>
        </div>
    </form>
@endsection
