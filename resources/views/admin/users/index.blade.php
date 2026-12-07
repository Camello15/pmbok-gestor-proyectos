@extends('layouts.app')
@section('title', 'Usuarios')
@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">Usuarios</h1>
        <a href="{{ route('admin.users.create') }}" class="btn-primary">Nuevo usuario</a>
    </div>
    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="table-base">
            <caption class="sr-only">Usuarios del sistema</caption>
            <thead>
                <tr><th scope="col">Nombre</th><th scope="col">Correo</th><th scope="col">Rol</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Acciones</span></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->role->label() }}</td>
                        <td>
                            <span class="badge {{ $user->active ? 'bg-green-100 text-green-900' : 'bg-slate-200 text-slate-800' }}">{{ $user->active ? 'Activo' : 'Desactivado' }}</span>
                        </td>
                        <td><a class="text-brand-700 underline" href="{{ route('admin.users.edit', $user) }}">Editar<span class="sr-only"> a {{ $user->name }}</span></a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
@endsection
