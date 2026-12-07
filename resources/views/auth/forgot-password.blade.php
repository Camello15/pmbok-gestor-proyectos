@extends('layouts.app')
@section('title', 'Recuperar contraseña')
@section('content')
    <div class="mx-auto mt-10 max-w-md">
        <h1 class="mb-2 text-2xl font-bold">Recuperar contraseña</h1>
        <p class="mb-6 text-slate-700">Escriba su correo y le enviaremos un enlace para crear una contraseña nueva.</p>
        <form method="POST" action="{{ route('password.email') }}" class="card space-y-4" novalidate>
            @csrf
            <x-field name="email" label="Correo electrónico" type="email" autocomplete="username" required autofocus />
            <button type="submit" class="btn-primary w-full justify-center">Enviar enlace</button>
            <p class="text-center text-sm"><a href="{{ route('login') }}" class="text-brand-700 underline">Volver a iniciar sesión</a></p>
        </form>
    </div>
@endsection
