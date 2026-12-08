@extends('layouts.app')
@section('title', 'Iniciar sesión')
@section('content')
    <div class="mx-auto mt-10 max-w-md">
        <h1 class="mb-1 text-2xl font-bold">{{ config('app.name') }}</h1>
        <p class="mb-6 text-slate-700">Gestión de proyectos de software según el PMBOK 7.ª edición.</p>
        <form method="POST" action="{{ route('login') }}" class="card space-y-4" novalidate>
            @csrf
            <x-field name="email" label="Correo electrónico" type="email" autocomplete="username" required />
            <x-field name="password" label="Contraseña" type="password" autocomplete="current-password" required />
            <div class="flex items-center gap-2">
                <input id="remember" name="remember" type="checkbox" class="h-6 w-6">
                <label for="remember" class="text-sm">Mantener la sesión iniciada</label>
            </div>
            <button type="submit" class="btn-primary w-full justify-center">Iniciar sesión</button>
            <p class="text-center text-sm"><a href="{{ route('password.request') }}" class="inline-flex min-h-6 items-center text-brand-700 underline">¿Olvidó su contraseña?</a></p>
        </form>
    </div>
@endsection
