<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Inicio') · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <a href="#contenido" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2 focus:shadow">Saltar al contenido</a>

    @auth
        <header class="border-b border-slate-200 bg-white">
            <nav class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3" aria-label="Navegación principal">
                <a href="{{ route('dashboard') }}" class="text-lg font-semibold text-brand-700">{{ config('app.name') }}</a>
                <ul class="flex flex-wrap gap-4 text-sm">
                    <li><a href="{{ route('dashboard') }}" class="nav-link" @if(request()->routeIs('dashboard')) aria-current="page" @endif>Inicio</a></li>
                    <li><a href="{{ route('projects.index') }}" class="nav-link" @if(request()->routeIs('projects.*')) aria-current="page" @endif>Proyectos</a></li>
                    <li><a href="{{ route('lessons.repository') }}" class="nav-link" @if(request()->routeIs('lessons.*')) aria-current="page" @endif>Lecciones aprendidas</a></li>
                    @if(auth()->user()->isSuperadmin())
                        <li><a href="{{ route('admin.users.index') }}" class="nav-link" @if(request()->routeIs('admin.users.*')) aria-current="page" @endif>Usuarios</a></li>
                        <li><a href="{{ route('admin.phase-templates.index') }}" class="nav-link" @if(request()->routeIs('admin.phase-templates.*')) aria-current="page" @endif>Plantillas de fase</a></li>
                        <li><a href="{{ route('admin.audit.index') }}" class="nav-link" @if(request()->routeIs('admin.audit.*')) aria-current="page" @endif>Auditoría</a></li>
                    @endif
                </ul>
                <div class="ml-auto flex items-center gap-3 text-sm">
                    <span><span class="sr-only">Sesión iniciada como </span>{{ auth()->user()->name }} · <span class="text-slate-600">{{ auth()->user()->role->label() }}</span></span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn-secondary">Cerrar sesión</button>
                    </form>
                </div>
            </nav>
        </header>
    @endauth

    <main id="contenido" class="mx-auto max-w-7xl px-4 py-6" tabindex="-1">
        @if (session('status'))
            <div role="status" class="alert-success mb-4">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="alert-error mb-4">
                <p class="font-semibold">Revise lo siguiente:</p>
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
