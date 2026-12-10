@extends('layouts.app')

@section('title', $catalog->title)

@section('content')
    <nav aria-label="Catálogos" class="menu no-imprimir" data-tour="Cambia de catálogo aquí. Crea primero los cursos y los periodos académicos." data-tour-order="1">
        @foreach ($catalogs as $c)
            <a href="{{ route('admin.catalogs.index', $c->slug) }}" @if ($c->slug === $catalog->slug) aria-current="page" @endif>{{ $c->title }}</a>
        @endforeach
    </nav>
    <div class="acciones">
        <h1>{{ $catalog->title }}</h1>
        <a class="boton" href="{{ route('admin.catalogs.create', $catalog->slug) }}">Agregar {{ $catalog->singular }}</a>
    </div>
    <div class="tabla" role="region" aria-label="Tabla (desliza para ver más)" tabindex="0">
    <table>
        <thead><tr><th scope="col">Nombre</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead>
        <tbody>
            @forelse ($items as $item)
                @php($active = $item->getAttribute('is_active') ?? $item->getAttribute('is_open'))
                <tr>
                    <td>{{ $catalog->display($item) }}</td>
                    <td>{{ $active ? ($catalog->slug === 'periodos' ? 'Abierto' : 'Activo') : ($catalog->slug === 'periodos' ? 'Cerrado' : 'Inactivo') }}</td>
                    <td class="acciones">
                        <a href="{{ route('admin.catalogs.edit', [$catalog->slug, $item->getKey()]) }}">Editar</a>
                        <form method="POST" action="{{ route('admin.catalogs.destroy', [$catalog->slug, $item->getKey()]) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="peligro">Eliminar</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="3">Todavía no hay registros.</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
    {{ $items->links('partials.pagination') }}
@endsection
