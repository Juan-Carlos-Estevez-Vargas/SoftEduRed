@extends('layouts.app')

@section('title', 'Usuarios')

@section('content')
    <div class="acciones">
        <h1>Usuarios</h1>
        <a class="boton" href="{{ route('admin.users.create') }}" data-tour="Agrega una persona con su rol. No escribes contraseña: le llega un correo para crearla." data-tour-order="1">Agregar usuario</a>
    </div>
    <form method="GET" action="{{ route('admin.users.index') }}" class="acciones" role="search" data-tour="Busca por nombre, documento o usuario, o filtra por rol." data-tour-order="2">
        <label for="q">Buscar</label>
        <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Nombre, usuario o documento">
        <label for="rol">Rol</label>
        <select id="rol" name="rol">
            <option value="">Todos</option>
            @foreach (\App\Enums\RoleSlug::cases() as $r)
                <option value="{{ $r->value }}" @selected($role === $r)>{{ $r->label() }}</option>
            @endforeach
        </select>
        <button type="submit">Filtrar</button>
    </form>
    <div class="tabla" role="region" aria-label="Tabla (desliza para ver más)" tabindex="0">
    <table>
        <thead><tr><th scope="col">Nombre</th><th scope="col">Documento</th><th scope="col">Usuario</th><th scope="col">Roles</th><th scope="col">Acciones</th></tr></thead>
        <tbody>
            @forelse ($users as $u)
                <tr>
                    <td>{{ $u->fullName() }} @unless ($u->is_active) <span class="chip">Inactivo</span> @endunless</td>
                    <td>{{ $u->documentType?->code }} {{ $u->document_number }}</td>
                    <td>{{ $u->username }}</td>
                    <td>{{ $u->roles->pluck('name')->join(', ') }}</td>
                    <td class="acciones">
                        <a href="{{ route('admin.users.edit', $u) }}">Editar</a>
                        @unless ($u->is(auth()->user()))
                            <form method="POST" action="{{ route('admin.users.destroy', $u) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="peligro">Eliminar</button>
                            </form>
                        @endunless
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">No hay usuarios con ese filtro.</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
    {{ $users->links('partials.pagination') }}
@endsection
