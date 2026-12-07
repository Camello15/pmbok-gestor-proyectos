@extends('layouts.app')
@section('title', 'Restablecer contraseña')
@section('content')
    <div class="mx-auto mt-10 max-w-md">
        <h1 class="mb-6 text-2xl font-bold">Restablecer contraseña</h1>
        <form method="POST" action="{{ route('password.update') }}" class="card space-y-4" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <x-field name="email" label="Correo electrónico" type="email" :value="$email" autocomplete="username" required />
            <x-field name="password" label="Contraseña nueva" type="password" hint="Mínimo 8 caracteres." autocomplete="new-password" required />
            <x-field name="password_confirmation" label="Repita la contraseña" type="password" autocomplete="new-password" required />
            <button type="submit" class="btn-primary w-full justify-center">Guardar contraseña</button>
        </form>
    </div>
@endsection
